@extends('layouts.admin')

@section('title', 'Bảng Điều Khiển Tổng Quan')

@push('styles')
<style>
    .bookswap-card {
        background-color: #FFFFFF;
        border: 1px solid #F3E5DC;
        box-shadow: 0 6px 20px -4px rgba(48, 60, 91, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .bookswap-card:hover {
        box-shadow: 0 12px 26px -6px rgba(48, 60, 91, 0.08);
    }
    @media (prefers-reduced-motion: reduce) {
        .bookswap-card, .bookswap-card * {
            transition: none !important;
            animation: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $orderStatusMap = [
        'PENDING' => ['label' => 'Chờ xác nhận', 'class' => 'bg-[#FFF7F2] text-[#B45309] border-[#F2CC8F]'],
        'CONFIRMED' => ['label' => 'Đã xác nhận', 'class' => 'bg-[#F5F3FF] text-[#5B459E] border-[#B8A6DC]/60'],
        'SHIPPING' => ['label' => 'Đang giao hàng', 'class' => 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]'],
        'COMPLETED' => ['label' => 'Đã hoàn thành', 'class' => 'bg-[#EAF2EE] text-[#2F5D46] border-[#A6C5B3]'],
        'DELIVERED' => ['label' => 'Đã hoàn thành', 'class' => 'bg-[#EAF2EE] text-[#2F5D46] border-[#A6C5B3]'],
        'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'bg-[#FDECE8] text-[#B83B2A] border-[#F9DCD8]'],
    ];

    $exchangeStatusMap = [
        'PENDING' => ['label' => 'Chờ phản hồi', 'class' => 'bg-[#FFF7F2] text-[#B45309] border-[#F2CC8F]'],
        'ACCEPTED' => ['label' => 'Đã chấp nhận', 'class' => 'bg-[#EAF2EE] text-[#2F5D46] border-[#A6C5B3]'],
        'COMPLETED' => ['label' => 'Hoàn tất', 'class' => 'bg-[#EAF2EE] text-[#2F5D46] border-[#A6C5B3]'],
        'REJECTED' => ['label' => 'Từ chối', 'class' => 'bg-[#FDECE8] text-[#B83B2A] border-[#F9DCD8]'],
        'CANCELLED' => ['label' => 'Đã hủy', 'class' => 'bg-[#FDECE8] text-[#B83B2A] border-[#F9DCD8]'],
    ];
@endphp

<!-- ==================== 1. WELCOME HERO SECTION (JAPANESE ANIME BOOKSTORE) ==================== -->
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#FFF7F2] via-[#FFFFFF] to-[#F9DCD8]/45 border border-[#F3E5DC] p-6 sm:p-7 mb-6 shadow-[0_10px_30px_-8px_rgba(48,60,91,0.07)]">
    <!-- Subtle Sakura & Editorial Accents -->
    <div class="pointer-events-none absolute -right-12 -top-12 w-56 h-56 rounded-full bg-[#F9DCD8]/35 blur-2xl"></div>
    <div class="pointer-events-none absolute left-1/3 -bottom-10 w-44 h-44 rounded-full bg-[#A6C5B3]/20 blur-2xl"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            <!-- Cozy Bookstore Icon -->
            <div class="w-16 h-16 rounded-2xl border border-[#F9DCD8] bg-[#FFF7F2] shadow-sm flex items-center justify-center text-[#E98A70] flex-shrink-0">
                <i data-lucide="book-heart" class="w-8 h-8"></i>
            </div>

            <!-- Contextual Greeting & Daily Summary -->
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F9DCD8]/60 border border-[#F9DCD8] text-[#303C5B] text-[11px] font-title font-bold mb-2">
                    <span class="w-2 h-2 rounded-full bg-[#E98A70]"></span>
                    <span>Tiệm Sách Nhỏ BookSwap</span>
                </div>
                <h1 class="font-title font-bold text-xl sm:text-2xl text-[#303C5B] tracking-tight leading-snug">
                    Xin Chào!
                </h1>
                <p class="text-xs sm:text-sm text-[#56607A] mt-1 max-w-2xl leading-relaxed">
                    @if($stats['pending_books'] > 0 || $stats['pending_exchanges'] > 0)
                        Hôm nay tiệm có <strong class="text-[#E98A70] font-semibold">{{ $stats['pending_books'] }} cuốn sách chờ duyệt</strong> và <strong class="text-[#6845B2] font-semibold">{{ $stats['pending_exchanges'] }} yêu cầu trao đổi</strong> đang đợi bạn xem qua.
                    @else
                        Kệ sách hôm nay thật gọn gàng và bình yên. Chúc bạn một ngày vận hành tiệm sách thật nhiều niềm vui!
                    @endif
                </p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="flex flex-wrap items-center gap-3 flex-shrink-0">
            <a href="{{ route('admin.books.index', ['approval_status' => 'PENDING']) }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-[#E98A70] hover:bg-[#D97458] text-white text-xs font-title font-bold shadow-sm hover:shadow-md transition-all duration-200 whitespace-nowrap">
                <i data-lucide="book-open-check" class="w-4 h-4"></i>
                <span>Duyệt sách chờ ({{ $stats['pending_books'] }})</span>
            </a>
            <a href="{{ route('admin.orders.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-[#FFFFFF] hover:bg-[#FFF7F2] text-[#303C5B] border border-[#EADDD7] text-xs font-title font-bold transition-all duration-200 whitespace-nowrap">
                <i data-lucide="shopping-bag" class="w-4 h-4 text-[#E98A70]"></i>
                <span>Xem đơn hàng</span>
            </a>
        </div>
    </div>
</section>

<!-- ==================== 2. KPI CARDS (4 THẺ TỔNG QUAN) ==================== -->
<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
    <!-- 1. Sách trên kệ -->
    <div class="bookswap-card rounded-2xl p-5 bg-[#FFF7F2]/70 border-[#F9DCD8]">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block mb-1.5">
                    Sách Trên Kệ
                </span>
                <div class="text-2xl sm:text-3xl font-bold font-title text-[#303C5B] leading-none">
                    {{ number_format($stats['total_books']) }}
                </div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#F9DCD8]/70 text-[#D96B4F] flex items-center justify-center flex-shrink-0">
                <i data-lucide="book-marked" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-[#F3E5DC] flex items-center justify-between gap-2">
            @if($stats['pending_books'] > 0)
                <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-0.5 rounded-full bg-[#E98A70]/15 text-[#B84A2F] font-semibold text-[11px]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#E98A70]"></span>
                    {{ $stats['pending_books'] }} cuốn chờ duyệt
                </span>
            @else
                <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full bg-[#A6C5B3]/30 text-[#2F5D46] font-semibold text-[11px]">
                    Kệ sách gọn gàng
                </span>
            @endif
            <a href="{{ route('admin.books.index') }}" class="text-[11px] font-semibold text-[#56607A] hover:text-[#E98A70] transition-colors">Chi tiết &rarr;</a>
        </div>
    </div>

    <!-- 2. Yêu cầu trao đổi -->
    <div class="bookswap-card rounded-2xl p-5 bg-[#FFFFFF] border-[#E4DCF5]">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block mb-1.5">
                    Yêu Cầu Trao Đổi
                </span>
                <div class="text-2xl sm:text-3xl font-bold font-title text-[#303C5B] leading-none">
                    {{ number_format($stats['total_exchanges']) }}
                </div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#B8A6DC]/25 text-[#5B459E] flex items-center justify-center flex-shrink-0">
                <i data-lucide="repeat" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-[#F3E5DC] flex items-center justify-between gap-2">
            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full bg-[#B8A6DC]/25 text-[#5B459E] font-semibold text-[11px]">
                {{ $stats['pending_exchanges'] }} yêu cầu mới
            </span>
            <a href="{{ route('admin.exchanges.index') }}" class="text-[11px] font-semibold text-[#56607A] hover:text-[#5B459E] transition-colors">Chi tiết &rarr;</a>
        </div>
    </div>

    <!-- 3. Đơn mua sách -->
    <div class="bookswap-card rounded-2xl p-5 bg-[#FFFFFF] border-[#F2CC8F]/70">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block mb-1.5">
                    Đơn Mua Sách
                </span>
                <div class="text-2xl sm:text-3xl font-bold font-title text-[#303C5B] leading-none">
                    {{ number_format($stats['total_orders']) }}
                </div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#FDF6EA] border border-[#F2CC8F]/60 text-[#926115] flex items-center justify-center flex-shrink-0">
                <i data-lucide="shopping-bag" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-[#F3E5DC] flex items-center justify-between gap-2">
            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full bg-[#FDF6EA] text-[#926115] font-semibold text-[11px]">
                {{ number_format($recentOrders->sum('total_amount')) }} đ gần đây
            </span>
            <a href="{{ route('admin.orders.index') }}" class="text-[11px] font-semibold text-[#56607A] hover:text-[#926115] transition-colors">Chi tiết &rarr;</a>
        </div>
    </div>

    <!-- 4. Bạn đọc -->
    <div class="bookswap-card rounded-2xl p-5 bg-[#FFFFFF] border-[#A6C5B3]/60">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block mb-1.5">
                    Bạn Đọc
                </span>
                <div class="text-2xl sm:text-3xl font-bold font-title text-[#303C5B] leading-none">
                    {{ number_format($stats['total_users']) }}
                </div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#A6C5B3]/25 text-[#2F5D46] flex items-center justify-center flex-shrink-0">
                <i data-lucide="users" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-[#F3E5DC] flex items-center justify-between gap-2">
            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full bg-[#A6C5B3]/25 text-[#2F5D46] font-semibold text-[11px]">
                {{ $stats['total_shops'] }} gian hàng đối tác
            </span>
            <a href="{{ route('admin.users.index') }}" class="text-[11px] font-semibold text-[#56607A] hover:text-[#2F5D46] transition-colors">Chi tiết &rarr;</a>
        </div>
    </div>
</section>

<!-- ==================== 3. ANALYTICS & ACTIVITY SUMMARY (THAY THẾ 3 THẺ KỸ THUẬT) ==================== -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
    <!-- Hoạt động trao đổi sách -->
    <div class="bookswap-card rounded-2xl p-5 flex items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block">Hoạt Động Trao Đổi</span>
            <div class="font-title font-bold text-base text-[#303C5B] mt-1">
                {{ $recentExchanges->count() }} giao dịch gần nhất
            </div>
            <p class="text-xs text-[#56607A] mt-1">
                Đang có {{ $stats['pending_exchanges'] }} yêu cầu chờ xử lý
            </p>
        </div>
        <a href="{{ route('admin.exchanges.index') }}"
           class="w-10 h-10 rounded-xl bg-[#B8A6DC]/20 text-[#5B459E] hover:bg-[#B8A6DC]/35 flex items-center justify-center flex-shrink-0 transition-colors"
           title="Xem yêu cầu trao đổi">
            <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
        </a>
    </div>

    <!-- Tình trạng đơn hàng -->
    <div class="bookswap-card rounded-2xl p-5 flex items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block">Tình Trạng Đơn Hàng</span>
            <div class="font-title font-bold text-base text-[#303C5B] mt-1">
                {{ $recentOrders->whereIn('order_status', ['PENDING', 'CONFIRMED', 'SHIPPING'])->count() }} đơn đang xử lý
            </div>
            <p class="text-xs text-[#56607A] mt-1">
                Trong tổng số {{ $recentOrders->count() }} đơn mua mới nhất
            </p>
        </div>
        <a href="{{ route('admin.orders.index') }}"
           class="w-10 h-10 rounded-xl bg-[#FDF6EA] text-[#926115] hover:bg-[#F2CC8F]/40 flex items-center justify-center flex-shrink-0 transition-colors"
           title="Xem đơn mua sách">
            <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
        </a>
    </div>

    <!-- Sách cần chú ý / Kiểm duyệt -->
    <div class="bookswap-card rounded-2xl p-5 flex items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-title font-bold text-[#56607A] uppercase tracking-wider block">Kiểm Duyệt Kệ Sách</span>
            <div class="font-title font-bold text-base text-[#303C5B] mt-1">
                {{ $stats['pending_books'] }} sách chờ lên kệ
            </div>
            <p class="text-xs text-[#56607A] mt-1">
                {{ $recentBooks->count() }} đầu sách vừa được cập nhật
            </p>
        </div>
        <a href="{{ route('admin.books.index', ['approval_status' => 'PENDING']) }}"
           class="w-10 h-10 rounded-xl bg-[#F9DCD8]/60 text-[#B84A2F] hover:bg-[#F9DCD8] flex items-center justify-center flex-shrink-0 transition-colors"
           title="Kiểm duyệt sách">
            <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
        </a>
    </div>
</section>

<!-- ==================== 4. MAIN WORKSPACE: SÁCH CHỜ DUYỆT (7) & ĐƠN MUA / TRAO ĐỔI (5) ==================== -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

    <!-- CỘT TRÁI (7 PHẦN): Sách Chờ Duyệt Lên Kệ + Giao Dịch Trao Đổi -->
    <div class="xl:col-span-7 space-y-6">

        <!-- Sách Chờ Duyệt Lên Kệ -->
        <div class="bookswap-card rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-[#F3E5DC] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#F9DCD8]/65 text-[#D96B4F] flex items-center justify-center flex-shrink-0">
                        <i data-lucide="hourglass" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-title font-bold text-base text-[#303C5B] leading-tight">Sách Chờ Duyệt Lên Kệ</h3>
                        <p class="text-xs text-[#56607A]">Các cuốn sách mới được bạn đọc gửi lên tiệm</p>
                    </div>
                </div>
                <a href="{{ route('admin.books.index', ['approval_status' => 'PENDING']) }}"
                   class="text-xs font-title font-bold text-[#E98A70] hover:text-[#C95A41] transition-colors whitespace-nowrap">
                    Xem tất cả &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#FFF7F2] border-b border-[#F3E5DC] text-[11px] font-title font-bold text-[#303C5B] uppercase tracking-wider">
                            <th class="py-3 px-4">Sách & Tác Giả</th>
                            <th class="py-3 px-4">Thể Loại</th>
                            <th class="py-3 px-4">Giá & Hình Thức</th>
                            <th class="py-3 px-4">Người Gửi</th>
                            <th class="py-3 px-4 text-right">Duyệt Nhanh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F3E5DC]/70 text-xs">
                        @forelse($pendingBooks as $b)
                            <tr class="hover:bg-[#FFF7F2]/70 transition-colors">
                                <!-- Bìa sách + Tên & Tác giả -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $b->cover_url }}"
                                             alt="{{ $b->title }}"
                                             class="w-11 h-15 object-cover rounded-xl border border-[#EADDD7] shadow-sm bg-[#FFF7F2] flex-shrink-0"
                                             onerror="this.src='https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=120&q=80'">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.books.edit', $b->id) }}"
                                               class="font-title font-bold text-sm text-[#303C5B] hover:text-[#E98A70] transition-colors block leading-snug">
                                                {{ $b->title }}
                                            </a>
                                            <span class="text-[#56607A] text-[11px] block mt-0.5">
                                                {{ $b->author }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Thể loại -->
                                <td class="py-3.5 px-4">
                                    <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full bg-[#FFF7F2] border border-[#EADDD7] text-[#303C5B] text-[11px] font-medium">
                                        {{ $b->category->name ?? 'Chưa phân loại' }}
                                    </span>
                                </td>

                                <!-- Giá & Hình thức -->
                                <td class="py-3.5 px-4">
                                    <div class="font-mono font-bold text-[#D96B4F] text-xs whitespace-nowrap">
                                        {{ number_format($b->price) }} đ
                                    </div>
                                    <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold mt-1 {{ $b->listing_type === 'EXCHANGE' ? 'bg-[#B8A6DC]/25 text-[#5B459E]' : ($b->listing_type === 'BOTH' ? 'bg-[#A6C5B3]/30 text-[#2F5D46]' : 'bg-[#FDF6EA] text-[#926115]') }}">
                                        {{ $b->listing_type === 'SELL' ? 'Bán' : ($b->listing_type === 'EXCHANGE' ? 'Trao đổi' : 'Bán & Đổi') }}
                                    </span>
                                </td>

                                <!-- Người gửi -->
                                <td class="py-3.5 px-4">
                                    <span class="font-medium text-[#303C5B] block">{{ $b->owner->full_name ?? 'N/A' }}</span>
                                    @if($b->shop)
                                        <span class="text-[#56607A] text-[11px] block">&bull; {{ $b->shop->shop_name }}</span>
                                    @endif
                                </td>

                                <!-- Duyệt nhanh -->
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form action="{{ route('admin.books.quick_status', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="approval_status" value="APPROVED">
                                            <button type="submit"
                                                    class="w-8 h-8 rounded-xl bg-[#EAF2EE] text-[#2F5D46] border border-[#A6C5B3]/60 hover:bg-[#2F5D46] hover:text-white transition-all duration-200 inline-flex items-center justify-center"
                                                    title="Duyệt sách lên kệ">
                                                <i data-lucide="check" class="w-4 h-4"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.books.quick_status', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="approval_status" value="REJECTED">
                                            <button type="submit"
                                                    class="w-8 h-8 rounded-xl bg-[#FDECE8] text-[#B83B2A] border border-[#F9DCD8] hover:bg-[#E98A70] hover:text-white transition-all duration-200 inline-flex items-center justify-center"
                                                    title="Từ chối sách">
                                                <i data-lucide="x" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-[#56607A]">
                                    <div class="w-14 h-14 rounded-2xl bg-[#EAF2EE] text-[#2F5D46] flex items-center justify-center mx-auto mb-3">
                                        <i data-lucide="sparkles" class="w-6 h-6"></i>
                                    </div>
                                    <p class="font-title font-bold text-sm text-[#303C5B]">Tất cả sách đã được duyệt gọn gàng!</p>
                                    <p class="text-xs text-[#56607A] mt-1">Khi bạn đọc gửi sách mới lên, danh sách sẽ xuất hiện tại đây.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Giao Dịch Trao Đổi Mới Nhất -->
        <div class="bookswap-card rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-[#F3E5DC] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-[#B8A6DC]/25 text-[#5B459E] flex items-center justify-center flex-shrink-0">
                        <i data-lucide="repeat" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-title font-bold text-base text-[#303C5B] leading-tight">Giao Dịch Trao Đổi Mới Nhất</h3>
                        <p class="text-xs text-[#56607A]">Các kèo sách giao lưu giữa bạn đọc</p>
                    </div>
                </div>
                <a href="{{ route('admin.exchanges.index') }}" class="text-xs font-title font-bold text-[#E98A70] hover:text-[#C95A41] transition-colors whitespace-nowrap">
                    Xem tất cả &rarr;
                </a>
            </div>

            <div class="divide-y divide-[#F3E5DC]/70">
                @forelse($recentExchanges as $ex)
                    @php
                        $exBadge = $exchangeStatusMap[$ex->status] ?? ['label' => $ex->status, 'class' => 'bg-[#F5F3FF] text-[#5B459E] border-[#B8A6DC]/60'];
                    @endphp
                    <div class="p-4 hover:bg-[#FFF7F2]/60 transition-colors flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#FFF7F2] border border-[#EADDD7] flex items-center justify-center text-[#E98A70] flex-shrink-0">
                                <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('admin.exchanges.show', $ex->id) }}" class="font-title font-bold text-xs text-[#303C5B] hover:text-[#E98A70] transition-colors block truncate">
                                    {{ $ex->exchange_code }}
                                </a>
                                <div class="text-[11px] text-[#56607A] mt-0.5 truncate">
                                    <span>{{ $ex->requester->full_name ?? 'N/A' }}</span>
                                    <span class="mx-1 text-[#EADDD7]">&bull;</span>
                                    <span>Đổi lấy cuốn <em>"{{ $ex->requestedBook->title ?? 'Sách' }}"</em></span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $exBadge['class'] }}">
                                {{ $exBadge['label'] }}
                            </span>
                            <div class="text-[10px] text-[#56607A] mt-1 whitespace-nowrap">
                                {{ $ex->created_at->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-[#56607A] text-xs">
                        Chưa có giao dịch trao đổi nào gần đây.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- CỘT PHẢI (5 PHẦN): Đơn Mua Mới & Sách Mới Cập Nhật -->
    <div class="xl:col-span-5 space-y-6">

        <!-- Đơn Mua Mới -->
        <div class="bookswap-card rounded-2xl p-5">
            <div class="flex items-center justify-between pb-4 border-b border-[#F3E5DC] mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-[#FDF6EA] border border-[#F2CC8F]/60 text-[#926115] flex items-center justify-center">
                        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    </span>
                    <h4 class="font-title font-bold text-sm text-[#303C5B]">Đơn Mua Mới</h4>
                </div>
                <a href="{{ route('admin.orders.index') }}" class="text-xs text-[#E98A70] hover:text-[#C95A41] font-bold font-title transition-colors">Tất cả &rarr;</a>
            </div>

            <div class="space-y-3">
                @forelse($recentOrders as $ro)
                    @php
                        $oBadge = $orderStatusMap[$ro->order_status] ?? ['label' => $ro->order_status, 'class' => 'bg-[#FFF7F2] text-[#303C5B] border-[#EADDD7]'];
                    @endphp
                    <div class="p-3.5 rounded-xl bg-[#FFF7F2]/75 border border-[#F3E5DC] hover:bg-[#FFF7F2] transition-colors flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', $ro->id) }}" class="font-title font-bold text-xs text-[#303C5B] hover:text-[#E98A70] transition-colors block truncate">
                                {{ $ro->order_code }}
                            </a>
                            <div class="text-[11px] text-[#56607A] mt-0.5 truncate">
                                {{ $ro->buyer->full_name ?? 'N/A' }}
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <div class="font-mono font-bold text-xs text-[#D96B4F] whitespace-nowrap">
                                {{ number_format($ro->total_amount) }} đ
                            </div>
                            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-semibold border mt-1 {{ $oBadge['class'] }}">
                                {{ $oBadge['label'] }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 text-xs text-[#56607A]">
                        Chưa có đơn mua nào.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Sách Mới Cập Nhật -->
        <div class="bookswap-card rounded-2xl p-5">
            <div class="flex items-center justify-between pb-4 border-b border-[#F3E5DC] mb-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-[#EAF2EE] text-[#2F5D46] flex items-center justify-center">
                        <i data-lucide="book" class="w-4 h-4"></i>
                    </span>
                    <h4 class="font-title font-bold text-sm text-[#303C5B]">Sách Mới Cập Nhật</h4>
                </div>
                <a href="{{ route('admin.books.index') }}" class="text-xs text-[#E98A70] hover:text-[#C95A41] font-bold font-title transition-colors">Xem kho &rarr;</a>
            </div>

            <div class="space-y-3">
                @forelse($recentBooks as $rb)
                    <div class="flex items-center gap-3 p-2.5 rounded-xl hover:bg-[#FFF7F2]/80 transition-colors">
                        <img src="{{ $rb->cover_url }}"
                             alt="{{ $rb->title }}"
                             class="w-10 h-14 object-cover rounded-lg border border-[#EADDD7] bg-[#FFF7F2] flex-shrink-0"
                             onerror="this.src='https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=120&q=80'">
                        <div class="overflow-hidden flex-1">
                            <a href="{{ route('admin.books.edit', $rb->id) }}" class="font-title font-bold text-xs text-[#303C5B] truncate block hover:text-[#E98A70] transition-colors">
                                {{ $rb->title }}
                            </a>
                            <div class="text-[11px] text-[#56607A] truncate">{{ $rb->author }}</div>
                            <div class="font-mono text-[#D96B4F] text-xs font-semibold mt-0.5">
                                {{ number_format($rb->price) }} đ
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 text-xs text-[#56607A]">
                        Chưa có sách mới.
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
