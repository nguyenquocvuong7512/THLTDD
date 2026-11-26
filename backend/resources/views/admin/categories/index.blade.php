@extends('layouts.admin')

@section('title', 'Quản lý Danh mục thể loại')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    
    <!-- Cột Trái (4/12): Form Thêm Danh Mục Mới -->
    <div class="lg:col-span-4">
        <div class="bg-warmwhite rounded-2xl border border-warmborder p-6 shadow-soft sticky top-28">
            <div class="flex items-center gap-2.5 mb-5 pb-3 border-b border-warmborder/80">
                <span class="w-8 h-8 rounded-xl bg-clay-light text-clay flex items-center justify-center">
                    <i data-lucide="folder-plus" class="w-4 h-4"></i>
                </span>
                <div>
                    <h3 class="font-title font-bold text-sm text-charcoal">Thêm Thể Loại Mới</h3>
                    <p class="text-[11px] text-charcoallight">Tạo danh mục phân loại sách trên kệ</p>
                </div>
            </div>

            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="font-title font-bold text-xs text-charcoal block mb-1.5">
                        Tên thể loại <span class="text-clay">*</span>
                    </label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           value="{{ old('name') }}" 
                           placeholder="VD: Văn Học Cổ Điển, Manga..." 
                           class="w-full px-3.5 py-2.5 bg-cream/50 rounded-xl border border-warmborder text-xs text-charcoal focus:outline-none focus:border-clay focus:ring-2 focus:ring-clay-light transition-all placeholder:text-charcoallight/50" 
                           required>
                    <p class="text-[11px] text-charcoallight mt-1">Hệ thống sẽ tự động tạo URL slug thân thiện.</p>
                    @error('name')
                        <p class="text-[11px] text-clay font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="font-title font-bold text-xs text-charcoal block mb-1.5">
                        Mô tả tóm tắt
                    </label>
                    <textarea id="description" 
                              name="description" 
                              rows="3" 
                              placeholder="Mô tả phạm vi các đầu sách thuộc thể loại này..." 
                              class="w-full px-3.5 py-2.5 bg-cream/50 rounded-xl border border-warmborder text-xs text-charcoal focus:outline-none focus:border-clay focus:ring-2 focus:ring-clay-light transition-all placeholder:text-charcoallight/50">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-[11px] text-clay font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" 
                        class="w-full py-2.5 px-4 rounded-xl bg-clay text-white font-title font-bold text-xs hover:bg-clay-hover shadow-soft flex items-center justify-center gap-2 transition-all">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tạo Danh Mục Mới</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Cột Phải (8/12): Bảng Danh Sách Thể Loại & Toolbar -->
    <div class="lg:col-span-8">
        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft overflow-hidden">
            
            <!-- Toolbar Card Header -->
            <div class="p-5 border-b border-warmborder/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center">
                        <i data-lucide="bookmark" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-title font-bold text-sm text-charcoal">Danh Sách Thể Loại</h3>
                        <p class="text-[11px] text-charcoallight">Hiện có {{ $categories->total() }} danh mục trên kệ</p>
                    </div>
                </div>

                <!-- Tìm kiếm gọn gàng -->
                <form action="{{ route('admin.categories.index') }}" method="GET" class="flex items-center gap-2">
                    <div class="relative">
                        <input type="text" 
                               name="q" 
                               value="{{ request('q') }}" 
                               placeholder="Tìm theo tên..." 
                               class="w-48 pl-8 pr-3 py-1.5 bg-cream text-charcoal text-xs rounded-xl border border-warmborder focus:outline-none focus:border-clay focus:ring-2 focus:ring-clay-light transition-all placeholder:text-charcoallight/60">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-charcoallight absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                    </div>
                    <button type="submit" class="p-1.5 rounded-xl bg-cream border border-warmborder hover:bg-clay-light hover:text-clay text-charcoal transition-colors">
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </button>
                    @if(request('q'))
                        <a href="{{ route('admin.categories.index') }}" class="p-1.5 rounded-xl bg-clay-light text-clay hover:bg-clay hover:text-white transition-colors" title="Xóa lọc">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </form>
            </div>

            <!-- Bảng dữ liệu có Header be nhạt #F4EDE8 -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F4EDE8] border-b border-warmborder text-[11px] font-title font-bold text-charcoal uppercase tracking-wider">
                            <th class="py-3 px-4 w-12 text-center">#ID</th>
                            <th class="py-3 px-4">Tên Thể Loại</th>
                            <th class="py-3 px-4">Đường Dẫn (Slug)</th>
                            <th class="py-3 px-4 text-center">Số Sách</th>
                            <th class="py-3 px-4">Mô Tả</th>
                            <th class="py-3 px-4 text-right">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-warmborder/60 text-xs">
                        @forelse($categories as $cat)
                            <tr class="hover:bg-cream/50 transition-colors">
                                <td class="py-3.5 px-4 text-center text-charcoallight font-mono">{{ $cat->id }}</td>
                                <td class="py-3.5 px-4 font-title font-bold text-charcoal">
                                    {{ $cat->name }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <code class="inline-block whitespace-nowrap px-2 py-0.5 rounded-md bg-cream border border-warmborder text-[11px] text-charcoallight font-mono">
                                        {{ $cat->slug }}
                                    </code>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[11px] font-medium {{ $cat->books_count > 0 ? 'bg-sage-light text-sage-dark' : 'bg-cream text-charcoallight border border-warmborder' }}">
                                        {{ $cat->books_count }} cuốn
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-charcoallight text-[11px]">
                                    <span class="truncate block max-w-[180px]">{{ $cat->description ?? 'Chưa có mô tả' }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button onclick="openModal('editModal{{ $cat->id }}')" 
                                                class="p-1.5 rounded-lg bg-cream border border-warmborder text-charcoal hover:bg-clay-light hover:text-clay hover:border-clay/40 transition-colors" 
                                                title="Chỉnh sửa">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <button onclick="openModal('deleteModal{{ $cat->id }}')" 
                                                class="p-1.5 rounded-lg bg-cream border border-warmborder text-clay hover:bg-clay hover:text-white transition-colors" 
                                                title="Xóa danh mục">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>

                                    <!-- ==================== MODAL SỬA THỂ LOẠI ==================== -->
                                    <div id="editModal{{ $cat->id }}" class="fixed inset-0 z-50 bg-charcoal/40 backdrop-blur-sm hidden items-center justify-center p-4">
                                        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft w-full max-w-md p-6 text-left relative animate-fade-in">
                                            <div class="flex items-center justify-between pb-3 border-b border-warmborder mb-4">
                                                <h4 class="font-title font-bold text-sm text-charcoal flex items-center gap-2">
                                                    <i data-lucide="edit-3" class="w-4 h-4 text-clay"></i>
                                                    <span>Chỉnh Sửa Thể Loại: {{ $cat->name }}</span>
                                                </h4>
                                                <button onclick="closeModal('editModal{{ $cat->id }}')" class="p-1 rounded-lg text-charcoallight hover:bg-cream">
                                                    <i data-lucide="x" class="w-4 h-4"></i>
                                                </button>
                                            </div>

                                            <form action="{{ route('admin.categories.update', $cat->id) }}" method="POST" class="space-y-4">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="font-title font-bold text-xs text-charcoal block mb-1.5">Tên thể loại <span class="text-clay">*</span></label>
                                                    <input type="text" name="name" value="{{ $cat->name }}" class="w-full px-3.5 py-2.5 bg-cream/50 rounded-xl border border-warmborder text-xs text-charcoal focus:outline-none focus:border-clay focus:ring-2 focus:ring-clay-light" required>
                                                </div>
                                                <div>
                                                    <label class="font-title font-bold text-xs text-charcoal block mb-1.5">Mô tả</label>
                                                    <textarea name="description" rows="3" class="w-full px-3.5 py-2.5 bg-cream/50 rounded-xl border border-warmborder text-xs text-charcoal focus:outline-none focus:border-clay focus:ring-2 focus:ring-clay-light">{{ $cat->description }}</textarea>
                                                </div>
                                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-warmborder">
                                                    <button type="button" onclick="closeModal('editModal{{ $cat->id }}')" class="px-3.5 py-2 rounded-xl bg-cream border border-warmborder text-xs font-title font-bold text-charcoal hover:bg-warmborder/40">Hủy</button>
                                                    <button type="submit" class="px-4 py-2 rounded-xl bg-clay text-white text-xs font-title font-bold hover:bg-clay-hover shadow-soft">Lưu Thay Đổi</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- ==================== MODAL XÁC NHẬN XÓA THỂ LOẠI ==================== -->
                                    <div id="deleteModal{{ $cat->id }}" class="fixed inset-0 z-50 bg-charcoal/40 backdrop-blur-sm hidden items-center justify-center p-4">
                                        <div class="bg-warmwhite rounded-2xl border border-warmborder shadow-soft w-full max-w-sm p-6 text-left relative animate-fade-in">
                                            <div class="w-12 h-12 rounded-2xl bg-clay-light text-clay flex items-center justify-center mx-auto mb-4">
                                                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                                            </div>
                                            <h4 class="font-title font-bold text-base text-charcoal text-center mb-1">Xác Nhận Xóa Thể Loại</h4>
                                            <p class="text-xs text-charcoallight text-center mb-4">
                                                Bạn có chắc chắn muốn xóa thể loại <strong>"{{ $cat->name }}"</strong> khỏi tiệm sách không?
                                            </p>
                                            @if($cat->books_count > 0)
                                                <div class="p-3 rounded-xl bg-honey-light border border-honey/30 text-honey-dark text-xs mb-4 flex items-center gap-2">
                                                    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                                                    <span>Đang có <strong>{{ $cat->books_count }}</strong> cuốn sách thuộc thể loại này. Hệ thống sẽ chặn xóa để bảo vệ sách!</span>
                                                </div>
                                            @endif
                                            <div class="flex items-center justify-center gap-2 pt-2">
                                                <button type="button" onclick="closeModal('deleteModal{{ $cat->id }}')" class="px-4 py-2 rounded-xl bg-cream border border-warmborder text-xs font-title font-bold text-charcoal hover:bg-warmborder/40">Hủy bỏ</button>
                                                <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-4 py-2 rounded-xl bg-clay text-white text-xs font-title font-bold hover:bg-clay-hover shadow-soft">Xác nhận xóa</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-charcoallight">
                                    <div class="w-12 h-12 rounded-full bg-cream text-charcoallight flex items-center justify-center mx-auto mb-2">
                                        <i data-lucide="folder-x" class="w-5 h-5"></i>
                                    </div>
                                    <p class="font-title font-bold text-xs text-charcoal">Không tìm thấy thể loại nào</p>
                                    <p class="text-[11px] text-charcoallight">Hãy tạo thể loại mới ở cột bên trái nhé.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            @if($categories->hasPages())
                <div class="p-4 border-t border-warmborder flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-charcoallight">
                    <span>Hiển thị {{ $categories->firstItem() }} đến {{ $categories->lastItem() }} / {{ $categories->total() }} danh mục</span>
                    <div>{{ $categories->links() }}</div>
                </div>
            @endif

        </div>
    </div>
</div>
@endsection
