<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $query = Shop::with(['seller', 'approver'])->withCount('books');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('shop_name', 'like', "%{$q}%")
                    ->orWhere('pickup_address', 'like', "%{$q}%")
                    ->orWhereHas('seller', function ($u) use ($q) {
                        $u->where('full_name', 'like', "%{$q}%")
                          ->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('approval_status', $request->input('status'));
        }

        $shops = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('admin.shops.index', compact('shops'));
    }

    public function updateStatus(Request $request, Shop $shop)
    {
        $status = $request->input('approval_status');
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED', 'SUSPENDED'])) {
            return back()->with('error', 'Trạng thái gian hàng không hợp lệ!');
        }

        $oldStatus = $shop->approval_status;
        $shop->update([
            'approval_status' => $status,
            'approved_by' => in_array($status, ['APPROVED', 'REJECTED']) ? 1 : $shop->approved_by,
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'APPROVE_SHOP',
            'entity_type' => 'SHOP',
            'entity_id' => $shop->id,
            'old_value' => "approval_status={$oldStatus}",
            'new_value' => "approval_status={$status}",
            'created_at' => now(),
        ]);

        $statusLabel = match ($status) {
            'APPROVED' => 'Đã duyệt hoạt động',
            'REJECTED' => 'Đã từ chối',
            'SUSPENDED' => 'Đã tạm đình chỉ',
            default => 'Chờ duyệt',
        };

        return back()->with('success', "Cập nhật trạng thái gian hàng '{$shop->shop_name}' thành [{$statusLabel}] thành công!");
    }
}
