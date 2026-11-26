<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLock;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logQuery = TransactionAuditLog::with('actor');

        if ($request->filled('action_type')) {
            $logQuery->where('action_type', $request->input('action_type'));
        }

        if ($request->filled('entity_type')) {
            $logQuery->where('entity_type', $request->input('entity_type'));
        }

        $logs = $logQuery->orderBy('id', 'desc')->paginate(15, ['*'], 'logs_page')->withQueryString();

        $locks = InventoryLock::with(['book', 'user'])
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'locks_page')
            ->withQueryString();

        return view('admin.audit_logs.index', compact('logs', 'locks'));
    }
}
