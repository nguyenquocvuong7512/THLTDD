@extends('layouts.admin')

@section('title', 'Quản lý Gian Hàng Đối Tác')
@section('page-title', 'Gian Hàng Đối Tác (Shops)')
@section('page-subtitle', 'Kiểm duyệt gian hàng người bán, thông tin kho lấy hàng và chỉ số vận hành')

@section('content')
<!-- Header Toolbar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-title font-bold text-xl text-charcoal flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-honey-light text-honey-dark flex items-center justify-center">
                <i data-lucide="store" class="w-4 h-4"></i>
            </span>
            Gian Hàng Người Bán & Đối Tác
        </h2>
        <p class="text-xs text-charcoallight mt-0.5">Tổng số: <strong class="text-charcoal">{{ $shops->total() }}</strong> gian hàng đã đăng ký</p>
    </div>
</div>

<!-- Bộ Lọc Gian Hàng -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder/60 text-charcoal font-semibold text-sm">
        <i data-lucide="filter" class="w-4 h-4 text-clay"></i>
        <span>Tìm Kiếm & Bộ Lọc Gian Hàng</span>
    </div>

    <form action="{{ route('admin.shops.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Từ khóa tìm kiếm</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-charcoallight"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Tên gian hàng, địa chỉ lấy hàng, chủ shop..." 
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
            </div>
        </div>

        <div class="md:col-span-4">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Trạng thái xét duyệt</label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả trạng thái</option>
                <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>Chờ duyệt (PENDING)</option>
                <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>Đã duyệt hoạt động (APPROVED)</option>
                <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>Bị từ chối (REJECTED)</option>
                <option value="SUSPENDED" {{ request('status') === 'SUSPENDED' ? 'selected' : '' }}>Tạm đình chỉ (SUSPENDED)</option>
            </select>
        </div>

        <div class="md:col-span-2 flex items-center gap-2">
            @if(request()->hasAny(['q', 'status']))
                <a href="{{ route('admin.shops.index') }}" class="px-3 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs hover:bg-cream/60 transition-colors" title="Xóa bộ lọc">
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

<!-- Bảng Gian Hàng -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal tracking-wide">
                    <th class="py-3 px-4 w-14">#ID</th>
                    <th class="py-3 px-4">Gian Hàng</th>
                    <th class="py-3 px-4">Chủ Sở Hữu (Seller)</th>
                    <th class="py-3 px-4">Kho Lấy Hàng</th>
                    <th class="py-3 px-4">Đánh Giá TB</th>
                    <th class="py-3 px-4">Kho Sách</th>
                    <th class="py-3 px-4">Trạng Thái</th>
                    <th class="py-3 px-4 text-right w-44">Xét Duyệt</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($shops as $shop)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-3.5 px-4 font-mono text-charcoallight">#{{ $shop->id }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2.5">
                                @if($shop->image_url)
                                    <img src="{{ asset($shop->image_url) }}" alt="{{ $shop->shop_name }}" class="w-10 h-10 rounded-lg object-cover border border-warmborder shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-lg bg-honey-light text-honey-dark flex items-center justify-center shrink-0">
                                        <i data-lucide="store" class="w-4 h-4"></i>
                                    </div>
                                @endif
                                <div>
                                    <span class="font-title font-semibold text-charcoal text-xs block">{{ $shop->shop_name }}</span>
                                    <span class="text-[11px] text-charcoallight line-clamp-1 max-w-xs mt-0.5">
                                        {{ $shop->description ?? 'Chưa có mô tả giới thiệu' }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-charcoal block">{{ $shop->seller->full_name ?? 'N/A' }}</span>
                            <span class="text-[11px] text-charcoallight">{{ $shop->seller->email ?? '' }}</span>
                        </td>
                        <td class="py-3.5 px-4 max-w-xs">
                            <div class="inline-flex items-center gap-1 text-[11px] text-charcoallight">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-clay shrink-0"></i>
                                <span class="line-clamp-1">{{ $shop->pickup_address ?? 'Chưa cập nhật' }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-flex items-center gap-1 font-bold text-honey-dark text-xs bg-honey-light px-2 py-0.5 rounded-md">
                                <i data-lucide="star" class="w-3 h-3 fill-honey text-honey"></i> {{ number_format($shop->rating_avg, 2) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-medium bg-cream text-charcoal border border-warmborder/80">
                                {{ $shop->books_count }} cuốn
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($shop->approval_status === 'APPROVED')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                                    <i data-lucide="check-circle" class="w-3 h-3"></i> Đã duyệt
                                </span>
                            @elseif($shop->approval_status === 'PENDING')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-honey-light text-honey-dark">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Chờ duyệt
                                </span>
                            @elseif($shop->approval_status === 'REJECTED')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-600">
                                    <i data-lucide="x-circle" class="w-3 h-3"></i> Từ chối
                                </span>
                            @else
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-cream text-charcoallight">
                                    Tạm đình chỉ
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1 justify-end">
                                @if($shop->approval_status !== 'APPROVED')
                                    <form action="{{ route('admin.shops.update_status', $shop->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="APPROVED">
                                        <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-sage-dark bg-sage-light hover:bg-sage/30 text-[11px] font-medium transition-colors" title="Duyệt hoạt động">
                                            <i data-lucide="check" class="w-3 h-3"></i> Duyệt
                                        </button>
                                    </form>
                                @endif

                                @if($shop->approval_status !== 'REJECTED')
                                    <form action="{{ route('admin.shops.update_status', $shop->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="REJECTED">
                                        <button type="submit" class="p-1 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors" title="Từ chối gian hàng">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                @endif

                                @if($shop->approval_status === 'APPROVED')
                                    <form action="{{ route('admin.shops.update_status', $shop->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="SUSPENDED">
                                        <button type="submit" class="p-1 rounded-lg text-honey-dark hover:bg-honey-light transition-colors" title="Tạm đình chỉ">
                                            <i data-lucide="pause-circle" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                    <i data-lucide="store" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Không tìm thấy gian hàng nào</p>
                                <p class="text-xs text-charcoallight mt-1">Hãy thử xóa bộ lọc tìm kiếm hoặc kiểm tra lại trạng thái đăng ký.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($shops->hasPages())
        <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">
                Hiển thị <strong class="text-charcoal">{{ $shops->firstItem() }}</strong> - <strong class="text-charcoal">{{ $shops->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $shops->total() }}</strong> gian hàng
            </span>
            <div>
                {{ $shops->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
