<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\TransactionAuditLog;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['buyer', 'seller', 'items.book', 'voucher']);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('order_code', 'like', "%{$q}%")
                    ->orWhereHas('buyer', function ($u) use ($q) {
                        $u->where('full_name', 'like', "%{$q}%")
                          ->orWhere('email', 'like', "%{$q}%");
                    })
                    ->orWhereHas('seller', function ($u) use ($q) {
                        $u->where('full_name', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->input('order_status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        $orders = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['buyer', 'seller', 'shippingAddress', 'voucher', 'items.book.primaryImage']);
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'order_status' => 'required|in:PENDING,CONFIRMED,SHIPPING,COMPLETED,CANCELLED,RETURNED',
            'payment_status' => 'required|in:UNPAID,PAID,REFUNDED',
            'note' => 'nullable|string|max:500',
        ]);

        $oldStatus = $order->order_status;
        $oldVal = "order_status={$oldStatus}, payment_status={$order->payment_status}";

        $order->update([
            'order_status' => $validated['order_status'],
            'payment_status' => $validated['payment_status'],
            'note' => $validated['note'] ?? $order->note,
        ]);

        if (
            in_array($validated['order_status'], ['CONFIRMED', 'COMPLETED']) &&
            !in_array($oldStatus, ['CONFIRMED', 'SHIPPING', 'COMPLETED'])
        ) {
            $order->loadMissing('items');
            foreach ($order->items as $item) {
                $warehouse = Warehouse::where('book_id', $item->book_id)->first();
                if ($warehouse) {
                    $qty = (int) $item->quantity;
                    $newAvailable = max(0, $warehouse->available_quantity - $qty);
                    $warehouse->update([
                        'available_quantity' => $newAvailable,
                        'sold_quantity' => $warehouse->sold_quantity + $qty,
                        'status' => $newAvailable === 0 ? 'OUT_OF_STOCK' : $warehouse->status,
                    ]);
                }
            }
        }

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'UPDATE_ORDER_STATUS',
            'entity_type' => 'ORDER',
            'entity_id' => $order->id,
            'old_value' => $oldVal,
            'new_value' => "order_status={$order->order_status}, payment_status={$order->payment_status}",
            'created_at' => now(),
        ]);

        return back()->with('success', "Cập nhật trạng thái đơn hàng '{$order->order_code}' thành công!");
    }
}
