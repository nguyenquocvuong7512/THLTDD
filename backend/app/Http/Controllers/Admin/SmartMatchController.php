<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRequest;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmartMatchController extends Controller
{
    public function index()
    {
        // Truy vấn trực tiếp từ VIEW v_smart_exchange_matches trong MySQL
        $matches = DB::table('v_smart_exchange_matches')->get();

        $wishlists = DB::table('wishlists')
            ->join('users', 'wishlists.user_id', '=', 'users.id')
            ->leftJoin('categories', 'wishlists.category_id', '=', 'categories.id')
            ->select('wishlists.*', 'users.full_name as user_name', 'categories.name as category_name')
            ->get();

        return view('admin.smart_matches.index', compact('matches', 'wishlists'));
    }

    public function createExchangeFromMatch(Request $request)
    {
        $validated = $request->validate([
            'user_a_id' => 'required|exists:users,id',
            'user_b_id' => 'required|exists:users,id',
            'book_a_id' => 'required|exists:books,id',
            'book_b_id' => 'required|exists:books,id',
            'price_diff' => 'required|numeric',
        ]);

        $exchangeCode = 'EXC-SM-' . date('YmdHis') . '-' . rand(100, 999);

        $exchange = ExchangeRequest::create([
            'exchange_code' => $exchangeCode,
            'requester_id' => $validated['user_a_id'],
            'receiver_id' => $validated['user_b_id'],
            'offered_book_id' => $validated['book_a_id'],
            'requested_book_id' => $validated['book_b_id'],
            'cash_difference' => $validated['price_diff'],
            'status' => 'PENDING',
            'match_score' => 95.00,
            'note' => 'Được tạo từ hệ thống Ghép đôi trao đổi thông minh (Smart Matching)',
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'CREATE_EXCHANGE_FROM_SMART_MATCH',
            'entity_type' => 'EXCHANGE',
            'entity_id' => $exchange->id,
            'new_value' => "Mã đổi: {$exchangeCode}, Khớp: Sách {$validated['book_a_id']} <-> Sách {$validated['book_b_id']}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.exchanges.index')->with('success', "Đã tạo thành công yêu cầu trao đổi mã '{$exchangeCode}' từ kết quả ghép đôi thông minh!");
    }
}
