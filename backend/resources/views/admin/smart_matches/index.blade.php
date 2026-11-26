@extends('layouts.admin')

@section('title', 'Ghép Đôi Trao Đổi Thông Minh')
@section('page-title', 'Ghép Đôi Trao Đổi Thông Minh')
@section('page-subtitle', 'Thuật toán đối ứng 2 chiều tự động tìm kiếm người dùng có sách mong muốn qua MySQL View')

@section('content')
<!-- Card Giải Thích Kỹ Thuật (Cozy Technical Card) -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-6 mb-6 shadow-sm">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-2">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-lavender-light text-lavender-dark">
                    <i data-lucide="cpu" class="w-3.5 h-3.5"></i> MySQL 8.0+ View
                </span>
                <span class="font-title font-bold text-charcoal text-sm">
                    Thuật Toán Ghép Đôi 2 Chiều: <code class="font-mono text-clay text-xs bg-clay-light px-2 py-0.5 rounded">v_smart_exchange_matches</code>
                </span>
            </div>
            <p class="text-xs text-charcoallight max-w-2xl leading-relaxed">
                Hệ thống tự động quét dữ liệu để phát hiện các cặp người dùng <strong class="text-charcoal">A & B</strong> thỏa mãn: 
                A sở hữu cuốn sách B đang tìm kiếm trong Wishlist và ngược lại B sở hữu sách A mong muốn, 
                đồng thời đề xuất khoản bù tiền công bằng dựa trên chênh lệch giá <code class="bg-cream px-1 rounded text-charcoal">ABS(b1.price - b2.price)</code>.
            </p>
        </div>
        <div class="md:text-right shrink-0 bg-cream/50 p-4 rounded-xl border border-warmborder">
            <div class="font-title font-bold text-3xl text-clay">{{ count($matches) }}</div>
            <span class="text-[11px] text-charcoallight font-medium">Cặp ghép đôi tối ưu</span>
        </div>
    </div>
</div>

<!-- Bảng Cặp Ghép Đôi Thông Minh -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="p-5 border-b border-warmborder flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-xl bg-honey-light text-honey-dark flex items-center justify-center">
                <i data-lucide="sparkles" class="w-4 h-4 text-honey fill-honey"></i>
            </span>
            <h3 class="font-title font-bold text-sm text-charcoal">Kết Quả Ghép Đôi Tự Động Khả Dụng</h3>
        </div>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sage-light text-sage-dark">
            {{ count($matches) }} Cặp khả dụng
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder font-title font-bold text-charcoal">
                    <th class="py-3 px-4 w-[36%]">Bên A (Người Dùng A & Sách A)</th>
                    <th class="py-3 px-4 text-center w-[14%]">Khớp Đối Ứng</th>
                    <th class="py-3 px-4 w-[36%]">Bên B (Người Dùng B & Sách B)</th>
                    <th class="py-3 px-4 text-right w-[14%]">Đề Xuất Kèo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60">
                @forelse($matches as $m)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <!-- Bên A -->
                        <td class="py-4 px-4">
                            <div class="p-3.5 rounded-xl bg-cream/40 border border-warmborder">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-title font-semibold text-charcoal flex items-center gap-1.5">
                                        <i data-lucide="user" class="w-3.5 h-3.5 text-clay"></i>
                                        {{ $m->user_a_name }}
                                    </span>
                                    <span class="font-mono text-[10px] text-charcoallight bg-white px-2 py-0.5 rounded border border-warmborder">
                                        #{{ $m->user_a_id }}
                                    </span>
                                </div>
                                <div class="font-title font-bold text-charcoal text-xs line-clamp-1">{{ $m->book_a_title }}</div>
                                <div class="text-clay font-bold text-xs mt-1">
                                    Định giá: {{ number_format($m->book_a_price) }} đ
                                </div>
                            </div>
                        </td>

                        <!-- Giữa: Icon khớp đối ứng & Tiền bù -->
                        <td class="py-4 px-4 text-center">
                            <div class="w-9 h-9 rounded-full bg-honey-light text-honey-dark flex items-center justify-center mx-auto mb-2 shadow-2xs">
                                <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                            </div>
                            <span class="text-[10px] text-charcoallight block font-medium">Bù chênh lệch:</span>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[11px] font-bold {{ $m->price_diff > 0 ? 'bg-rose-50 text-rose-600' : 'bg-sage-light text-sage-dark' }}">
                                {{ number_format($m->price_diff) }} đ
                            </span>
                        </td>

                        <!-- Bên B -->
                        <td class="py-4 px-4">
                            <div class="p-3.5 rounded-xl bg-cream/40 border border-warmborder">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-title font-semibold text-charcoal flex items-center gap-1.5">
                                        <i data-lucide="user" class="w-3.5 h-3.5 text-sage-dark"></i>
                                        {{ $m->user_b_name }}
                                    </span>
                                    <span class="font-mono text-[10px] text-charcoallight bg-white px-2 py-0.5 rounded border border-warmborder">
                                        #{{ $m->user_b_id }}
                                    </span>
                                </div>
                                <div class="font-title font-bold text-charcoal text-xs line-clamp-1">{{ $m->book_b_title }}</div>
                                <div class="text-clay font-bold text-xs mt-1">
                                    Định giá: {{ number_format($m->book_b_price) }} đ
                                </div>
                            </div>
                        </td>

                        <!-- Hành động: Tạo kèo đổi -->
                        <td class="py-4 px-4 text-right">
                            <form action="{{ route('admin.smart_matches.create_exchange') }}" method="POST">
                                @csrf
                                <input type="hidden" name="user_a_id" value="{{ $m->user_a_id }}">
                                <input type="hidden" name="user_b_id" value="{{ $m->user_b_id }}">
                                <input type="hidden" name="book_a_id" value="{{ $m->book_a_id }}">
                                <input type="hidden" name="book_b_id" value="{{ $m->book_b_id }}">
                                <input type="hidden" name="price_diff" value="{{ $m->price_diff }}">
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.02] active:scale-[0.98]">
                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                    Tạo Kèo Đổi
                                </button>
                            </form>
                            <span class="text-[10px] text-charcoallight block text-center mt-1">Lưu vào DB</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                    <i data-lucide="sparkles" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Chưa tìm thấy cặp khớp đối ứng nào</p>
                                <p class="text-xs text-charcoallight mt-1 max-w-sm">Hệ thống sẽ tự động ghép đôi ngay khi người dùng đăng thêm sách trao đổi và danh sách mong muốn Wishlist.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Bảng Wishlist mẫu đối chiếu -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="p-5 border-b border-warmborder flex items-center gap-2">
        <i data-lucide="heart" class="w-4 h-4 text-rose-500 fill-rose-500"></i>
        <h3 class="font-title font-bold text-sm text-charcoal">Danh Sách Wishlist Người Dùng (Cơ Sở Dữ Liệu Thuật Toán)</h3>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder font-title font-bold text-charcoal">
                    <th class="py-3 px-4 w-14">#ID</th>
                    <th class="py-3 px-4">Thành Viên</th>
                    <th class="py-3 px-4">Tựa Sách Mong Muốn</th>
                    <th class="py-3 px-4">Mã ISBN Cần Tìm</th>
                    <th class="py-3 px-4">Thể Loại Ưu Tiên</th>
                    <th class="py-3 px-4">Độ Mới Tối Thiểu</th>
                    <th class="py-3 px-4">Thời Gian Thêm</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60">
                @forelse($wishlists as $w)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-3 px-4 font-mono text-charcoallight">#{{ $w->id }}</td>
                        <td class="py-3 px-4">
                            <span class="font-medium text-charcoal block">{{ $w->user_name }}</span>
                            <span class="text-[10px] text-charcoallight font-mono">User #{{ $w->user_id }}</span>
                        </td>
                        <td class="py-3 px-4 font-semibold text-charcoal">
                            {{ $w->desired_title ?? 'Bất kỳ tựa sách nào theo tiêu chí' }}
                        </td>
                        <td class="py-3 px-4">
                            <code class="font-mono text-[11px] text-charcoallight bg-cream px-1.5 py-0.5 rounded">{{ $w->desired_isbn ?? 'Không bắt buộc' }}</code>
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-cream text-charcoal border border-warmborder">
                                {{ $w->category_name ?? 'Mọi danh mục' }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-lavender-light text-lavender-dark">
                                &ge; {{ $w->min_condition_percent }}%
                            </span>
                        </td>
                        <td class="py-3 px-4 text-charcoallight text-[11px] font-mono">
                            {{ $w->created_at }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-charcoallight text-xs">Chưa có người dùng nào thêm Wishlist.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
