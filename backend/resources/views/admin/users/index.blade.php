@extends('layouts.admin')

@section('title', 'Quản lý Người Dùng')
@section('page-title', 'Tài Khoản & Phân Quyền')
@section('page-subtitle', 'Quản lý thông tin bạn đọc, người bán, điểm uy tín và trạng thái tài khoản')

@section('content')
<!-- Header Toolbar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-title font-bold text-xl text-charcoal flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center">
                <i data-lucide="users" class="w-4 h-4"></i>
            </span>
            Danh Sách Bạn Đọc & Thành Viên
        </h2>
        <p class="text-xs text-charcoallight mt-0.5">Tổng số: <strong class="text-charcoal">{{ $users->total() }}</strong> tài khoản trong hệ thống</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-clay text-white font-medium text-sm hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.02] active:scale-[0.98]">
        <i data-lucide="user-plus" class="w-4 h-4"></i>
        <span>Thêm Tài Khoản</span>
    </a>
</div>

<!-- Bộ Lọc Tài Khoản -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder/60 text-charcoal font-semibold text-sm">
        <i data-lucide="filter" class="w-4 h-4 text-clay"></i>
        <span>Tìm Kiếm & Bộ Lọc Thành Viên</span>
    </div>

    <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-5">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Từ khóa tìm kiếm</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-charcoallight"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Họ và tên, email, số điện thoại..." 
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
            </div>
        </div>

        <div class="md:col-span-3 col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Vai trò (Role)</label>
            <select name="role" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả vai trò</option>
                <option value="USER" {{ request('role') === 'USER' ? 'selected' : '' }}>Người dùng (USER)</option>
                <option value="SELLER" {{ request('role') === 'SELLER' ? 'selected' : '' }}>Người bán (SELLER)</option>
                <option value="ADMIN" {{ request('role') === 'ADMIN' ? 'selected' : '' }}>Quản trị viên (ADMIN)</option>
            </select>
        </div>

        <div class="md:col-span-2 col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Trạng thái</label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả trạng thái</option>
                <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>Hoạt động (ACTIVE)</option>
                <option value="LOCKED" {{ request('status') === 'LOCKED' ? 'selected' : '' }}>Bị khóa (LOCKED)</option>
                <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>Chờ duyệt (PENDING)</option>
            </select>
        </div>

        <div class="md:col-span-2 flex items-center gap-2">
            @if(request()->hasAny(['q', 'role', 'status']))
                <a href="{{ route('admin.users.index') }}" class="px-3 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs hover:bg-cream/60 transition-colors" title="Xóa bộ lọc">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </a>
            @endif
            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all">
                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                Lọc
            </button>
        </div>
    </form>
</div>

<!-- Bảng Người Dùng -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal tracking-wide">
                    <th class="py-3 px-4 w-14">#ID</th>
                    <th class="py-3 px-4">Thành Viên</th>
                    <th class="py-3 px-4">Số Điện Thoại</th>
                    <th class="py-3 px-4">Vai Trò</th>
                    <th class="py-3 px-4">Điểm Uy Tín</th>
                    <th class="py-3 px-4">Hoạt Động</th>
                    <th class="py-3 px-4">Trạng Thái</th>
                    <th class="py-3 px-4 text-right w-28">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($users as $u)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-3.5 px-4 font-mono text-charcoallight">#{{ $u->id }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-3">
                                <img src="{{ $u->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($u->full_name) . '&background=f1f5f9&color=475569' }}" 
                                    alt="" class="w-9 h-9 rounded-full object-cover border border-warmborder shadow-2xs shrink-0">
                                <div>
                                    <span class="font-title font-semibold text-charcoal text-xs block">{{ $u->full_name }}</span>
                                    <span class="text-[11px] text-charcoallight">{{ $u->email }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-charcoallight font-mono text-[11px]">
                            {{ $u->phone ?? 'Chưa cập nhật' }}
                        </td>
                        <td class="py-3.5 px-4">
                            @if($u->role === 'ADMIN')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-600 border border-rose-200">
                                    <i data-lucide="shield-alert" class="w-3 h-3"></i> ADMIN
                                </span>
                            @elseif($u->role === 'SELLER')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark border border-sage/40">
                                    <i data-lucide="store" class="w-3 h-3"></i> SELLER
                                </span>
                            @else
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-lavender-light text-lavender-dark">
                                    <i data-lucide="user" class="w-3 h-3"></i> USER
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center gap-1 font-bold text-honey-dark text-xs bg-honey-light px-2 py-0.5 rounded-md">
                                <i data-lucide="star" class="w-3 h-3 fill-honey text-honey"></i> {{ number_format($u->trust_score, 2) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-[11px] text-charcoallight">
                            <div><strong class="text-charcoal">{{ $u->books_count }}</strong> sách đã đăng</div>
                            <div class="mt-0.5">{{ $u->orders_bought_count }} mua &bull; {{ $u->orders_sold_count }} bán</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($u->status === 'ACTIVE')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                                    <i data-lucide="check-circle" class="w-3 h-3"></i> Hoạt động
                                </span>
                            @elseif($u->status === 'LOCKED')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-600">
                                    <i data-lucide="lock" class="w-3 h-3"></i> Bị khóa
                                </span>
                            @else
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-honey-light text-honey-dark">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Chờ duyệt
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1">
                                <form action="{{ route('admin.users.toggle_status', $u->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" 
                                        class="p-1.5 rounded-lg transition-colors {{ $u->status === 'ACTIVE' ? 'text-honey-dark hover:bg-honey-light' : 'text-sage-dark hover:bg-sage-light' }}" 
                                        title="{{ $u->status === 'ACTIVE' ? 'Khóa tài khoản này' : 'Mở khóa tài khoản' }}">
                                        <i data-lucide="{{ $u->status === 'ACTIVE' ? 'lock' : 'unlock' }}" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                                <a href="{{ route('admin.users.edit', $u->id) }}" class="p-1.5 rounded-lg text-charcoallight hover:text-clay hover:bg-cream transition-colors" title="Sửa thông tin">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                    <i data-lucide="users-2" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Không tìm thấy tài khoản người dùng nào</p>
                                <p class="text-xs text-charcoallight mt-1">Hãy thử xóa bộ lọc tìm kiếm hoặc tạo tài khoản mới.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">
                Hiển thị <strong class="text-charcoal">{{ $users->firstItem() }}</strong> - <strong class="text-charcoal">{{ $users->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $users->total() }}</strong> người dùng
            </span>
            <div>
                {{ $users->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
