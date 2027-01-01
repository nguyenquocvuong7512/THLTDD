<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\InventoryLock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TransactionAuditLog;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $query = Order::with(['buyer:id,full_name', 'seller:id,full_name', 'items.book:id,title,author,price'])
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            });

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('order_code', 'like', "%{$q}%");
        }

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->input('order_status'));
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $orders = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách đơn hàng thành công',
            'data' => $orders,
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $order = Order::with(['buyer:id,full_name', 'seller:id,full_name', 'items.book:id,title,author,price', 'shippingAddress'])
            ->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng',
                'data' => null,
            ], 404);
        }

        $userId = (int) $request->user()->id;
        if ((int) $order->buyer_id !== $userId && (int) $order->seller_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xem đơn hàng này',
                'data' => null,
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết đơn hàng thành công',
            'data' => $order,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->filled('payment_method') && strtoupper(trim((string) $request->input('payment_method'))) === 'WALLET') {
            $request->merge(['payment_method' => 'EWALLET']);
        }

        $validated = $request->validate([
            'book_id' => 'required|integer|exists:books,id',
            'quantity' => 'required|integer|min:1|max:10',
            'shipping_address_id' => 'nullable|integer|exists:user_addresses,id',
            'payment_method' => 'nullable|in:COD,BANK_TRANSFER,EWALLET',
            'voucher_code' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:500',
        ]);

        $buyer = $request->user();
        $book = Book::find($validated['book_id']);

        if ($book->approval_status !== 'APPROVED') {
            return response()->json([
                'success' => false,
                'message' => 'Sách này chưa được duyệt hoặc đã bị từ chối, không thể đặt mua',
                'data' => null,
            ], 422);
        }

        if ((int) $book->owner_id === (int) $buyer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không thể tự mua sách của chính mình',
                'data' => null,
            ], 422);
        }

        if (!in_array($book->listing_type, ['SELL', 'BOTH'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Sách này chỉ hỗ trợ trao đổi, không bán trực tiếp',
                'data' => null,
            ], 422);
        }

        $qty = (int) $validated['quantity'];
        if ($book->available_stock < $qty) {
            return response()->json([
                'success' => false,
                'message' => 'Số lượng sách khả dụng không đủ',
                'data' => null,
            ], 422);
        }

        $order = DB::transaction(function () use ($buyer, $book, $qty, $validated) {
            $subtotal = (float) $book->price * $qty;
            $shippingFee = 20000;
            $discountAmount = 0;
            $voucherId = null;

            if (!empty($validated['voucher_code'])) {
                $code = strtoupper(trim($validated['voucher_code']));
                $voucher = Voucher::where('code', $code)->lockForUpdate()->first();
                if (!$voucher) {
                    abort(response()->json(['success' => false, 'message' => 'Mã giảm giá không tồn tại', 'data' => null], 422));
                }
                if (!$voucher->is_active) {
                    abort(response()->json(['success' => false, 'message' => 'Mã giảm giá đã bị vô hiệu hóa', 'data' => null], 422));
                }
                $now = now();
                if ($now->lt($voucher->start_at) || $now->gt($voucher->end_at)) {
                    abort(response()->json(['success' => false, 'message' => 'Mã giảm giá chưa đến hạn hoặc đã hết hạn', 'data' => null], 422));
                }
                if ($voucher->used_count >= $voucher->max_uses) {
                    abort(response()->json(['success' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng', 'data' => null], 422));
                }
                if ($subtotal < (float) $voucher->min_order_amount) {
                    abort(response()->json([
                        'success' => false,
                        'message' => 'Đơn hàng chưa đạt giá trị tối thiểu ' . number_format((float) $voucher->min_order_amount, 0, ',', '.') . 'đ để áp dụng mã',
                        'data' => null,
                    ], 422));
                }

                if ($voucher->discount_type === 'PERCENT') {
                    $discountAmount = round($subtotal * ((float) $voucher->discount_value / 100), 2);
                } else {
                    $discountAmount = (float) $voucher->discount_value;
                }
                $discountAmount = min($discountAmount, $subtotal);
                $voucherId = $voucher->id;
                $voucher->increment('used_count');
            }

            $total = max(0, $subtotal - $discountAmount) + $shippingFee;

            $order = Order::create([
                'order_code' => 'ORD-' . strtoupper(Str::random(8)),
                'buyer_id' => $buyer->id,
                'seller_id' => $book->owner_id,
                'shipping_address_id' => $validated['shipping_address_id'] ?? $buyer->addresses()->value('id'),
                'voucher_id' => $voucherId,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_fee' => $shippingFee,
                'total_amount' => $total,
                'payment_method' => $validated['payment_method'] ?? 'COD',
                'payment_status' => 'UNPAID',
                'order_status' => 'PENDING',
                'note' => $validated['note'] ?? null,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'book_id' => $book->id,
                'quantity' => $qty,
                'unit_price' => $book->price,
                'line_total' => $subtotal,
            ]);

            $book->increment('reserved_quantity', $qty);

            InventoryLock::create([
                'book_id' => $book->id,
                'user_id' => $buyer->id,
                'lock_type' => 'ORDER',
                'locked_quantity' => $qty,
                'idempotency_key' => 'order_' . $order->id . '_' . $book->id,
                'status' => 'ACTIVE',
                'expires_at' => now()->addHours(24),
                'created_at' => now(),
            ]);

            TransactionAuditLog::create([
                'actor_id' => $buyer->id,
                'action_type' => 'ORDER_CREATED',
                'entity_type' => 'ORDER',
                'entity_id' => $order->id,
                'old_value' => null,
                'new_value' => json_encode(['order_status' => 'PENDING', 'total_amount' => $total]),
                'created_at' => now(),
            ]);

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Tạo đơn hàng thành công',
            'data' => $order->load(['buyer:id,full_name', 'seller:id,full_name', 'items.book:id,title,author,price']),
        ], 201);
    }

    public function validateVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'voucher_code' => 'required|string|max:50',
            'subtotal_amount' => 'required|numeric|min:0',
        ]);

        $code = strtoupper(trim($validated['voucher_code']));
        $subtotal = (float) $validated['subtotal_amount'];
        $voucher = Voucher::where('code', $code)->first();

        if (!$voucher) {
            return response()->json(['success' => false, 'message' => 'Mã giảm giá không tồn tại', 'data' => null], 422);
        }
        if (!$voucher->is_active) {
            return response()->json(['success' => false, 'message' => 'Mã giảm giá đã bị vô hiệu hóa', 'data' => null], 422);
        }
        $now = now();
        if ($now->lt($voucher->start_at) || $now->gt($voucher->end_at)) {
            return response()->json(['success' => false, 'message' => 'Mã giảm giá chưa đến hạn hoặc đã hết hạn', 'data' => null], 422);
        }
        if ($voucher->used_count >= $voucher->max_uses) {
            return response()->json(['success' => false, 'message' => 'Mã giảm giá đã hết lượt sử dụng', 'data' => null], 422);
        }
        if ($subtotal < (float) $voucher->min_order_amount) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng chưa đạt giá trị tối thiểu ' . number_format((float) $voucher->min_order_amount, 0, ',', '.') . 'đ',
                'data' => null,
            ], 422);
        }

        $discountAmount = $voucher->discount_type === 'PERCENT'
            ? round($subtotal * ((float) $voucher->discount_value / 100), 2)
            : (float) $voucher->discount_value;
        $discountAmount = min($discountAmount, $subtotal);

        return response()->json([
            'success' => true,
            'message' => 'Áp dụng mã giảm giá thành công',
            'data' => [
                'voucher' => $voucher,
                'discount_amount' => $discountAmount,
            ],
        ]);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $order = Order::with('items')->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng', 'data' => null], 404);
        }

        if ((int) $order->buyer_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền hủy đơn hàng này', 'data' => null], 403);
        }

        if ($order->order_status !== 'PENDING') {
            return response()->json(['success' => false, 'message' => 'Chỉ có thể hủy đơn hàng đang ở trạng thái chờ xác nhận', 'data' => null], 422);
        }

        DB::transaction(function () use ($order, $request) {
            $oldStatus = $order->order_status;
            $order->update(['order_status' => 'CANCELLED']);

            foreach ($order->items as $item) {
                $book = Book::find($item->book_id);
                if ($book && $book->reserved_quantity >= $item->quantity) {
                    $book->decrement('reserved_quantity', $item->quantity);
                }
            }

            InventoryLock::where('idempotency_key', 'like', 'order_' . $order->id . '_%')
                ->update(['status' => 'RELEASED']);

            TransactionAuditLog::create([
                'actor_id' => $request->user()->id,
                'action_type' => 'ORDER_CANCELLED',
                'entity_type' => 'ORDER',
                'entity_id' => $order->id,
                'old_value' => json_encode(['order_status' => $oldStatus]),
                'new_value' => json_encode(['order_status' => 'CANCELLED']),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã hủy đơn hàng thành công',
            'data' => $order->fresh(),
        ]);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'order_status' => 'required|in:CONFIRMED,SHIPPING,COMPLETED',
        ]);

        $order = Order::with('items')->find($id);
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng', 'data' => null], 404);
        }

        if ((int) $order->seller_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Chỉ người bán mới có quyền cập nhật trạng thái đơn hàng', 'data' => null], 403);
        }

        $allowedTransitions = [
            'PENDING' => 'CONFIRMED',
            'CONFIRMED' => 'SHIPPING',
            'SHIPPING' => 'COMPLETED',
        ];

        $nextStatus = $validated['order_status'];
        if (($allowedTransitions[$order->order_status] ?? null) !== $nextStatus) {
            return response()->json([
                'success' => false,
                'message' => "Không thể chuyển trạng thái từ {$order->order_status} sang {$nextStatus}",
                'data' => null,
            ], 422);
        }

        $updatedOrder = DB::transaction(function () use ($id, $nextStatus, $allowedTransitions, $request) {
            $lockedOrder = Order::with('items')->lockForUpdate()->find($id);
            if (!$lockedOrder || ($allowedTransitions[$lockedOrder->order_status] ?? null) !== $nextStatus) {
                return null;
            }

            $oldStatus = $lockedOrder->order_status;
            $payload = ['order_status' => $nextStatus];
            if ($nextStatus === 'COMPLETED') {
                $payload['payment_status'] = 'PAID';
            }
            $lockedOrder->update($payload);

            if ($nextStatus === 'COMPLETED') {
                foreach ($lockedOrder->items as $item) {
                    $book = Book::lockForUpdate()->find($item->book_id);
                    if ($book) {
                        if ($book->reserved_quantity >= $item->quantity) {
                            $book->decrement('reserved_quantity', $item->quantity);
                        }
                        if ($book->stock_quantity >= $item->quantity) {
                            $book->decrement('stock_quantity', $item->quantity);
                        }
                    }
                }

                InventoryLock::where('idempotency_key', 'like', 'order_' . $lockedOrder->id . '_%')
                    ->update(['status' => 'CONSUMED']);
            }

            TransactionAuditLog::create([
                'actor_id' => $request->user()->id,
                'action_type' => 'ORDER_' . $nextStatus,
                'entity_type' => 'ORDER',
                'entity_id' => $lockedOrder->id,
                'old_value' => json_encode(['order_status' => $oldStatus]),
                'new_value' => json_encode(['order_status' => $nextStatus]),
                'created_at' => now(),
            ]);

            return $lockedOrder;
        });

        if (!$updatedOrder) {
            return response()->json([
                'success' => false,
                'message' => 'Trạng thái đơn hàng đã thay đổi, vui lòng tải lại',
                'data' => null,
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái đơn hàng thành công',
            'data' => $order->fresh(['buyer:id,full_name', 'seller:id,full_name', 'items.book:id,title,author,price']),
        ]);
    }
}
