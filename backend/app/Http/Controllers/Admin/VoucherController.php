<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransactionAuditLog;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $query = Voucher::with('creator')->withCount('orders');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('code', 'like', "%{$q}%");
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', 1)->where('end_at', '>=', now());
            } elseif ($request->input('status') === 'expired') {
                $query->where(function ($sub) {
                    $sub->where('is_active', 0)->orWhere('end_at', '<', now());
                });
            }
        }

        $vouchers = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function create()
    {
        return view('admin.vouchers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code',
            'discount_type' => 'required|in:PERCENT,FIXED',
            'discount_value' => 'required|numeric|min:0',
            'min_order_amount' => 'required|numeric|min:0',
            'max_uses' => 'required|integer|min:1',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after_or_equal:start_at',
            'is_active' => 'required|boolean',
        ], [
            'code.required' => 'Vui lòng nhập mã voucher.',
            'code.unique' => 'Mã voucher này đã tồn tại.',
            'discount_value.required' => 'Vui lòng nhập giá trị giảm.',
            'end_at.after_or_equal' => 'Ngày kết thúc phải sau hoặc cùng ngày bắt đầu.',
        ]);

        $voucher = Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'],
            'max_uses' => $validated['max_uses'],
            'used_count' => 0,
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
            'is_active' => $validated['is_active'],
            'created_by' => 1,
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'CREATE_VOUCHER',
            'entity_type' => 'VOUCHER',
            'entity_id' => $voucher->id,
            'new_value' => "Tạo voucher: {$voucher->code} - Giảm {$voucher->discount_value}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vouchers.index')->with('success', "Đã tạo voucher '{$voucher->code}' thành công!");
    }

    public function edit(Voucher $voucher)
    {
        return view('admin.vouchers.edit', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code,' . $voucher->id,
            'discount_type' => 'required|in:PERCENT,FIXED',
            'discount_value' => 'required|numeric|min:0',
            'min_order_amount' => 'required|numeric|min:0',
            'max_uses' => 'required|integer|min:1',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after_or_equal:start_at',
            'is_active' => 'required|boolean',
        ]);

        $oldVal = "code={$voucher->code}, val={$voucher->discount_value}, active={$voucher->is_active}";

        $voucher->update([
            'code' => strtoupper(trim($validated['code'])),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'],
            'max_uses' => $validated['max_uses'],
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'],
            'is_active' => $validated['is_active'],
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'UPDATE_VOUCHER',
            'entity_type' => 'VOUCHER',
            'entity_id' => $voucher->id,
            'old_value' => $oldVal,
            'new_value' => "code={$voucher->code}, val={$voucher->discount_value}, active={$voucher->is_active}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vouchers.index')->with('success', "Đã cập nhật voucher '{$voucher->code}' thành công!");
    }

    public function destroy(Voucher $voucher)
    {
        $code = $voucher->code;
        $id = $voucher->id;
        $voucher->delete();

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'DELETE_VOUCHER',
            'entity_type' => 'VOUCHER',
            'entity_id' => $id,
            'old_value' => "Đã xóa voucher: {$code}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.vouchers.index')->with('success', "Đã xóa voucher '{$code}' thành công!");
    }
}
