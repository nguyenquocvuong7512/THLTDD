<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExchangeRequest;
use App\Models\InventoryLock;
use App\Models\Order;
use App\Models\Shop;
use App\Models\TransactionAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_books' => Book::count(),
            'total_categories' => Category::count(),
            'total_users' => User::count(),
            'total_shops' => Shop::count(),
            'total_orders' => Order::count(),
            'total_exchanges' => ExchangeRequest::count(),
            'pending_books' => Book::where('approval_status', 'PENDING')->count(),
            'pending_shops' => Shop::where('approval_status', 'PENDING')->count(),
            'pending_exchanges' => ExchangeRequest::where('status', 'PENDING')->count(),
            'smart_matches' => DB::table('v_smart_exchange_matches')->count(),
            'audit_logs' => TransactionAuditLog::count(),
            'active_locks' => InventoryLock::where('status', 'ACTIVE')->count(),
        ];

        $pendingBooks = Book::with(['owner', 'category', 'images'])
            ->where('approval_status', 'PENDING')
            ->latest('id')
            ->take(5)
            ->get();

        $recentBooks = Book::with(['owner', 'category', 'images'])
            ->latest('id')
            ->take(6)
            ->get();

        $recentOrders = Order::with(['buyer', 'seller'])
            ->latest('id')
            ->take(5)
            ->get();

        $recentExchanges = ExchangeRequest::with(['requester', 'receiver', 'offeredBook', 'requestedBook'])
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'pendingBooks', 'recentBooks', 'recentOrders', 'recentExchanges'));
    }
}
