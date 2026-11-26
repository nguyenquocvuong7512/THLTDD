@extends('layouts.admin')

@section('title', 'Đăng Sách Mới')
@section('page-title', 'Đăng Sách Mới Vào Kho')
@section('page-subtitle', 'Nhập thông tin xuất bản, tình trạng và định giá sách để lưu vào hệ thống')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm p-6 sm:p-8">
        <!-- Header form -->
        <div class="flex items-center justify-between pb-5 mb-6 border-b border-warmborder">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                    <i data-lucide="book-plus" class="w-5 h-5"></i>
                </span>
                <div>
                    <h2 class="font-title font-bold text-lg text-charcoal">Đăng Ký Cuốn Sách Mới</h2>
                    <p class="text-xs text-charcoallight">Vui lòng điền đầy đủ các thông tin bắt buộc có dấu (*)</p>
                </div>
            </div>
            <a href="{{ route('admin.books.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-warmborder text-xs text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Quay lại
            </a>
        </div>

        <form action="{{ route('admin.books.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf

            <!-- 1. THÔNG TIN XUẤT BẢN -->
            <div>
                <div class="flex items-center gap-2 mb-4 pb-2 border-b border-warmborder/60">
                    <span class="w-6 h-6 rounded-full bg-clay-light text-clay font-bold text-xs flex items-center justify-center">1</span>
                    <h3 class="font-title font-bold text-sm text-charcoal">Thông Tin Xuất Bản & Tác Giả</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-8">
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Tên cuốn sách <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="{{ old('title') }}" placeholder="VD: Khi Bạn Đang Mơ Thì Người Khác Đang Nỗ Lực" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('title') border-rose-400 bg-rose-50/30 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                        @error('title') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-4">
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Tác giả <span class="text-rose-500">*</span></label>
                        <input type="text" name="author" value="{{ old('author') }}" placeholder="VD: Vĩ Nhân" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('author') border-rose-400 bg-rose-50/30 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                        @error('author') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-4">
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Mã ISBN</label>
                        <input type="text" name="isbn" value="{{ old('isbn') }}" placeholder="VD: 9786043231234" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('isbn') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                        @error('isbn') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-5">
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Nhà xuất bản</label>
                        <input type="text" name="publisher" value="{{ old('publisher') }}" placeholder="VD: NXB Trẻ, NXB Kim Đồng..." 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('publisher') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                        @error('publisher') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Năm xuất bản</label>
                        <input type="number" name="publish_year" value="{{ old('publish_year', date('Y')) }}" min="1900" max="{{ date('Y')+1 }}" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                        @error('publish_year') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- 2. PHÂN LOẠI & SỞ HỮU -->
            <div>
                <div class="flex items-center gap-2 mb-4 pb-2 border-b border-warmborder/60">
                    <span class="w-6 h-6 rounded-full bg-clay-light text-clay font-bold text-xs flex items-center justify-center">2</span>
                    <h3 class="font-title font-bold text-sm text-charcoal">Phân Loại Thể Loại & Quyền Sở Hữu</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Thể loại sách <span class="text-rose-500">*</span></label>
                        <select name="category_id" class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('category_id') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                            <option value="">-- Chọn thể loại --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Người đăng (Chủ sở hữu) <span class="text-rose-500">*</span></label>
                        <select name="owner_id" class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('owner_id') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all" required>
                            <option value="">-- Chọn thành viên --</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ old('owner_id') == $u->id ? 'selected' : '' }}>
                                    {{ $u->full_name }} ({{ $u->role }} - {{ $u->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('owner_id') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Gian hàng liên kết (Nếu có)</label>
                        <select name="shop_id" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none transition-all">
                            <option value="">-- Cá nhân (Không thuộc Shop) --</option>
                            @foreach($shops as $sh)
                                <option value="{{ $sh->id }}" {{ old('shop_id') == $sh->id ? 'selected' : '' }}>
                                    {{ $sh->shop_name }} ({{ $sh->seller->full_name ?? 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                        @error('shop_id') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- 3. TÌNH TRẠNG & ĐỊNH GIÁ -->
            <div>
                <div class="flex items-center gap-2 mb-4 pb-2 border-b border-warmborder/60">
                    <span class="w-6 h-6 rounded-full bg-clay-light text-clay font-bold text-xs flex items-center justify-center">3</span>
                    <h3 class="font-title font-bold text-sm text-charcoal">Tình Trạng, Hình Thức & Định Giá</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Tình trạng <span class="text-rose-500">*</span></label>
                        <select name="book_condition" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                            <option value="NEW" {{ old('book_condition') === 'NEW' ? 'selected' : '' }}>Mới 100% (NEW)</option>
                            <option value="LIKE_NEW" {{ old('book_condition', 'LIKE_NEW') === 'LIKE_NEW' ? 'selected' : '' }}>Như mới (LIKE NEW)</option>
                            <option value="GOOD" {{ old('book_condition') === 'GOOD' ? 'selected' : '' }}>Tốt (GOOD)</option>
                            <option value="FAIR" {{ old('book_condition') === 'FAIR' ? 'selected' : '' }}>Chấp nhận được (FAIR)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Độ mới (%) <span class="text-rose-500">*</span></label>
                        <input type="number" name="condition_percent" value="{{ old('condition_percent', 90) }}" min="1" max="100" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Hình thức niêm yết <span class="text-rose-500">*</span></label>
                        <select name="listing_type" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                            <option value="BOTH" {{ old('listing_type', 'BOTH') === 'BOTH' ? 'selected' : '' }}>Bán & Đổi (BOTH)</option>
                            <option value="SELL" {{ old('listing_type') === 'SELL' ? 'selected' : '' }}>Chỉ Bán (SELL)</option>
                            <option value="EXCHANGE" {{ old('listing_type') === 'EXCHANGE' ? 'selected' : '' }}>Chỉ Trao Đổi (EXCHANGE)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Trạng thái duyệt <span class="text-rose-500">*</span></label>
                        <select name="approval_status" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none" required>
                            <option value="APPROVED" {{ old('approval_status', 'APPROVED') === 'APPROVED' ? 'selected' : '' }}>Duyệt ngay (APPROVED)</option>
                            <option value="PENDING" {{ old('approval_status') === 'PENDING' ? 'selected' : '' }}>Chờ duyệt (PENDING)</option>
                            <option value="REJECTED" {{ old('approval_status') === 'REJECTED' ? 'selected' : '' }}>Từ chối (REJECTED)</option>
                            <option value="HIDDEN" {{ old('approval_status') === 'HIDDEN' ? 'selected' : '' }}>Ẩn sách (HIDDEN)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Giá niêm yết (VNĐ) <span class="text-rose-500">*</span></label>
                        <input type="number" min="0" step="1" name="price" value="{{ old('price', 0) }}" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('price') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none font-semibold" required>
                        <p class="text-[11px] text-charcoallight mt-1">Nếu chỉ trao đổi, giá dùng làm mốc so khớp bù trừ tiền tự động giữa 2 bên.</p>
                        @error('price') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Số lượng tồn kho <span class="text-rose-500">*</span></label>
                        <input type="number" name="stock_quantity" value="{{ old('stock_quantity', 1) }}" min="0" 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('stock_quantity') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none font-semibold" required>
                        @error('stock_quantity') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- 4. HÌNH ẢNH & MÔ TẢ -->
            <div>
                <div class="flex items-center gap-2 mb-4 pb-2 border-b border-warmborder/60">
                    <span class="w-6 h-6 rounded-full bg-clay-light text-clay font-bold text-xs flex items-center justify-center">4</span>
                    <h3 class="font-title font-bold text-sm text-charcoal">Hình Ảnh Bìa & Mô Tả Chi Tiết</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Tải lên file ảnh bìa</label>
                        <input type="file" name="cover_image" id="cover_image_input" accept="image/*" 
                            class="w-full text-xs text-charcoal file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-cream file:text-charcoal hover:file:bg-warmborder/50 border border-warmborder rounded-xl p-1 bg-cream/20">
                        <p class="text-[11px] text-charcoallight mt-1">Định dạng JPG, PNG, WEBP (tối đa 3MB). Lưu trữ an toàn tại thư mục uploads.</p>
                        @error('cover_image') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror

                        <div id="cover-preview-wrapper" class="hidden mt-3 inline-flex flex-col items-center p-2.5 rounded-2xl bg-cream/50 border border-warmborder">
                            <span class="text-[11px] font-medium text-charcoallight mb-1.5">Xem trước ảnh bìa</span>
                            <img id="cover-preview" src="" alt="Xem trước ảnh bìa" class="w-20 h-28 object-cover rounded-xl border border-warmborder shadow-2xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-charcoal mb-1.5">Hoặc đường dẫn ảnh bìa trực tuyến (URL)</label>
                        <input type="text" name="cover_url" value="{{ old('cover_url') }}" placeholder="https://images.unsplash.com/..." 
                            class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('cover_url') border-rose-400 @else border-warmborder bg-cream/30 @enderror text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none">
                        <p class="text-[11px] text-charcoallight mt-1">Dán liên kết ảnh ngoài nếu không tải file từ thiết bị máy tính.</p>
                        @error('cover_url') <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-charcoal mb-1.5">Mô tả nội dung & Tình trạng chi tiết</label>
                    <textarea name="description" rows="4" placeholder="Tóm tắt nội dung cuốn sách, tình trạng trang sách có ố vàng/gấp mép không, ghi chú sách mong muốn đổi..." 
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-warmborder bg-cream/30 text-charcoal focus:bg-white focus:border-clay focus:ring-2 focus:ring-clay-light focus:outline-none leading-relaxed">{{ old('description') }}</textarea>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-warmborder">
                <a href="{{ route('admin.books.index') }}" class="px-5 py-2.5 rounded-xl border border-warmborder text-xs font-medium text-charcoallight hover:text-charcoal hover:bg-cream transition-colors">
                    Hủy Bỏ
                </a>
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-clay text-white text-xs font-medium hover:bg-clay-hover shadow-sm transition-all hover:scale-[1.01] active:scale-[0.99]">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    Lưu & Đăng Sách Mới
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('cover_image_input')?.addEventListener('change', function (e) {
        const file = e.target.files?.[0];
        const wrapper = document.getElementById('cover-preview-wrapper');
        const preview = document.getElementById('cover-preview');
        if (!file) {
            wrapper?.classList.add('hidden');
            return;
        }
        if (preview) {
            preview.src = URL.createObjectURL(file);
        }
        wrapper?.classList.remove('hidden');
    });
</script>
@endsection
