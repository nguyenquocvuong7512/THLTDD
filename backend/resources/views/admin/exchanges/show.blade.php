@extends('layouts.admin')

@section('title', 'Chi Tiết Kèo Đổi - ' . $exchange->exchange_code)
@section('page-title', 'Kèo Trao Đổi #' . $exchange->exchange_code)
@section('page-subtitle', 'So sánh trực quan hai cuốn sách đối ứng, giá trị định giá và xác nhận nhận sách')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Cột trái: So sánh đối ứng 2 cuốn sách (8 cols) -->
    <div class="lg:col-span-8 space-y-6">
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6">
            <div class="flex items-center justify-between pb-4 mb-6 border-b border-warmborder">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                        <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                    </span>
                    <h3 class="font-title font-bold text-sm text-charcoal">So Sánh Đối Ứng 2 Cuốn Sách</h3>
                </div>
                @if($exchange->match_score)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-honey-light text-honey-dark border border-warmborder/80">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-honey fill-honey"></i> Smart Match: {{ $exchange->match_score }}%
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                <!-- Bên trái: Sách mang đổi (5 cols) -->
                <div class="md:col-span-5 bg-cream/40 rounded-2xl border border-warmborder p-4">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-lavender-light text-lavender-dark mb-3">
                        SÁCH MANG ĐỔI
                    </span>
                    <div class="flex gap-3 mb-3">
                        <img src="{{ $exchange->offeredBook->cover_url ?? 'https://via.placeholder.com/64x88?text=Book' }}" 
                            alt="" class="w-16 h-22 object-cover rounded-xl border border-warmborder shadow-2xs shrink-0">
                        <div>
                            <span class="font-title font-semibold text-charcoal text-xs block line-clamp-2">
                                {{ $exchange->offeredBook->title ?? 'Sách đã xóa' }}
                            </span>
                            <span class="text-[11px] text-charcoallight block mt-0.5">Tác giả: {{ $exchange->offeredBook->author ?? 'N/A' }}</span>
                            <span class="text-[10px] text-charcoallight block mt-0.5">{{ $exchange->offeredBook->book_condition ?? 'N/A' }} ({{ $exchange->offeredBook->condition_percent ?? 0 }}%)</span>
                            <div class="font-title font-bold text-clay text-xs mt-1.5">{{ number_format($exchange->offeredBook->price ?? 0) }} đ</div>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-warmborder/60 text-[11px]">
                        <span class="text-charcoallight block">Người gửi đề xuất:</span>
                        <span class="font-semibold text-charcoal block">{{ $exchange->requester->full_name ?? 'N/A' }}</span>
                        <span class="text-charcoallight text-[10px]">{{ $exchange->requester->email ?? '' }} &bull; {{ $exchange->requester->phone ?? '' }}</span>
                    </div>
                </div>

                <!-- Giữa: Biểu tượng & Chênh lệch giá (2 cols) -->
                <div class="md:col-span-2 flex flex-col items-center justify-center py-2 text-center">
                    <div class="w-11 h-11 rounded-full bg-clay-light text-clay flex items-center justify-center shadow-xs">
                        <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                    </div>
                    <div class="mt-2.5">
                        @if($exchange->cash_difference > 0)
                            <span class="text-[10px] text-charcoallight block font-medium">Bù chênh lệch:</span>
                            <span class="font-title font-bold text-rose-500 text-xs">+{{ number_format($exchange->cash_difference) }}đ</span>
                        @else
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                                Ngang giá
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Bên phải: Sách muốn nhận (5 cols) -->
                <div class="md:col-span-5 bg-cream/40 rounded-2xl border border-warmborder p-4">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sage-light text-sage-dark mb-3">
                        SÁCH MUỐN NHẬN
                    </span>
                    <div class="flex gap-3 mb-3">
                        <img src="{{ $exchange->requestedBook->cover_url ?? 'https://via.placeholder.com/64x88?text=Book' }}" 
                            alt="" class="w-16 h-22 object-cover rounded-xl border border-warmborder shadow-2xs shrink-0">
                        <div>
                            <span class="font-title font-semibold text-charcoal text-xs block line-clamp-2">
                                {{ $exchange->requestedBook->title ?? 'Sách đã xóa' }}
                            </span>
                            <span class="text-[11px] text-charcoallight block mt-0.5">Tác giả: {{ $exchange->requestedBook->author ?? 'N/A' }}</span>
                            <span class="text-[10px] text-charcoallight block mt-0.5">{{ $exchange->requestedBook->book_condition ?? 'N/A' }} ({{ $exchange->requestedBook->condition_percent ?? 0 }}%)</span>
                            <div class="font-title font-bold text-clay text-xs mt-1.5">{{ number_format($exchange->requestedBook->price ?? 0) }} đ</div>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-warmborder/60 text-[11px]">
                        <span class="text-charcoallight block">Chủ sở hữu sách:</span>
                        <span class="font-semibold text-charcoal block">{{ $exchange->receiver->full_name ?? 'N/A' }}</span>
                        <span class="text-charcoallight text-[10px]">{{ $exchange->receiver->email ?? '' }} &bull; {{ $exchange->receiver->phone ?? '' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Trạng thái xác nhận 2 bên -->
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder">
                <i data-lucide="shield-check" class="w-4 h-4 text-sage-dark"></i>
                <h4 class="font-title font-bold text-xs text-charcoal">Trạng Thái Xác Nhận Nhận Sách 2 Chiều</h4>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl bg-cream/40 border border-warmborder flex items-center justify-between">
                    <div>
                        <span class="font-semibold text-charcoal text-xs block">{{ $exchange->requester->full_name ?? 'Người đề xuất' }}</span>
                        <span class="text-charcoallight text-[11px]">Xác nhận đã nhận sách đổi</span>
                    </div>
                    @if($exchange->requester_confirmed)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                            <i data-lucide="check-circle" class="w-3 h-3"></i> Đã nhận
                        </span>
                    @else
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-cream text-charcoallight border border-warmborder">
                            Chưa nhận
                        </span>
                    @endif
                </div>

                <div class="p-4 rounded-xl bg-cream/40 border border-warmborder flex items-center justify-between">
                    <div>
                        <span class="font-semibold text-charcoal text-xs block">{{ $exchange->receiver->full_name ?? 'Người nhận đề xuất' }}</span>
                        <span class="text-charcoallight text-[11px]">Xác nhận đã nhận sách đổi</span>
                    </div>
                    @if($exchange->receiver_confirmed)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                            <i data-lucide="check-circle" class="w-3 h-3"></i> Đã nhận
                        </span>
                    @else
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-cream text-charcoallight border border-warmborder">
                            Chưa nhận
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Cột phải: Form điều phối trạng thái (4 cols, sticky) -->
    <div class="lg:col-span-4 sticky top-24">
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder">
                <span class="w-8 h-8 rounded-xl bg-honey-light text-honey-dark flex items-center justify-center">
                    <i data-lucide="sliders" class="w-4 h-4"></i>
                </span>
                <h3 class="font-title font-bold text-sm text-charcoal">Điều Phối Kèo Trao Đổi</h3>
            </div>

            <form action="{{ route('admin.exchanges.update_status', $exchange->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Trạng thái trao đổi</label>
                    <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                        <option value="PENDING" {{ $exchange->status === 'PENDING' ? 'selected' : '' }}>Chờ phản hồi (PENDING)</option>
                        <option value="ACCEPTED" {{ $exchange->status === 'ACCEPTED' ? 'selected' : '' }}>Chấp nhận đổi (ACCEPTED)</option>
                        <option value="IN_PROGRESS" {{ $exchange->status === 'IN_PROGRESS' ? 'selected' : '' }}>Đang vận chuyển đổi (IN_PROGRESS)</option>
                        <option value="COMPLETED" {{ $exchange->status === 'COMPLETED' ? 'selected' : '' }}>Hoàn tất thành công (COMPLETED)</option>
                        <option value="REJECTED" {{ $exchange->status === 'REJECTED' ? 'selected' : '' }}>Từ chối yêu cầu (REJECTED)</option>
                        <option value="CANCELLED" {{ $exchange->status === 'CANCELLED' ? 'selected' : '' }}>Hủy bỏ giao dịch (CANCELLED)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Ghi chú điều phối</label>
                    <textarea name="note" rows="3" placeholder="Ghi chú về trao đổi này..." 
                        class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none leading-relaxed">{{ old('note', $exchange->note) }}</textarea>
                </div>

                <div class="pt-2 space-y-2">
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.01] active:scale-[0.99]">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        Lưu Cập Nhật Kèo Đổi
                    </button>
                    <a href="{{ route('admin.exchanges.index') }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-warmborder text-xs text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        Trở về danh sách
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
