<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && Hash::check($credentials['password'], $user->password_hash)) {
            if (strtoupper((string) $user->role) !== 'ADMIN') {
                return back()
                    ->withErrors(['email' => 'Tài khoản này không có quyền truy cập trang quản trị.'])
                    ->onlyInput('email');
            }

            if (strtoupper((string) $user->status) !== 'ACTIVE') {
                return back()
                    ->withErrors(['email' => 'Tài khoản quản trị đang bị khóa hoặc tạm ngưng.'])
                    ->onlyInput('email');
            }

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()
                ->intended(route('admin.dashboard'))
                ->with('success', 'Đăng nhập thành công! Chào mừng trở lại Tiệm Sách BookSwap.');
        }

        return back()
            ->withErrors(['email' => 'Email hoặc mật khẩu không chính xác.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'Bạn đã đăng xuất khỏi hệ thống.');
    }
}
