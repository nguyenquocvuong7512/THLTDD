@extends('layouts.admin')

@section('title', 'Quản lý Đơn Mua')
@section('page-title', 'Đơn Hàng Mua Bán Sách')
@section('page-subtitle', 'Quản lý các giao dịch mua sách trực tiếp và theo dõi trạng thái giao hàng')

@section('content')
<!-- Header Toolbar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-title font-bold text-xl text-charcoal flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-lavender-light text-lavender-dark flex items-center justify-center">
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
            </span>
            Đơn Hàng Mua Sách
        </h2>
        <p class="text-xs text-charcoallight mt-0.5">Tổng số: <strong class="text-charcoal">{{ $orders->total() }}</strong> đơn hàng</p>
    </div>
</div>

<!-- Bộ Lọc Đơn Hàng -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder/60 text-charcoal font-semibold text-sm">
        <i data-lucide="filter" class="w-4 h-4 text-clay"></i>
        <span>Tìm Kiếm & Bộ Lọc Đơn Hàng</span>
    </div>

    <form action="{{ route('admin.orders.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-5">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Từ khóa tìm kiếm</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-charcoallight"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Mã đơn hàng, tên người mua, người bán..." 
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
            </div>
        </div>

        <div class="md:col-span-3 col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Trạng thái đơn hàng</label>
            <select name="order_status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả trạng thái</option>
                <option value="PENDING" {{ request('order_status') === 'PENDING' ? 'selected' : '' }}>Chờ xử lý (PENDING)</option>
                <option value="CONFIRMED" {{ request('order_status') === 'CONFIRMED' ? 'selected' : '' }}>Đã xác nhận (CONFIRMED)</option>
                <option value="SHIPPING" {{ request('order_status') === 'SHIPPING' ? 'selected' : '' }}>Đang giao hàng (SHIPPING)</option>
                <option value="COMPLETED" {{ request('order_status') === 'COMPLETED' ? 'selected' : '' }}>Hoàn tất (COMPLETED)</option>
                <option value="CANCELLED" {{ request('order_status') === 'CANCELLED' ? 'selected' : '' }}>Đã hủy (CANCELLED)</option>
                <option value="RETURNED" {{ request('order_status') === 'RETURNED' ? 'selected' : '' }}>Đổi trả (RETURNED)</option>
            </select>
        </div>

        <div class="md:col-span-2 col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Thanh toán</label>
            <select name="payment_status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả thanh toán</option>
                <option value="UNPAID" {{ request('payment_status') === 'UNPAID' ? 'selected' : '' }}>Chưa thanh toán (UNPAID)</option>
                <option value="PAID" {{ request('payment_status') === 'PAID' ? 'selected' : '' }}>Đã thanh toán (PAID)</option>
                <option value="REFUNDED" {{ request('payment_status') === 'REFUNDED' ? 'selected' : '' }}>Hoàn tiền (REFUNDED)</option>
            </select>
        </div>

        <div class="md:col-span-2 flex items-center gap-2">
            @if(request()->hasAny(['q', 'order_status', 'payment_status']))
                <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs hover:bg-cream/60 transition-colors" title="Xóa bộ lọc">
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

<!-- Bảng Đơn Hàng -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal tracking-wide">
                    <th class="py-3 px-4">Mã Đơn Hàng</th>
                    <th class="py-3 px-4">Người Mua</th>
                    <th class="py-3 px-4">Người Bán</th>
                    <th class="py-3 px-4">Tổng Tiền</th>
                    <th class="py-3 px-4">Phương Thức</th>
                    <th class="py-3 px-4">Thanh Toán</th>
                    <th class="py-3 px-4">Trạng Thái Đơn</th>
                    <th class="py-3 px-4">Ngày Đặt</th>
                    <th class="py-3 px-4 text-right w-24">Chi Tiết</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($orders as $order)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-3.5 px-4">
                            <a href="{{ route('admin.orders.show', $order->id) }}" class="font-mono font-semibold text-clay hover:underline block">
                                {{ $order->order_code }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-charcoal block">{{ $order->buyer->full_name ?? 'N/A' }}</span>
                            <span class="text-[11px] text-charcoallight">{{ $order->buyer->phone ?? '' }}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="text-charcoal">{{ $order->seller->full_name ?? 'N/A' }}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-title font-bold text-clay">{{ number_format($order->total_amount) }} đ</div>
                            @if($order->discount_amount > 0)
                                <span class="inline-block text-[10px] text-sage-dark bg-sage-light px-1.5 py-0.2 rounded font-medium mt-0.5">
                                    Giảm {{ number_format($order->discount_amount) }}đ
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-cream text-charcoal border border-warmborder/70">
                                {{ $order->payment_method }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($order->payment_status === 'PAID')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                                    <i data-lucide="check-circle" class="w-3 h-3"></i> Đã thanh toán
                                </span>
                            @elseif($order->payment_status === 'REFUNDED')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-600">
                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i> Hoàn tiền
                                </span>
                            @else
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-honey-light text-honey-dark">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Chưa thanh toán
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @php
                                $badgeStatus = match($order->order_status) {
                                    'COMPLETED' => 'bg-sage-light text-sage-dark',
                                    'CONFIRMED', 'SHIPPING' => 'bg-lavender-light text-lavender-dark',
                                    'CANCELLED', 'RETURNED' => 'bg-rose-50 text-rose-600',
                                    default => 'bg-honey-light text-honey-dark'
                                };
                            @endphp
                            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $badgeStatus }}">
                                {{ $order->order_status }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-[11px] text-charcoallight font-mono">
                            {{ $order->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <a href="{{ route('admin.orders.show', $order->id) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-warmborder text-[11px] text-charcoallight hover:text-clay hover:bg-cream transition-colors">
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
                                    <i data-lucide="shopping-bag" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Chưa có đơn hàng nào</p>
                                <p class="text-xs text-charcoallight mt-1">Khi bạn đọc đặt mua sách trong ứng dụng, danh sách sẽ hiển thị tại đây.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">
                Hiển thị <strong class="text-charcoal">{{ $orders->firstItem() }}</strong> - <strong class="text-charcoal">{{ $orders->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $orders->total() }}</strong> đơn hàng
            </span>
            <div>
                {{ $orders->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
