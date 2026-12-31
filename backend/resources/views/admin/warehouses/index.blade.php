@extends('layouts.admin')

@section('title', 'Quản lý Kho Hàng')
@section('page-title', 'Kho Hàng (Warehouses)')
@section('page-subtitle', 'Theo dõi tồn kho sách đang bán, đang trao đổi và lịch sử trừ kho')

@section('content')
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <form action="{{ route('admin.warehouses.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-5">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Tìm theo tên sách</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Nhập tên sách..." class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal">
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Hình thức</label>
            <select name="listing_type" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal">
                <option value="">Tất cả</option>
                <option value="SELL" {{ request('listing_type') === 'SELL' ? 'selected' : '' }}>Bán (SELL)</option>
                <option value="EXCHANGE" {{ request('listing_type') === 'EXCHANGE' ? 'selected' : '' }}>Trao đổi (EXCHANGE)</option>
                <option value="BOTH" {{ request('listing_type') === 'BOTH' ? 'selected' : '' }}>Cả hai (BOTH)</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Trạng thái</label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal">
                <option value="">Tất cả</option>
                <option value="ACTIVE" {{ request('status') === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                <option value="OUT_OF_STOCK" {{ request('status') === 'OUT_OF_STOCK' ? 'selected' : '' }}>OUT_OF_STOCK</option>
                <option value="ARCHIVED" {{ request('status') === 'ARCHIVED' ? 'selected' : '' }}>ARCHIVED</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <button type="submit" class="w-full px-4 py-2 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover">Lọc</button>
        </div>
    </form>
</div>

<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal">
                    <th class="py-3 px-4">#ID</th>
                    <th class="py-3 px-4">Sách</th>
                    <th class="py-3 px-4">Chủ sở hữu / Gian hàng</th>
                    <th class="py-3 px-4">Hình thức</th>
                    <th class="py-3 px-4">Khả dụng</th>
                    <th class="py-3 px-4">Đang giữ</th>
                    <th class="py-3 px-4">Đã bán / Đổi</th>
                    <th class="py-3 px-4 text-right">Cập nhật nhanh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($warehouses as $item)
                    <tr class="hover:bg-cream/40">
                        <td class="py-3 px-4 font-mono text-charcoallight">#{{ $item->id }}</td>
                        <td class="py-3 px-4 font-semibold text-charcoal">{{ $item->book->title ?? 'N/A' }}</td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-charcoal">{{ $item->owner->full_name ?? 'N/A' }}</div>
                            <div class="text-[11px] text-charcoallight">{{ $item->shop->shop_name ?? 'Cá nhân' }}</div>
                        </td>
                        <td class="py-3 px-4 font-semibold">{{ $item->listing_type }}</td>
                        <td class="py-3 px-4 font-bold text-green-700">{{ $item->available_quantity }}</td>
                        <td class="py-3 px-4 text-amber-700">{{ $item->reserved_quantity }}</td>
                        <td class="py-3 px-4">{{ $item->sold_quantity }} bán / {{ $item->exchanged_quantity }} đổi</td>
                        <td class="py-3 px-4 text-right">
                            <form action="{{ route('admin.warehouses.update', $item) }}" method="POST" class="inline-flex items-center gap-1.5">
                                @csrf
                                <input type="number" name="available_quantity" value="{{ $item->available_quantity }}" min="0" class="w-16 px-2 py-1 rounded-lg border border-warmborder text-xs">
                                <select name="status" class="px-2 py-1 rounded-lg border border-warmborder text-xs">
                                    <option value="ACTIVE" {{ $item->status === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                                    <option value="OUT_OF_STOCK" {{ $item->status === 'OUT_OF_STOCK' ? 'selected' : '' }}>OUT_OF_STOCK</option>
                                    <option value="ARCHIVED" {{ $item->status === 'ARCHIVED' ? 'selected' : '' }}>ARCHIVED</option>
                                </select>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-clay text-white hover:bg-clay-hover">Lưu</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-charcoallight">Chưa có dữ liệu kho hàng.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $warehouses->links() }}
</div>
@endsection
