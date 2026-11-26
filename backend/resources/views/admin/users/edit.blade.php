@extends('layouts.admin')

@section('title', 'Cập Nhật Người Dùng - ' . $user->full_name)
@section('page-title', 'Cập Nhật Tài Khoản #' . $user->id)
@section('page-subtitle', 'Chỉnh sửa thông tin hồ sơ, đổi mật khẩu và cập nhật quyền hạn')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6 sm:p-8">
        <!-- Header form -->
        <div class="flex items-center justify-between pb-5 mb-6 border-b border-warmborder">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center">
                    <i data-lucide="user-cog" class="w-5 h-5"></i>
                </span>
                <div>
                    <h2 class="font-title font-bold text-lg text-charcoal">{{ $user->full_name }}</h2>
                    <p class="text-xs text-charcoallight">Mã tài khoản: #{{ $user->id }} &bull; Đăng ký ngày: {{ $user->created_at ? $user->created_at->format('d/m/Y') : 'N/A' }}</p>
                </div>
            </div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-warmborder text-xs text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Quay lại
            </a>
        </div>

        <form action="{{ route('admin.users.update', $user->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Họ và tên <span class="text-rose-500">*</span></label>
                    <input type="text" name="full_name" value="{{ old('full_name', $user->full_name) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('full_name') border-rose-400 bg-rose-50/30 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                    @error('full_name') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Địa chỉ Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('email') border-rose-400 bg-rose-50/30 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                    @error('email') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Mật khẩu mới (Để trống nếu giữ nguyên)</label>
                    <input type="password" name="password" placeholder="Nhập mật khẩu mới nếu muốn đổi..." 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('password') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                    @error('password') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Số điện thoại</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('phone') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                    @error('phone') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Vai trò phân quyền <span class="text-rose-500">*</span></label>
                    <select name="role" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                        <option value="USER" {{ old('role', $user->role) === 'USER' ? 'selected' : '' }}>Người dùng (USER)</option>
                        <option value="SELLER" {{ old('role', $user->role) === 'SELLER' ? 'selected' : '' }}>Người bán (SELLER)</option>
                        <option value="ADMIN" {{ old('role', $user->role) === 'ADMIN' ? 'selected' : '' }}>Quản trị viên (ADMIN)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Trạng thái <span class="text-rose-500">*</span></label>
                    <select name="status" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                        <option value="ACTIVE" {{ old('status', $user->status) === 'ACTIVE' ? 'selected' : '' }}>Hoạt động (ACTIVE)</option>
                        <option value="LOCKED" {{ old('status', $user->status) === 'LOCKED' ? 'selected' : '' }}>Khóa tài khoản (LOCKED)</option>
                        <option value="PENDING" {{ old('status', $user->status) === 'PENDING' ? 'selected' : '' }}>Chờ duyệt (PENDING)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Điểm uy tín (0-5)</label>
                    <input type="number" step="0.1" name="trust_score" value="{{ old('trust_score', $user->trust_score) }}" min="0" max="5" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none">
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-5 border-t border-warmborder">
                <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl border border-warmborder text-xs font-medium text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                    Hủy Bỏ
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.01] active:scale-[0.99]">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    Lưu Thay Đổi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
