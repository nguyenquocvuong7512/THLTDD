@extends('layouts.admin')

@section('title', 'Quản lý Đánh Giá Sách')
@section('page-title', 'Đánh Giá & Bình Luận Sách')
@section('page-subtitle', 'Kiểm duyệt đánh giá và hình ảnh trước khi hiển thị trên trang chi tiết sách')

@section('content')
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <form action="{{ route('admin.reviews.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
        <div class="w-64">
            <label class="block text-xs font-medium text-charcoallight mb-1.5">Trạng thái duyệt</label>
            <select name="status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal">
                <option value="">Tất cả trạng thái</option>
                <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>Chờ duyệt (PENDING)</option>
                <option value="APPROVED" {{ request('status') === 'APPROVED' ? 'selected' : '' }}>Đã duyệt (APPROVED)</option>
                <option value="REJECTED" {{ request('status') === 'REJECTED' ? 'selected' : '' }}>Từ chối (REJECTED)</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover">
            Lọc
        </button>
    </form>
</div>

<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal">
                    <th class="py-3 px-4">#ID</th>
                    <th class="py-3 px-4">Sách</th>
                    <th class="py-3 px-4">Người dùng</th>
                    <th class="py-3 px-4">Đánh giá</th>
                    <th class="py-3 px-4">Bình luận & Ảnh</th>
                    <th class="py-3 px-4">Trạng thái</th>
                    <th class="py-3 px-4 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($reviews as $review)
                    <tr class="hover:bg-cream/40">
                        <td class="py-3 px-4 font-mono text-charcoallight">#{{ $review->id }}</td>
                        <td class="py-3 px-4 font-semibold text-charcoal">{{ $review->book->title ?? 'N/A' }}</td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-charcoal">{{ $review->user->full_name ?? 'N/A' }}</div>
                            <div class="text-[11px] text-charcoallight">{{ $review->user->email ?? '' }}</div>
                        </td>
                        <td class="py-3 px-4 font-bold text-honey-dark">{{ $review->rating }} / 5 ★</td>
                        <td class="py-3 px-4 max-w-xs">
                            <p class="text-charcoal">{{ $review->comment ?: 'Không có bình luận' }}</p>
                            @if($review->image_url)
                                <a href="{{ asset($review->image_url) }}" target="_blank" class="inline-block mt-1.5">
                                    <img src="{{ asset($review->image_url) }}" alt="Review image" class="w-14 h-14 object-cover rounded-lg border border-warmborder">
                                </a>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($review->approval_status === 'APPROVED')
                                <span class="px-2 py-1 rounded-full bg-green-100 text-green-700 font-semibold">Đã duyệt</span>
                            @elseif($review->approval_status === 'REJECTED')
                                <span class="px-2 py-1 rounded-full bg-red-100 text-red-700 font-semibold">Từ chối</span>
                            @else
                                <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-700 font-semibold">Chờ duyệt</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="inline-flex gap-1.5">
                                @if($review->approval_status !== 'APPROVED')
                                    <form action="{{ route('admin.reviews.update_status', $review) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="APPROVED">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-green-600 text-white hover:bg-green-700">Duyệt</button>
                                    </form>
                                @endif
                                @if($review->approval_status !== 'REJECTED')
                                    <form action="{{ route('admin.reviews.update_status', $review) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="REJECTED">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 text-white hover:bg-red-700">Từ chối</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-charcoallight">Chưa có đánh giá nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $reviews->links() }}
</div>
@endsection
