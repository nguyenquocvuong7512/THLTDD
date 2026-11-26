@extends('layouts.admin')

@section('title', 'Cập Nhật Voucher - ' . $voucher->code)
@section('page-title', 'Cập Nhật Voucher ' . $voucher->code)
@section('page-subtitle', 'Chỉnh sửa thông số ưu đãi, hạn mức và thời gian có hiệu lực')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6 sm:p-8">
        <!-- Header form -->
        <div class="flex items-center justify-between pb-5 mb-6 border-b border-warmborder">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                    <i data-lucide="edit-3" class="w-5 h-5"></i>
                </span>
                <div>
                    <h2 class="font-title font-bold text-lg text-charcoal font-mono">{{ $voucher->code }}</h2>
                    <p class="text-xs text-charcoallight">Đã sử dụng: {{ $voucher->used_count }} / {{ $voucher->max_uses }} lượt</p>
                </div>
            </div>
            <a href="{{ route('admin.vouchers.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-warmborder text-xs text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Quay lại
            </a>
        </div>

        <form action="{{ route('admin.vouchers.update', $voucher->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Mã Voucher (Code) <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $voucher->code) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('code') border-rose-400 bg-rose-50/30 @else border-warmborder bg-cream/30 @enderror font-mono uppercase text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                    @error('code') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Loại giảm giá <span class="text-rose-500">*</span></label>
                    <select name="discount_type" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                        <option value="FIXED" {{ old('discount_type', $voucher->discount_type) === 'FIXED' ? 'selected' : '' }}>Số tiền cố định (VNĐ)</option>
                        <option value="PERCENT" {{ old('discount_type', $voucher->discount_type) === 'PERCENT' ? 'selected' : '' }}>Phần trăm (%)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Mức giảm giá <span class="text-rose-500">*</span></label>
                    <input type="number" min="0" step="1" name="discount_value" value="{{ old('discount_value', (int)$voucher->discount_value) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('discount_value') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none font-semibold" required>
                    @error('discount_value') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Đơn hàng tối thiểu (VNĐ) <span class="text-rose-500">*</span></label>
                    <input type="number" min="0" step="1" name="min_order_amount" value="{{ old('min_order_amount', (int)$voucher->min_order_amount) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('min_order_amount') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none font-semibold" required>
                    @error('min_order_amount') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Lượt dùng tối đa <span class="text-rose-500">*</span></label>
                    <input type="number" name="max_uses" value="{{ old('max_uses', $voucher->max_uses) }}" min="1" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                    @error('max_uses') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Bắt đầu áp dụng <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="start_at" value="{{ old('start_at', $voucher->start_at->format('Y-m-d\TH:i')) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                    @error('start_at') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Hết hạn vào <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="end_at" value="{{ old('end_at', $voucher->end_at->format('Y-m-d\TH:i')) }}" 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                    @error('end_at') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-2">
                <label class="block text-xs font-medium text-charcoal mb-1.5">Trạng thái kích hoạt <span class="text-rose-500">*</span></label>
                <select name="is_active" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none">
                    <option value="1" {{ old('is_active', $voucher->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>Kích hoạt cho phép sử dụng</option>
                    <option value="0" {{ old('is_active', $voucher->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>Tạm khóa (Vô hiệu hóa)</option>
                </select>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-5 border-t border-warmborder">
                <a href="{{ route('admin.vouchers.index') }}" class="px-5 py-2.5 rounded-xl border border-warmborder text-xs font-medium text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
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
