@extends('layouts.admin')

@section('title', 'Quản lý Trao Đổi')
@section('page-title', 'Yêu Cầu Trao Đổi Sách')
@section('page-subtitle', 'Theo dõi các đề xuất hoán đổi sách giữa các bạn đọc và thuật toán so khớp bù trừ tiền')

@section('content')
<!-- Header Toolbar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-title font-bold text-xl text-charcoal flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
            </span>
            Kèo Giao Dịch Trao Đổi Sách
        </h2>
        <p class="text-xs text-charcoallight mt-0.5">Tổng số: <strong class="text-charcoal">{{ $exchanges->total() }}</strong> yêu cầu trong hệ thống</p>
    </div>
</div>

<!-- Bộ Lọc Trao Đổi -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder/60 text-charcoal font-semibold text-sm">
        <i data-lucide="filter" class="w-4 h-4 text-clay"></i>
        <span>Tìm Kiếm & Bộ Lọc Kèo Đổi</span>
    </div>

    <form action="{{ route('admin.exchanges.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Từ khóa tìm kiếm</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-charcoallight"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Mã trao đổi, tên người dùng, tên sách..." 
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
            </div>
        </div>

        <div class="md:col-span-4">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Trạng thái trao đổi</label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả trạng thái</option>
                <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>Chờ phản hồi (PENDING)</option>
                <option value="ACCEPTED" {{ request('status') === 'ACCEPTED' ? 'selected' : '' }}>Đã chấp nhận (ACCEPTED)</option>
                <option value="IN_PROGRESS" {{ request('status') === 'IN_PROGRESS' ? 'selected' : '' }}>Đang vận chuyển đổi (IN_PROGRESS)</option>
                <option value="COMPLETED" {{ request('status') === 'COMPLETED' ? 'selected' : '' }}>Hoàn tất (COMPLETED)</option>
                <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>Từ chối (REJECTED)</option>
                <option value="CANCELLED" {{ request('status') === 'CANCELLED' ? 'selected' : '' }}>Đã hủy (CANCELLED)</option>
            </select>
        </div>

        <div class="md:col-span-2 flex items-center gap-2">
            @if(request()->hasAny(['q', 'status']))
                <a href="{{ route('admin.exchanges.index') }}" class="px-3 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs hover:bg-cream/60 transition-colors" title="Xóa bộ lọc">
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

<!-- Bảng Trao Đổi Sách -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal tracking-wide">
                    <th class="py-3 px-4">Mã Kèo</th>
                    <th class="py-3 px-4">Người Đề Nghị</th>
                    <th class="py-3 px-4">Sách Mang Đổi</th>
                    <th class="py-3 px-4">Người Nhận</th>
                    <th class="py-3 px-4">Sách Muốn Nhận</th>
                    <th class="py-3 px-4">Bù Tiền</th>
                    <th class="py-3 px-4">Độ Khớp</th>
                    <th class="py-3 px-4">Trạng Thái</th>
                    <th class="py-3 px-4 text-right w-24">Chi Tiết</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($exchanges as $ex)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-3.5 px-4">
                            <a href="{{ route('admin.exchanges.show', $ex->id) }}" class="font-mono font-semibold text-clay hover:underline block">
                                {{ $ex->exchange_code }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-charcoal">{{ $ex->requester->full_name ?? 'N/A' }}</span>
                        </td>
                        <td class="py-3.5 px-4 max-w-xs">
                            <span class="px-2 py-0.5 rounded-md text-[11px] bg-cream text-charcoal border border-warmborder/80 truncate block">
                                {{ $ex->offeredBook->title ?? 'Sách đã xóa' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-charcoal">{{ $ex->receiver->full_name ?? 'N/A' }}</span>
                        </td>
                        <td class="py-3.5 px-4 max-w-xs">
                            <span class="px-2 py-0.5 rounded-md text-[11px] bg-clay-light text-clay truncate block font-medium">
                                {{ $ex->requestedBook->title ?? 'Sách đã xóa' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($ex->cash_difference > 0)
                                <span class="font-title font-bold text-rose-500">+{{ number_format($ex->cash_difference) }} đ</span>
                            @else
                                <span class="text-charcoallight text-[11px] italic">Ngang giá</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($ex->match_score)
                                <span class="inline-flex items-center gap-1 font-bold text-honey-dark text-[11px] bg-honey-light px-2 py-0.5 rounded-md">
                                    <i data-lucide="sparkles" class="w-3 h-3 text-honey"></i> {{ $ex->match_score }}%
                                </span>
                            @else
                                <span class="text-charcoallight text-[11px]">Thủ công</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @php
                                $badgeEx = match($ex->status) {
                                    'ACCEPTED' => 'bg-lavender-light text-lavender-dark',
                                    'IN_PROGRESS' => 'bg-honey-light text-honey-dark',
                                    'COMPLETED' => 'bg-sage-light text-sage-dark',
                                    'REJECTED', 'CANCELLED' => 'bg-rose-50 text-rose-600',
                                    default => 'bg-cream text-charcoal border border-warmborder'
                                };
                            @endphp
                            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $badgeEx }}">
                                {{ $ex->status }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <a href="{{ route('admin.exchanges.show', $ex->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-warmborder text-[11px] text-charcoallight hover:text-clay hover:bg-cream transition-colors">
                                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                Xem
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                    <i data-lucide="arrow-left-right" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Chưa có yêu cầu trao đổi nào</p>
                                <p class="text-xs text-charcoallight mt-1">Khi bạn đọc bắt đầu gửi các yêu cầu trao đổi sách, dữ liệu sẽ hiển thị tại đây.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($exchanges->hasPages())
        <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">
                Hiển thị <strong class="text-charcoal">{{ $exchanges->firstItem() }}</strong> - <strong class="text-charcoal">{{ $exchanges->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $exchanges->total() }}</strong> yêu cầu
            </span>
            <div>
                {{ $exchanges->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
