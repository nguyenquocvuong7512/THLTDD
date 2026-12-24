<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\InventoryLock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TransactionAuditLog;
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
        $validated = $request->validate([
            'book_id' => 'required|integer|exists:books,id',
            'quantity' => 'required|integer|min:1|max:10',
            'shipping_address_id' => 'nullable|integer|exists:user_addresses,id',
            'payment_method' => 'nullable|in:COD,BANK_TRANSFER,WALLET',
            'note' => 'nullable|string|max:500',
        ]);

        $buyer = $request->user();
        $book = Book::find($validated['book_id']);

        if ((int) $book->owner_id === (int) $buyer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không thể tự mua sách của chính mình',
                'data' => null,
            ], 422);
        }

        if (!in_array($book->listing_type, ['SALE', 'BOTH'], true)) {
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
            $total = $subtotal + $shippingFee;

            $order = Order::create([
                'order_code' => 'ORD-' . strtoupper(Str::random(8)),
                'buyer_id' => $buyer->id,
                'seller_id' => $book->owner_id,
                'shipping_address_id' => $validated['shipping_address_id'] ?? $buyer->addresses()->value('id'),
                'subtotal_amount' => $subtotal,
                'discount_amount' => 0,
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
                'subtotal' => $subtotal,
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
}
