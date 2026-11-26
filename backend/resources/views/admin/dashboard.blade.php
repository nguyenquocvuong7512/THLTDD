@extends('layouts.admin')

@section('title', 'Bảng Điều Khiển Tổng Quan')

@section('content')
<!-- ==================== 4 THẺ THỐNG KÊ COZY ANIME PASTEL ==================== -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    
    <!-- Thẻ 1: Tổng số sách trên kệ (Pastel Cam Đào) -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft hover:shadow-soft-hover transition-all duration-300 flex items-center justify-between">
        <div>
            <span class="text-xs font-title font-bold text-charcoallight uppercase tracking-wider block mb-1">
                Sách Trên Kệ
            </span>
            <div class="text-2xl font-bold font-title text-charcoal">
                {{ number_format($stats['total_books']) }}
            </div>
            <div class="mt-2 flex items-center gap-1.5 text-xs">
                @if($stats['pending_books'] > 0)
                    <span class="px-2 py-0.5 rounded-full bg-clay-light text-clay font-medium text-[11px]">
                        {{ $stats['pending_books'] }} cuốn chờ duyệt
                    </span>
                @else
                    <span class="px-2 py-0.5 rounded-full bg-sage-light text-sage-dark font-medium text-[11px]">
                        Kệ sách đã gọn gàng
                    </span>
                @endif
            </div>
        </div>
        <div class="w-13 h-13 w-12 h-12 rounded-2xl bg-clay-light flex items-center justify-center text-clay shadow-sm flex-shrink-0">
            <i data-lucide="book-marked" class="w-6 h-6"></i>
        </div>
    </div>

    <!-- Thẻ 2: Đang Trao Đổi (Pastel Tím Oải Hương) -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft hover:shadow-soft-hover transition-all duration-300 flex items-center justify-between">
        <div>
            <span class="text-xs font-title font-bold text-charcoallight uppercase tracking-wider block mb-1">
                Kèo Trao Đổi
            </span>
            <div class="text-2xl font-bold font-title text-charcoal">
                {{ number_format($stats['total_exchanges']) }}
            </div>
            <div class="mt-2 flex items-center gap-1.5 text-xs text-lavender-dark font-medium">
                <span class="px-2 py-0.5 rounded-full bg-lavender-light text-[11px]">
                    {{ $stats['pending_exchanges'] }} yêu cầu mới
                </span>
            </div>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-lavender-light flex items-center justify-center text-lavender-dark shadow-sm flex-shrink-0">
            <i data-lucide="repeat" class="w-6 h-6"></i>
        </div>
    </div>

    <!-- Thẻ 3: Đơn Đặt Mua Sách (Pastel Vàng Mật Ong) -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft hover:shadow-soft-hover transition-all duration-300 flex items-center justify-between">
        <div>
            <span class="text-xs font-title font-bold text-charcoallight uppercase tracking-wider block mb-1">
                Đơn Mua Sách
            </span>
            <div class="text-2xl font-bold font-title text-charcoal">
                {{ number_format($stats['total_orders']) }}
            </div>
            <div class="mt-2 flex items-center gap-1.5 text-xs text-honey-dark font-medium">
                <span class="px-2 py-0.5 rounded-full bg-honey-light text-[11px]">
                    Giao dịch tiệm sách
                </span>
            </div>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-honey-light flex items-center justify-center text-honey-dark shadow-sm flex-shrink-0">
            <i data-lucide="shopping-bag" class="w-6 h-6"></i>
        </div>
    </div>

    <!-- Thẻ 4: Bạn Đọc & Gian Hàng (Pastel Xanh Xô Thơm) -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft hover:shadow-soft-hover transition-all duration-300 flex items-center justify-between">
        <div>
            <span class="text-xs font-title font-bold text-charcoallight uppercase tracking-wider block mb-1">
                Bạn Đọc Mến Mộ
            </span>
            <div class="text-2xl font-bold font-title text-charcoal">
                {{ number_format($stats['total_users']) }}
            </div>
            <div class="mt-2 flex items-center gap-1 text-xs text-sage-dark font-medium">
                <span class="px-2 py-0.5 rounded-full bg-sage-light text-[11px]">
                    {{ $stats['total_shops'] }} gian hàng sách
                </span>
            </div>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-sage-light flex items-center justify-center text-sage-dark shadow-sm flex-shrink-0">
            <i data-lucide="smile" class="w-6 h-6"></i>
        </div>
    </div>
</div>

<!-- ==================== KHỐI ĐIỂM NHẤN: THUẬT TOÁN & BẢO VỆ GIAO DỊCH ==================== -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
    
    <!-- Ghép đôi thông minh -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="px-2.5 py-1 rounded-full bg-honey-light text-honey-dark text-xs font-semibold flex items-center gap-1">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    <span>Thuật Toán Ghép Sách</span>
                </span>
                <span class="text-xs text-charcoallight font-mono">View 2 Chiều</span>
            </div>
            <h3 class="font-title font-bold text-lg text-charcoal mb-1">
                {{ $stats['smart_matches'] }} Cặp Khớp Wishlist
            </h3>
            <p class="text-xs text-charcoallight leading-relaxed mb-4">
                Tự động tìm kiếm bạn đọc A có sách bạn đọc B mong muốn và ngược lại, tính mức tiền bù trừ hợp lý.
            </p>
        </div>
        <a href="{{ route('admin.smart_matches.index') }}" 
           class="inline-flex items-center justify-center gap-2 py-2 px-4 rounded-xl bg-cream border border-warmborder text-xs font-title font-bold text-charcoal hover:bg-clay-light hover:text-clay hover:border-clay/40 transition-colors">
            <span>Khám phá cặp ghép sách</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>

    <!-- Kiểm toán giao dịch an toàn -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="px-2.5 py-1 rounded-full bg-sage-light text-sage-dark text-xs font-semibold flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>Giao Dịch ACID</span>
                </span>
                <span class="text-xs text-charcoallight font-mono">Rollback Safe</span>
            </div>
            <h3 class="font-title font-bold text-lg text-charcoal mb-1">
                {{ $stats['audit_logs'] }} Nhật Ký Kiểm Toán
            </h3>
            <p class="text-xs text-charcoallight leading-relaxed mb-4">
                Lưu vết an toàn cho mọi đơn mua và giao dịch chấp nhận trao đổi sách qua 2 Stored Procedures.
            </p>
        </div>
        <a href="{{ route('admin.audit_logs.index') }}" 
           class="inline-flex items-center justify-center gap-2 py-2 px-4 rounded-xl bg-cream border border-warmborder text-xs font-title font-bold text-charcoal hover:bg-sage-light hover:text-sage-dark hover:border-sage/40 transition-colors">
            <span>Xem nhật ký giao dịch</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>

    <!-- Khóa tồn kho giữ chỗ -->
    <div class="bg-warmwhite rounded-2xl p-5 border border-warmborder shadow-soft flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <span class="px-2.5 py-1 rounded-full bg-lavender-light text-lavender-dark text-xs font-semibold flex items-center gap-1">
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                    <span>Chống Đặt Trùng</span>
                </span>
                <span class="text-xs text-charcoallight font-mono">Pessimistic</span>
            </div>
            <h3 class="font-title font-bold text-lg text-charcoal mb-1">
                {{ $stats['active_locks'] }} Khóa Giữ Chỗ Tồn
            </h3>
            <p class="text-xs text-charcoallight leading-relaxed mb-4">
                Chống tranh chấp khi 2 người cùng bấm đặt cuốn sách cuối cùng với Idempotency Key an toàn.
            </p>
        </div>
        <a href="{{ route('admin.audit_logs.index') }}" 
           class="inline-flex items-center justify-center gap-2 py-2 px-4 rounded-xl bg-cream border border-warmborder text-xs font-title font-bold text-charcoal hover:bg-lavender-light hover:text-lavender-dark hover:border-lavender/40 transition-colors">
            <span>Kiểm tra khóa tồn kho</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</div>

<!-- ==================== BẢNG SÁCH CHỜ DUYỆT & GIAO DỊCH GẦN ĐÂY ==================== -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Cột Trái (2 phần): Sách Chờ Thủ Thư Duyệt Lên Kệ -->
    <div class="lg:col-span-2 space-y-6">
        
        <!-- Box: Sách Đang Chờ Duyệt -->
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft overflow-hidden">
            
            <!-- Tiêu đề box -->
            <div class="p-5 border-b border-warmborder/80 flex items-center justify-between bg-warmwhite">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                        <i data-lucide="hourglass" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-title font-bold text-base text-charcoal">Sách Chờ Duyệt Lên Kệ</h3>
                        <p class="text-xs text-charcoallight">Các cuốn sách mới được bạn đọc gửi lên tiệm</p>
                    </div>
                </div>
                <a href="{{ route('admin.books.index', ['approval_status' => 'PENDING']) }}" 
                   class="text-xs font-title font-bold text-clay hover:text-clay-hover transition-colors">
                    Xem tất cả &rarr;
                </a>
            </div>

            <!-- Bảng sách có header màu be nhạt (#F4EDE8) -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal uppercase tracking-wider">
                            <th class="py-3 px-4 w-14 text-center">Bìa</th>
                            <th class="py-3 px-4">Tựa Sách & Tác Giả</th>
                            <th class="py-3 px-4">Thể Loại</th>
                            <th class="py-3 px-4">Giá Bán</th>
                            <th class="py-3 px-4">Người Gửi</th>
                            <th class="py-3 px-4 text-right">Duyệt Nhanh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-warmborder/60 text-xs">
                        @forelse($pendingBooks as $b)
                            <tr class="hover:bg-cream/60 transition-colors">
                                <!-- Bìa sách bo tròn mềm -->
                                <td class="py-3.5 px-4 text-center">
                                    <img src="{{ $b->cover_url }}" 
                                         alt="{{ $b->title }}" 
                                         class="w-10 h-14 object-cover rounded-lg border border-warmborder shadow-sm inline-block bg-cream"
                                         onerror="this.src='https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=120&q=80'">
                                </td>

                                <!-- Tên & tác giả -->
                                <td class="py-3.5 px-4">
                                    <a href="{{ route('admin.books.edit', $b->id) }}" class="font-title font-bold text-sm text-charcoal hover:text-clay transition-colors block leading-snug">
                                        {{ $b->title }}
                                    </a>
                                    <span class="text-charcoallight text-[11px] block mt-0.5">
                                        {{ $b->author }}
                                    </span>
                                </td>

                                <!-- Danh mục -->
                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2.5 py-1 rounded-full bg-cream border border-warmborder text-charcoal text-[11px] font-medium">
                                        {{ $b->category->name ?? 'Chưa phân loại' }}
                                    </span>
                                </td>

                                <!-- Giá & hình thức -->
                                <td class="py-3.5 px-4">
                                    <div class="font-mono font-bold text-clay text-xs">
                                        {{ number_format($b->price) }} đ
                                    </div>
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-medium mt-1 {{ $b->listing_type === 'EXCHANGE' ? 'bg-lavender-light text-lavender-dark' : ($b->listing_type === 'BOTH' ? 'bg-sage-light text-sage-dark' : 'bg-honey-light text-honey-dark') }}">
                                        {{ $b->listing_type === 'SELL' ? 'Bán' : ($b->listing_type === 'EXCHANGE' ? 'Trao đổi' : 'Bán & Đổi') }}
                                    </span>
                                </td>

                                <!-- Chủ sở hữu -->
                                <td class="py-3.5 px-4">
                                    <span class="font-medium text-charcoal block">{{ $b->owner->full_name ?? 'N/A' }}</span>
                                    @if($b->shop)
                                        <span class="text-charcoallight text-[11px] block">&bull; {{ $b->shop->shop_name }}</span>
                                    @endif
                                </td>

                                <!-- Nút duyệt nhanh -->
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form action="{{ route('admin.books.quick_status', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="approval_status" value="APPROVED">
                                            <button type="submit" 
                                                    class="p-1.5 rounded-lg bg-sage-light text-sage-dark hover:bg-sage hover:text-white transition-colors" 
                                                    title="Duyệt sách lên kệ">
                                                <i data-lucide="check" class="w-4 h-4"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.books.quick_status', $b->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="approval_status" value="REJECTED">
                                            <button type="submit" 
                                                    class="p-1.5 rounded-lg bg-clay-light text-clay hover:bg-clay hover:text-white transition-colors" 
                                                    title="Từ chối sách">
                                                <i data-lucide="x" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-charcoallight">
                                    <div class="w-14 h-14 rounded-full bg-sage-light text-sage-dark flex items-center justify-center mx-auto mb-3">
                                        <i data-lucide="sparkles" class="w-6 h-6"></i>
                                    </div>
                                    <p class="font-title font-bold text-sm text-charcoal">Tất cả sách đã được duyệt gọn gàng!</p>
                                    <p class="text-xs text-charcoallight mt-1">Khi bạn đọc gửi sách mới lên, danh sách sẽ xuất hiện tại đây.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Box 2: Yêu Cầu Trao Đổi Gần Đây -->
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft overflow-hidden">
            <div class="p-5 border-b border-warmborder/80 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-lavender-light text-lavender-dark flex items-center justify-center">
                        <i data-lucide="repeat" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-title font-bold text-base text-charcoal">Giao Dịch Trao Đổi Mới Nhất</h3>
                        <p class="text-xs text-charcoallight">Các kèo sách giao lưu giữa bạn đọc</p>
                    </div>
                </div>
                <a href="{{ route('admin.exchanges.index') }}" class="text-xs font-title font-bold text-clay hover:text-clay-hover">
                    Xem tất cả &rarr;
                </a>
            </div>

            <div class="divide-y divide-warmborder/60">
                @forelse($recentExchanges as $ex)
                    <div class="p-4 hover:bg-cream/50 transition-colors flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-cream border border-warmborder flex items-center justify-center text-clay flex-shrink-0">
                                <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <a href="{{ route('admin.exchanges.show', $ex->id) }}" class="font-title font-bold text-xs text-charcoal hover:text-clay">
                                    {{ $ex->exchange_code }}
                                </a>
                                <div class="text-[11px] text-charcoallight mt-0.5">
                                    <span>{{ $ex->requester->full_name ?? 'N/A' }}</span>
                                    <span class="mx-1 text-warmborder">&bull;</span>
                                    <span>Đổi lấy cuốn <em>"{{ $ex->requestedBook->title ?? 'Sách' }}"</em></span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-medium bg-lavender-light text-lavender-dark">
                                {{ $ex->status }}
                            </span>
                            <div class="text-[10px] text-charcoallight mt-1">
                                {{ $ex->created_at->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-charcoallight text-xs">
                        Chưa có giao dịch trao đổi nào gần đây.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Cột Phải (1 phần): Sách Vừa Cập Nhật & Đơn Mua Mới -->
    <div class="space-y-6">
        
        <!-- Box: Đơn Mua Sách Mới Nhất -->
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft p-5">
            <div class="flex items-center justify-between pb-4 border-b border-warmborder/70 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-honey-light text-honey-dark flex items-center justify-center">
                        <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
                    </span>
                    <h4 class="font-title font-bold text-sm text-charcoal">Đơn Mua Mới</h4>
                </div>
                <a href="{{ route('admin.orders.index') }}" class="text-[11px] text-clay font-bold font-title">Tất cả</a>
            </div>

            <div class="space-y-3">
                @forelse($recentOrders as $ro)
                    <div class="p-3 rounded-xl bg-cream border border-warmborder/70 flex items-center justify-between">
                        <div>
                            <a href="{{ route('admin.orders.show', $ro->id) }}" class="font-title font-bold text-xs text-charcoal hover:text-clay block">
                                {{ $ro->order_code }}
                            </a>
                            <div class="text-[11px] text-charcoallight mt-0.5">
                                {{ $ro->buyer->full_name ?? 'N/A' }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono font-bold text-xs text-clay">
                                {{ number_format($ro->total_amount) }} đ
                            </div>
                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-warmwhite text-charcoallight border border-warmborder mt-1">
                                {{ $ro->order_status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-xs text-charcoallight">
                        Chưa có đơn mua nào.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Box: Kệ Sách Vừa Lên Kệ -->
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft p-5">
            <div class="flex items-center justify-between pb-4 border-b border-warmborder/70 mb-4">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-sage-light text-sage-dark flex items-center justify-center">
                        <i data-lucide="book" class="w-3.5 h-3.5"></i>
                    </span>
                    <h4 class="font-title font-bold text-sm text-charcoal">Sách Mới Cập Nhật</h4>
                </div>
                <a href="{{ route('admin.books.index') }}" class="text-[11px] text-clay font-bold font-title">Xem kho</a>
            </div>

            <div class="space-y-3">
                @forelse($recentBooks as $rb)
                    <div class="flex items-center gap-3 p-2 rounded-xl hover:bg-cream/60 transition-colors">
                        <img src="{{ $rb->cover_url }}" 
                             alt="{{ $rb->title }}" 
                             class="w-9 h-13 object-cover rounded-md border border-warmborder bg-cream flex-shrink-0"
                             onerror="this.src='https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=120&q=80'">
                        <div class="overflow-hidden flex-1">
                            <a href="{{ route('admin.books.edit', $rb->id) }}" class="font-title font-bold text-xs text-charcoal truncate block hover:text-clay">
                                {{ $rb->title }}
                            </a>
                            <div class="text-[11px] text-charcoallight truncate">{{ $rb->author }}</div>
                            <div class="font-mono text-clay text-xs font-semibold mt-0.5">
                                {{ number_format($rb->price) }} đ
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-xs text-charcoallight">
                        Chưa có sách mới.
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
@endsection
