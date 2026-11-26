<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransactionAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::withCount(['books', 'ordersBought', 'ordersSold']);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('full_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $users = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:USER,SELLER,ADMIN',
            'status' => 'required|in:ACTIVE,LOCKED,PENDING',
            'trust_score' => 'nullable|numeric|min:0|max:5',
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.unique' => 'Email này đã tồn tại trong hệ thống.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải từ 6 ký tự trở lên.',
        ]);

        $user = User::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'password_hash' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
            'trust_score' => $validated['trust_score'] ?? 5.00,
            'avatar_url' => 'https://ui-avatars.com/api/?name=' . urlencode($validated['full_name']) . '&background=0D8ABC&color=fff',
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'CREATE_USER',
            'entity_type' => 'USER',
            'entity_id' => $user->id,
            'new_value' => "Tạo người dùng: {$user->full_name} ({$user->email}), Vai trò: {$user->role}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.users.index')->with('success', "Đã thêm người dùng '{$user->full_name}' thành công!");
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'email' => 'required|email|max:150|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:USER,SELLER,ADMIN',
            'status' => 'required|in:ACTIVE,LOCKED,PENDING',
            'trust_score' => 'nullable|numeric|min:0|max:5',
        ]);

        $data = [
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
            'trust_score' => $validated['trust_score'] ?? $user->trust_score,
        ];

        if (!empty($validated['password'])) {
            $data['password_hash'] = Hash::make($validated['password']);
        }

        $oldVal = "Role: {$user->role}, Status: {$user->status}";
        $user->update($data);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'UPDATE_USER',
            'entity_type' => 'USER',
            'entity_id' => $user->id,
            'old_value' => $oldVal,
            'new_value' => "Role: {$user->role}, Status: {$user->status}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.users.index')->with('success', "Đã cập nhật thông tin người dùng '{$user->full_name}' thành công!");
    }

    public function toggleStatus(Request $request, User $user)
    {
        $newStatus = ($user->status === 'ACTIVE') ? 'LOCKED' : 'ACTIVE';
        $oldStatus = $user->status;
        $user->update(['status' => $newStatus]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'LOCK_USER',
            'entity_type' => 'USER',
            'entity_id' => $user->id,
            'old_value' => "status={$oldStatus}",
            'new_value' => "status={$newStatus}",
            'created_at' => now(),
        ]);

        $msg = ($newStatus === 'LOCKED') ? "Đã khóa tài khoản {$user->full_name}" : "Đã kích hoạt lại tài khoản {$user->full_name}";
        return back()->with('success', $msg);
    }
}
