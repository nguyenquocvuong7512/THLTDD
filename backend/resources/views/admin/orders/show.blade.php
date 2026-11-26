@extends('layouts.admin')

@section('title', 'Chi Tiết Đơn Hàng - ' . $order->order_code)
@section('page-title', 'Đơn Hàng #' . $order->order_code)
@section('page-subtitle', 'Xem chi tiết các mặt hàng, địa chỉ giao nhận và cập nhật tiến độ xử lý')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Cột trái: Sản phẩm & Thông tin 2 bên (8 cols) -->
    <div class="lg:col-span-8 space-y-6">
        <!-- Danh sách sách trong đơn -->
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden">
            <div class="p-5 border-b border-warmborder flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                        <i data-lucide="package" class="w-4 h-4"></i>
                    </span>
                    <h3 class="font-title font-bold text-sm text-charcoal">Sản Phẩm Đặt Mua</h3>
                </div>
                <span class="text-xs text-charcoallight font-mono">
                    Ngày đặt: {{ $order->created_at->format('d/m/Y H:i:s') }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F4EDE8] border-b border-warmborder font-title font-bold text-charcoal">
                            <th class="py-3 px-4 w-16">Bìa</th>
                            <th class="py-3 px-4">Tên Cuốn Sách</th>
                            <th class="py-3 px-4 text-center">SL</th>
                            <th class="py-3 px-4 text-right">Đơn Giá</th>
                            <th class="py-3 px-4 text-right">Thành Tiền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-warmborder/60">
                        @forelse($order->items as $item)
                            <tr class="hover:bg-cream/40 transition-colors">
                                <td class="py-3 px-4">
                                    <img src="{{ $item->book->cover_url ?? 'https://via.placeholder.com/44x60?text=Book' }}" 
                                        alt="" class="w-10 h-13 object-cover rounded-lg border border-warmborder shadow-2xs">
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-title font-semibold text-charcoal block">{{ $item->book->title ?? 'Sách đã xóa' }}</span>
                                    <span class="text-[11px] text-charcoallight">Tác giả: {{ $item->book->author ?? 'N/A' }}</span>
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-charcoal">{{ $item->quantity }}</td>
                                <td class="py-3 px-4 text-right text-charcoallight">{{ number_format($item->unit_price) }} đ</td>
                                <td class="py-3 px-4 text-right font-title font-bold text-clay">{{ number_format($item->line_total) }} đ</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-charcoallight">Đơn hàng không có mục nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t border-warmborder bg-cream/30 text-xs">
                        <tr>
                            <td colspan="4" class="py-2.5 px-4 text-right text-charcoallight">Tạm tính:</td>
                            <td class="py-2.5 px-4 text-right font-semibold text-charcoal">{{ number_format($order->subtotal_amount) }} đ</td>
                        </tr>
                        @if($order->discount_amount > 0)
                            <tr>
                                <td colspan="4" class="py-2.5 px-4 text-right text-sage-dark font-medium">
                                    Mã ưu đãi ({{ $order->voucher->code ?? 'VOUCHER' }}):
                                </td>
                                <td class="py-2.5 px-4 text-right text-sage-dark font-bold">-{{ number_format($order->discount_amount) }} đ</td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="4" class="py-2.5 px-4 text-right text-charcoallight">Phí vận chuyển:</td>
                            <td class="py-2.5 px-4 text-right font-semibold text-charcoal">{{ number_format($order->shipping_fee) }} đ</td>
                        </tr>
                        <tr class="border-t border-warmborder bg-cream/70 font-title font-bold">
                            <td colspan="4" class="py-3 px-4 text-right text-charcoal text-sm">Tổng cộng thanh toán:</td>
                            <td class="py-3 px-4 text-right text-clay text-base">{{ number_format($order->total_amount) }} đ</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Thông tin Người mua & Người bán -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Người mua -->
            <div class="bg-warmwhite rounded-2xl border border-warmborder p-5 shadow-sm">
                <div class="flex items-center gap-2 mb-3 pb-2 border-b border-warmborder/60">
                    <i data-lucide="user" class="w-4 h-4 text-clay"></i>
                    <h4 class="font-title font-bold text-xs text-charcoal">Người Mua & Nhận Hàng</h4>
                </div>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="font-semibold text-charcoal text-sm block">{{ $order->buyer->full_name ?? 'N/A' }}</span>
                        <span class="text-charcoallight text-[11px]">{{ $order->buyer->email ?? '' }} &bull; {{ $order->buyer->phone ?? '' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-cream/50 border border-warmborder/60 mt-3">
                        <span class="font-medium text-charcoal block mb-1">Địa chỉ nhận hàng:</span>
                        @if($order->shippingAddress)
                            <p class="text-charcoal leading-relaxed">{{ $order->shippingAddress->full_address }}</p>
                            <p class="text-charcoallight text-[11px] mt-1">Người nhận: <strong class="text-charcoal">{{ $order->shippingAddress->recipient_name }}</strong> ({{ $order->shippingAddress->phone }})</p>
                        @else
                            <p class="text-charcoallight italic">Gặp mặt trao nhận trực tiếp hoặc địa chỉ mặc định</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Người bán -->
            <div class="bg-warmwhite rounded-2xl border border-warmborder p-5 shadow-sm">
                <div class="flex items-center gap-2 mb-3 pb-2 border-b border-warmborder/60">
                    <i data-lucide="store" class="w-4 h-4 text-sage-dark"></i>
                    <h4 class="font-title font-bold text-xs text-charcoal">Người Bán (Seller)</h4>
                </div>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="font-semibold text-charcoal text-sm block">{{ $order->seller->full_name ?? 'N/A' }}</span>
                        <span class="text-charcoallight text-[11px]">{{ $order->seller->email ?? '' }} &bull; {{ $order->seller->phone ?? '' }}</span>
                    </div>
                    @if($order->seller->shop)
                        <div class="p-3 rounded-xl bg-cream/50 border border-warmborder/60 mt-3">
                            <span class="font-medium text-charcoal block mb-1">Gian hàng: <strong class="text-clay">{{ $order->seller->shop->shop_name }}</strong></span>
                            <p class="text-charcoallight text-[11px]">Kho lấy: {{ $order->seller->shop->pickup_address ?? 'Chưa cập nhật' }}</p>
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-cream/50 border border-warmborder/60 mt-3">
                            <span class="text-charcoallight italic">Người bán sách cá nhân (Không đăng ký Shop)</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Cột phải: Điều phối trạng thái (4 cols, sticky) -->
    <div class="lg:col-span-4 sticky top-24">
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6">
            <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder">
                <span class="w-8 h-8 rounded-xl bg-honey-light text-honey-dark flex items-center justify-center">
                    <i data-lucide="sliders" class="w-4 h-4"></i>
                </span>
                <h3 class="font-title font-bold text-sm text-charcoal">Xử Lý & Điều Phối Đơn</h3>
            </div>

            <form action="{{ route('admin.orders.update_status', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Trạng thái đơn hàng</label>
                    <select name="order_status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                        <option value="PENDING" {{ $order->order_status === 'PENDING' ? 'selected' : '' }}>Chờ xử lý (PENDING)</option>
                        <option value="CONFIRMED" {{ $order->order_status === 'CONFIRMED' ? 'selected' : '' }}>Đã xác nhận (CONFIRMED)</option>
                        <option value="SHIPPING" {{ $order->order_status === 'SHIPPING' ? 'selected' : '' }}>Đang giao hàng (SHIPPING)</option>
                        <option value="COMPLETED" {{ $order->order_status === 'COMPLETED' ? 'selected' : '' }}>Đã giao thành công (COMPLETED)</option>
                        <option value="CANCELLED" {{ $order->order_status === 'CANCELLED' ? 'selected' : '' }}>Hủy đơn hàng (CANCELLED)</option>
                        <option value="RETURNED" {{ $order->order_status === 'RETURNED' ? 'selected' : '' }}>Hoàn trả hàng (RETURNED)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Trạng thái thanh toán</label>
                    <select name="payment_status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                        <option value="UNPAID" {{ $order->payment_status === 'UNPAID' ? 'selected' : '' }}>Chưa thanh toán (UNPAID)</option>
                        <option value="PAID" {{ $order->payment_status === 'PAID' ? 'selected' : '' }}>Đã thanh toán (PAID)</option>
                        <option value="REFUNDED" {{ $order->payment_status === 'REFUNDED' ? 'selected' : '' }}>Đã hoàn tiền (REFUNDED)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Phương thức thanh toán</label>
                    <input type="text" value="{{ $order->payment_method }}" readonly 
                        class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/60 font-mono text-charcoallight cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Ghi chú điều phối</label>
                    <textarea name="note" rows="3" placeholder="Nhập ghi chú vận hành nội bộ..." 
                        class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none leading-relaxed">{{ old('note', $order->note) }}</textarea>
                </div>

                <div class="pt-2 space-y-2">
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.01] active:scale-[0.99]">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        Lưu Cập Nhật Đơn Hàng
                    </button>
                    <a href="{{ route('admin.orders.index') }}" class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-warmborder text-xs text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        Trở về danh sách
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
