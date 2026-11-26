@extends('layouts.admin')

@section('title', 'Quản lý Kho Sách')
@section('page-title', 'Quản Lý Kho Sách & Kiểm Duyệt')
@section('page-subtitle', 'Kiểm duyệt, phân loại và quản trị danh mục sách toàn hệ thống BookSwap')

@section('content')
<!-- Thanh Tiêu Đề & Nút Thêm Mới -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="font-title font-bold text-xl text-charcoal flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                <i data-lucide="book-open" class="w-4 h-4"></i>
            </span>
            Kho Sách & Thẩm Định
        </h2>
        <p class="text-xs text-charcoallight mt-0.5">Tổng số: <strong class="text-charcoal">{{ $books->total() }}</strong> đầu sách trong hệ thống</p>
    </div>
    <a href="{{ route('admin.books.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-clay text-white font-medium text-sm hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.02] active:scale-[0.98]">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Đăng Sách Mới</span>
    </a>
</div>

<!-- Bộ Lọc Đa Tiêu Chí (Data Filter Card) -->
<div class="bg-warmwhite rounded-2xl border border-warmborder p-5 mb-6 shadow-sm">
    <div class="flex items-center gap-2 mb-4 pb-3 border-b border-warmborder/60 text-charcoal font-semibold text-sm">
        <i data-lucide="filter" class="w-4 h-4 text-clay"></i>
        <span>Bộ Lọc & Tìm Kiếm Nhanh</span>
    </div>

    <form action="{{ route('admin.books.index') }}" method="GET" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <!-- Từ khóa -->
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-charcoallight mb-1.5">Từ khóa tìm kiếm</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-charcoallight"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Tên sách, tác giả, ISBN..." 
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                </div>
            </div>

            <!-- Danh mục -->
            <div class="md:col-span-2 col-span-6">
                <label class="block text-xs font-medium text-charcoallight mb-1.5">Thể loại</label>
                <select name="category_id" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                    <option value="">Tất cả thể loại</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Hình thức -->
            <div class="md:col-span-2 col-span-6">
                <label class="block text-xs font-medium text-charcoallight mb-1.5">Hình thức niêm yết</label>
                <select name="listing_type" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                    <option value="">Tất cả hình thức</option>
                    <option value="SELL" {{ request('listing_type') === 'SELL' ? 'selected' : '' }}>Chỉ bán (SELL)</option>
                    <option value="EXCHANGE" {{ request('listing_type') === 'EXCHANGE' ? 'selected' : '' }}>Chỉ đổi (EXCHANGE)</option>
                    <option value="BOTH" {{ request('listing_type') === 'BOTH' ? 'selected' : '' }}>Bán & Đổi (BOTH)</option>
                </select>
            </div>

            <!-- Trạng thái duyệt -->
            <div class="md:col-span-2 col-span-6">
                <label class="block text-xs font-medium text-charcoallight mb-1.5">Kiểm duyệt</label>
                <select name="approval_status" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                    <option value="">Tất cả trạng thái</option>
                    <option value="PENDING" {{ request('approval_status') === 'PENDING' ? 'selected' : '' }}>Chờ duyệt (PENDING)</option>
                    <option value="APPROVED" {{ request('approval_status') === 'APPROVED' ? 'selected' : '' }}>Đã duyệt (APPROVED)</option>
                    <option value="REJECTED" {{ request('approval_status') === 'REJECTED' ? 'selected' : '' }}>Từ chối (REJECTED)</option>
                    <option value="HIDDEN" {{ request('approval_status') === 'HIDDEN' ? 'selected' : '' }}>Đã ẩn (HIDDEN)</option>
                </select>
            </div>

            <!-- Tình trạng sách -->
            <div class="md:col-span-2 col-span-6">
                <label class="block text-xs font-medium text-charcoallight mb-1.5">Tình trạng sách</label>
                <select name="book_condition" class="w-full px-3 py-2 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                    <option value="">Tất cả tình trạng</option>
                    <option value="NEW" {{ request('book_condition') === 'NEW' ? 'selected' : '' }}>Mới 100% (NEW)</option>
                    <option value="LIKE_NEW" {{ request('book_condition') === 'LIKE_NEW' ? 'selected' : '' }}>Như mới (LIKE NEW)</option>
                    <option value="GOOD" {{ request('book_condition') === 'GOOD' ? 'selected' : '' }}>Tốt (GOOD)</option>
                    <option value="FAIR" {{ request('book_condition') === 'FAIR' ? 'selected' : '' }}>Chấp nhận được (FAIR)</option>
                </select>
            </div>
        </div>

        <!-- Dòng thứ hai: Khoảng giá & Nút submit -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-2">
            <div class="flex items-center gap-2">
                <span class="text-xs text-charcoallight font-medium">Khoảng giá (đ):</span>
                <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="Từ..." 
                    class="w-28 px-2.5 py-1.5 text-xs rounded-lg border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:outline-none">
                <span class="text-charcoallight text-xs">-</span>
                <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="Đến..." 
                    class="w-28 px-2.5 py-1.5 text-xs rounded-lg border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:outline-none">
            </div>

            <div class="flex items-center gap-2">
                @if(request()->hasAny(['q', 'category_id', 'listing_type', 'approval_status', 'book_condition', 'min_price', 'max_price']))
                    <a href="{{ route('admin.books.index') }}" class="px-3 py-1.5 rounded-lg border border-warmborder text-charcoallight hover:text-charcoal text-xs hover:bg-cream/60 transition-colors">
                        Xóa Lọc
                    </a>
                @endif
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    Áp Dụng Lọc
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Bảng Danh Sách Sách -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[#F4EDE8] border-b border-warmborder text-xs font-title font-bold text-charcoal tracking-wide">
                    <th class="py-3 px-4 w-16">Bìa</th>
                    <th class="py-3 px-4">Tên Sách & Tác Giả</th>
                    <th class="py-3 px-4">Thể Loại</th>
                    <th class="py-3 px-4">Giá Niêm Yết</th>
                    <th class="py-3 px-4">Tồn Kho</th>
                    <th class="py-3 px-4">Tình Trạng</th>
                    <th class="py-3 px-4">Hình Thức</th>
                    <th class="py-3 px-4">Kiểm Duyệt</th>
                    <th class="py-3 px-4 text-right w-44">Thao Tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-warmborder/60 text-xs">
                @forelse($books as $book)
                    <tr class="hover:bg-cream/40 transition-colors">
                        <!-- Bìa sách -->
                        <td class="py-3 px-4">
                            <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" 
                                class="w-11 h-14 object-cover rounded-lg border border-warmborder shadow-2xs"
                                onerror="this.src='https://via.placeholder.com/44x60?text=Book'">
                        </td>

                        <!-- Tên & Tác giả -->
                        <td class="py-3 px-4 max-w-xs">
                            <a href="{{ route('admin.books.edit', $book->id) }}" class="font-title font-semibold text-charcoal hover:text-clay line-clamp-1 transition-colors">
                                {{ $book->title }}
                            </a>
                            <div class="text-charcoallight text-[11px] mt-0.5 flex items-center gap-1.5 flex-wrap">
                                <span>{{ $book->author }}</span>
                                @if($book->isbn)
                                    <span class="text-warmborder">•</span>
                                    <span class="font-mono text-[10px] bg-cream px-1.5 py-0.5 rounded text-charcoal">{{ $book->isbn }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-charcoallight mt-0.5">
                                Chủ: <span class="font-medium text-charcoal">{{ $book->owner->full_name ?? 'N/A' }}</span>
                                @if($book->shop)
                                    <span class="text-warmborder">•</span>
                                    <span class="text-clay font-medium">{{ $book->shop->shop_name }}</span>
                                @endif
                            </div>
                        </td>

                        <!-- Thể loại -->
                        <td class="py-3 px-4">
                            <span class="inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-[11px] font-medium bg-cream text-charcoal border border-warmborder/80">
                                {{ $book->category->name ?? 'N/A' }}
                            </span>
                        </td>

                        <!-- Giá -->
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="font-title font-bold text-clay text-sm">{{ number_format($book->price) }} đ</span>
                        </td>

                        <!-- Tồn kho -->
                        <td class="py-3 px-4">
                            <div class="whitespace-nowrap">
                                <span class="font-bold {{ $book->available_stock > 0 ? 'text-sage-dark' : 'text-rose-500' }}">
                                    {{ $book->available_stock }}
                                </span>
                                <span class="text-charcoallight text-[11px]">/ {{ $book->stock_quantity }} cuốn</span>
                            </div>
                            @if($book->reserved_quantity > 0)
                                <div class="inline-flex whitespace-nowrap items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-honey-light text-honey-dark">
                                    <i data-lucide="lock" class="w-2.5 h-2.5"></i> Giữ: {{ $book->reserved_quantity }}
                                </div>
                            @endif
                        </td>

                        <!-- Tình trạng -->
                        <td class="py-3 px-4">
                            <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-md text-[11px] bg-cream text-charcoal border border-warmborder/70">
                                {{ $book->book_condition }} ({{ $book->condition_percent }}%)
                            </span>
                        </td>

                        <!-- Hình thức -->
                        <td class="py-3 px-4">
                            @if($book->listing_type === 'SELL')
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold bg-lavender-light text-lavender-dark">BÁN</span>
                            @elseif($book->listing_type === 'EXCHANGE')
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold bg-clay-light text-clay">TRAO ĐỔI</span>
                            @else
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">BÁN & ĐỔI</span>
                            @endif
                        </td>

                        <!-- Trạng thái -->
                        <td class="py-3 px-4">
                            @if($book->approval_status === 'APPROVED')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
                                    <i data-lucide="check" class="w-3 h-3"></i> Đã duyệt
                                </span>
                            @elseif($book->approval_status === 'PENDING')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-honey-light text-honey-dark">
                                    <i data-lucide="clock" class="w-3 h-3"></i> Chờ duyệt
                                </span>
                            @elseif($book->approval_status === 'REJECTED')
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-600">
                                    <i data-lucide="x" class="w-3 h-3"></i> Từ chối
                                </span>
                            @else
                                <span class="inline-flex whitespace-nowrap items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-cream text-charcoallight">
                                    Đã ẩn
                                </span>
                            @endif
                        </td>

                        <!-- Thao tác -->
                        <td class="py-3 px-4 text-right">
                            <div class="inline-flex items-center gap-1">
                                @if($book->approval_status === 'PENDING')
                                    <form action="{{ route('admin.books.quick_status', $book->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="APPROVED">
                                        <button type="submit" class="p-1.5 rounded-lg text-sage-dark bg-sage-light hover:bg-sage/30 transition-colors" title="Duyệt nhanh">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.books.quick_status', $book->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="approval_status" value="REJECTED">
                                        <button type="submit" class="p-1.5 rounded-lg text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors" title="Từ chối nhanh">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.books.edit', $book->id) }}" class="p-1.5 rounded-lg text-charcoallight hover:text-clay hover:bg-cream transition-colors" title="Sửa chi tiết">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <button type="button" onclick="openModal('deleteBookModal{{ $book->id }}')" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors" title="Xóa sách">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>

                            <!-- Modal Xác Nhận Xóa Sách -->
                            <div id="deleteBookModal{{ $book->id }}" class="fixed inset-0 z-50 bg-charcoal/40 backdrop-blur-xs hidden items-center justify-center p-4">
                                <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-xl max-w-sm w-full p-6 text-left transform transition-all animate-scale-up">
                                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mb-4">
                                        <i data-lucide="trash-2" class="w-6 h-6"></i>
                                    </div>
                                    <h3 class="font-title font-bold text-base text-charcoal mb-2">Xác nhận xóa cuốn sách?</h3>
                                    <p class="text-xs text-charcoallight mb-4 leading-relaxed">
                                        Bạn có chắc muốn xóa <strong class="text-charcoal">"{{ $book->title }}"</strong> (Mã #{{ $book->id }})? Các ảnh bìa liên kết trên hệ thống cũng sẽ được dọn dẹp.
                                    </p>
                                    <form action="{{ route('admin.books.destroy', $book->id) }}" method="POST" class="flex items-center justify-end gap-2.5">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" onclick="closeModal('deleteBookModal{{ $book->id }}')" class="px-4 py-2 rounded-xl border border-warmborder text-charcoallight hover:text-charcoal text-xs font-medium hover:bg-cream transition-colors">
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
                        <td colspan="9" class="py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                    <i data-lucide="book-x" class="w-8 h-8 stroke-1"></i>
                                </div>
                                <p class="font-title font-semibold text-charcoal text-sm">Không tìm thấy cuốn sách nào</p>
                                <p class="text-xs text-charcoallight mt-1 max-w-sm">Hãy thử nới lỏng bộ lọc tìm kiếm hoặc thêm cuốn sách mới vào kho lưu trữ của tiệm.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    @if($books->hasPages())
        <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">
                Hiển thị <strong class="text-charcoal">{{ $books->firstItem() }}</strong> - <strong class="text-charcoal">{{ $books->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $books->total() }}</strong> cuốn sách
            </span>
            <div>
                {{ $books->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
