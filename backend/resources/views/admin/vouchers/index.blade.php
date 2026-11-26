@extends('layouts.admin')

@section('title', 'Quản lý Mã Giảm Giá')
@section('page-title', 'Mã Giảm Giá & Khuyến Mãi (Vouchers)')
@section('page-subtitle', 'Thiết lập mã ưu đãi kích cầu mua bán và hỗ trợ phí giao dịch trao đổi sách')

@section('content')
<!-- Header Toolbar -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-title font-bold text-xl text-charcoal flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                <i data-lucide="ticket" class="w-4 h-4"></i>
            </span>
            Kho Mã Giảm Giá (Vouchers)
        </h2>
        <p class="text-xs text-charcoallight mt-0.5">Tổng số: <strong class="text-charcoal">{{ $vouchers->total() }}</strong> mã ưu đãi</p>
    </div>
    <a href="{{ route('admin.vouchers.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-clay text-white font-medium text-sm hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.02] active:scale-[0.98]">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tạo Mã Mới</span>
    </a>
</div>

<!-- Bộ Lọc Voucher -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder/60 text-charcoal font-semibold text-sm">
        <i data-lucide="filter" class="w-4 h-4 text-clay"></i>
        <span>Tìm Kiếm & Bộ Lọc Voucher</span>
    </div>

    <form action="{{ route('admin.vouchers.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-6">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Tìm kiếm theo mã</label>
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-charcoallight"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="VD: BOOKSWAP20K, CHAOBANMOI..." 
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 font-mono text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
            </div>
        </div>

        <div class="md:col-span-4">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Hiệu lực áp dụng</label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                <option value="">Tất cả trạng thái</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Đang có hiệu lực (Active)</option>
                <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Hết hạn / Tạm ngưng (Expired/Disabled)</option>
            </select>
        </div>

        <div class="md:col-span-2 flex items-center gap-2">
            @if(request()->hasAny(['q', 'status']))
                <a href="{{ route('admin.vouchers.index') }}" class="px-3 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs hover:bg-cream/60 transition-colors" title="Xóa bộ lọc">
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

<!-- Bảng Danh Sách Voucher -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal tracking-wide">
                    <th class="py-3 px-4">Mã Voucher</th>
                    <th class="py-3 px-4">Loại Giảm Giá</th>
                    <th class="py-3 px-4">Mức Giảm</th>
                    <th class="py-3 px-4">Đơn Tối Thiểu</th>
                    <th class="py-3 px-4">Lượt Sử Dụng</th>
                    <th class="py-3 px-4">Thời Hạn</th>
                    <th class="py-3 px-4">Trạng Thái</th>
                    <th class="py-3 px-4 text-right w-24">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($vouchers as $v)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <td class="py-3.5 px-4">
                            <span class="font-mono font-bold text-clay text-sm bg-clay-light px-2.5 py-1 rounded-lg border border-clay/30">
                                {{ $v->code }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $v->discount_type === 'PERCENT' ? 'bg-lavender-light text-lavender-dark' : 'bg-sage-light text-sage-dark' }}">
                                {{ $v->discount_type === 'PERCENT' ? 'PHẦN TRĂM (%)' : 'CỐ ĐỊNH (VNĐ)' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-title font-bold text-rose-500 text-sm">
                                {{ $v->discount_type === 'PERCENT' ? ($v->discount_value . '%') : (number_format($v->discount_value) . ' đ') }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-charcoal">
                            {{ number_format($v->min_order_amount) }} đ
                        </td>
                        <td class="py-3.5 px-4 min-w-[130px]">
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="font-semibold text-charcoal">{{ $v->used_count }}</span>
                                <span class="text-charcoallight">/ {{ $v->max_uses }}</span>
                            </div>
                            @php $pct = $v->max_uses > 0 ? min(100, ($v->used_count / $v->max_uses) * 100) : 0; @endphp
                            <div class="w-full bg-cream rounded-full h-1.5 overflow-hidden">
                                <div class="bg-clay h-1.5 rounded-full" style="width: {{ $pct }}%;"></div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-[11px]">
                            <span class="text-charcoallight block">{{ $v->start_at->format('d/m/Y') }} &rarr; {{ $v->end_at->format('d/m/Y') }}</span>
                            @if(now() > $v->end_at)
                                <span class="text-[10px] text-rose-500 font-medium">Đã hết hạn</span>
                            @else
                                <span class="text-[10px] text-sage-dark font-medium">Còn hiệu lực</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($v->is_active && now() <= $v->end_at)
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                                    <i data-lucide="check-circle" class="w-3 h-3"></i> Hoạt động
                                </span>
                            @else
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-cream text-charcoallight">
                                    Tạm ngưng
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1 justify-end">
                                <a href="{{ route('admin.vouchers.edit', $v->id) }}" class="p-1.5 rounded-lg text-charcoallight hover:text-clay hover:bg-cream transition-colors" title="Sửa voucher">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <button type="button" onclick="openModal('delVoucherModal{{ $v->id }}')" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors" title="Xóa voucher">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>

                            <!-- Modal Xóa Voucher -->
                            <div id="delVoucherModal{{ $v->id }}" class="fixed inset-0 z-50 bg-charcoal/40 backdrop-blur-xs hidden items-center justify-center p-4">
                                <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-xl max-w-sm w-full p-6 text-left transform transition-all animate-scale-up">
                                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mb-4">
                                        <i data-lucide="ticket-x" class="w-6 h-6"></i>
                                    </div>
                                    <h3 class="font-title font-bold text-base text-charcoal mb-2">Xóa mã giảm giá?</h3>
                                    <p class="text-xs text-charcoallight mb-4 leading-relaxed">
                                        Bạn có chắc muốn xóa mã voucher <strong class="font-mono text-clay">{{ $v->code }}</strong>? Thao tác này không thể hoàn tác.
                                    </p>
                                    <form action="{{ route('admin.vouchers.destroy', $v->id) }}" method="POST" class="flex items-center justify-end gap-2.5">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="closeModal('delVoucherModal{{ $v->id }}')" class="px-4 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs font-medium hover:bg-cream transition-colors">
                                            Hủy Bỏ
                                        </button>
                                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-600 text-white text-xs font-medium shadow-sm transition-colors">
                                            Xóa Vĩnh Viễn
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                    <i data-lucide="ticket" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Không tìm thấy mã giảm giá nào</p>
                                <p class="text-xs text-charcoallight mt-1">Hãy tạo mã giảm giá mới để kích thích người dùng mua sắm và trao đổi sách.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($vouchers->hasPages())
        <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">
                Hiển thị <strong class="text-charcoal">{{ $vouchers->firstItem() }}</strong> - <strong class="text-charcoal">{{ $vouchers->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $vouchers->total() }}</strong> mã
            </span>
            <div>
                {{ $vouchers->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
