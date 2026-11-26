<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRequest;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;

class ExchangeController extends Controller
{
    public function index(Request $request)
    {
        $query = ExchangeRequest::with(['requester', 'receiver', 'offeredBook', 'requestedBook']);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('exchange_code', 'like', "%{$q}%")
                    ->orWhereHas('requester', function ($u) use ($q) {
                        $u->where('full_name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('receiver', function ($u) use ($q) {
                        $u->where('full_name', 'like', "%{$q}%");
                    })
                    ->orWhereHas('offeredBook', function ($b) use ($q) {
                        $b->where('title', 'like', "%{$q}%");
                    })
                    ->orWhereHas('requestedBook', function ($b) use ($q) {
                        $b->where('title', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $exchanges = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('admin.exchanges.index', compact('exchanges'));
    }

    public function show(ExchangeRequest $exchange)
    {
        $exchange->load(['requester', 'receiver', 'offeredBook.primaryImage', 'requestedBook.primaryImage']);
        return view('admin.exchanges.show', compact('exchange'));
    }

    public function updateStatus(Request $request, ExchangeRequest $exchange)
    {
        $validated = $request->validate([
            'status' => 'required|in:PENDING,ACCEPTED,REJECTED,IN_PROGRESS,COMPLETED,CANCELLED',
            'note' => 'nullable|string|max:500',
        ]);

        $oldStatus = $exchange->status;

        $exchange->update([
            'status' => $validated['status'],
            'note' => $validated['note'] ?? $exchange->note,
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'UPDATE_EXCHANGE_STATUS',
            'entity_type' => 'EXCHANGE',
            'entity_id' => $exchange->id,
            'old_value' => "status={$oldStatus}",
            'new_value' => "status={$exchange->status}",
            'created_at' => now(),
        ]);

        return back()->with('success', "Cập nhật yêu cầu trao đổi '{$exchange->exchange_code}' thành công!");
    }
}
