<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookImage;
use App\Models\Category;
use App\Models\Shop;
use App\Models\TransactionAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with(['category', 'owner', 'shop', 'primaryImage', 'images']);

        // Bộ lọc đa tiêu chí
        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('author', 'like', "%{$q}%")
                    ->orWhere('isbn', 'like', "%{$q}%")
                    ->orWhere('publisher', 'like', "%{$q}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('listing_type')) {
            $query->where('listing_type', $request->input('listing_type'));
        }

        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->input('approval_status'));
        }

        if ($request->filled('book_condition')) {
            $query->where('book_condition', $request->input('book_condition'));
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float)$request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float)$request->input('max_price'));
        }

        $books = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.books.index', compact('books', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $users = User::orderBy('full_name')->get();
        $shops = Shop::with('seller')->orderBy('shop_name')->get();

        return view('admin.books.create', compact('categories', 'users', 'shops'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'owner_id' => 'required|exists:users,id',
            'shop_id' => 'nullable|exists:shops,id',
            'isbn' => 'nullable|string|max:30',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'book_condition' => 'required|in:NEW,LIKE_NEW,GOOD,FAIR',
            'condition_percent' => 'required|integer|min:1|max:100',
            'listing_type' => 'required|in:SELL,EXCHANGE,BOTH',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'approval_status' => 'required|in:PENDING,APPROVED,REJECTED,HIDDEN',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'cover_url' => 'nullable|string|max:500',
        ], [
            'title.required' => 'Vui lòng nhập tên sách.',
            'author.required' => 'Vui lòng nhập tác giả.',
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'owner_id.required' => 'Vui lòng chọn chủ sở hữu sách.',
            'price.required' => 'Vui lòng nhập giá sách.',
            'stock_quantity.required' => 'Vui lòng nhập số lượng tồn kho.',
            'cover_image.image' => 'File tải lên phải là hình ảnh (jpg, png, webp).',
            'cover_image.max' => 'Dung lượng ảnh tối đa là 3MB.',
        ]);

        $book = Book::create([
            'title' => $validated['title'],
            'author' => $validated['author'],
            'category_id' => $validated['category_id'],
            'owner_id' => $validated['owner_id'],
            'shop_id' => $validated['shop_id'] ?? null,
            'isbn' => $validated['isbn'] ?? null,
            'publisher' => $validated['publisher'] ?? null,
            'publish_year' => $validated['publish_year'] ?? null,
            'book_condition' => $validated['book_condition'],
            'condition_percent' => $validated['condition_percent'],
            'listing_type' => $validated['listing_type'],
            'price' => $validated['price'],
            'stock_quantity' => $validated['stock_quantity'],
            'reserved_quantity' => 0,
            'version' => 1,
            'description' => $validated['description'] ?? null,
            'approval_status' => $validated['approval_status'],
        ]);

        // Xử lý upload ảnh bìa hoặc dùng URL ngoài
        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $fileName = 'book_' . $book->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/books'), $fileName);
            $imagePath = 'uploads/books/' . $fileName;

            BookImage::create([
                'book_id' => $book->id,
                'image_url' => $imagePath,
                'is_primary' => 1,
                'sort_order' => 0,
            ]);
        } elseif (!empty($validated['cover_url'])) {
            BookImage::create([
                'book_id' => $book->id,
                'image_url' => $validated['cover_url'],
                'is_primary' => 1,
                'sort_order' => 0,
            ]);
        }

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'CREATE_BOOK',
            'entity_type' => 'BOOK',
            'entity_id' => $book->id,
            'new_value' => "Thêm sách: {$book->title} - Giá: " . number_format($book->price) . "đ",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.books.index')->with('success', "Đã thêm cuốn sách '{$book->title}' thành công!");
    }

    public function edit(Book $book)
    {
        $book->load(['primaryImage', 'images']);
        $categories = Category::orderBy('name')->get();
        $users = User::orderBy('full_name')->get();
        $shops = Shop::with('seller')->orderBy('shop_name')->get();

        return view('admin.books.edit', compact('book', 'categories', 'users', 'shops'));
    }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'owner_id' => 'required|exists:users,id',
            'shop_id' => 'nullable|exists:shops,id',
            'isbn' => 'nullable|string|max:30',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'book_condition' => 'required|in:NEW,LIKE_NEW,GOOD,FAIR',
            'condition_percent' => 'required|integer|min:1|max:100',
            'listing_type' => 'required|in:SELL,EXCHANGE,BOTH',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'approval_status' => 'required|in:PENDING,APPROVED,REJECTED,HIDDEN',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'cover_url' => 'nullable|string|max:500',
        ]);

        $oldVal = "Trạng thái: {$book->approval_status}, Giá: " . number_format($book->price);

        $book->update([
            'title' => $validated['title'],
            'author' => $validated['author'],
            'category_id' => $validated['category_id'],
            'owner_id' => $validated['owner_id'],
            'shop_id' => $validated['shop_id'] ?? null,
            'isbn' => $validated['isbn'] ?? null,
            'publisher' => $validated['publisher'] ?? null,
            'publish_year' => $validated['publish_year'] ?? null,
            'book_condition' => $validated['book_condition'],
            'condition_percent' => $validated['condition_percent'],
            'listing_type' => $validated['listing_type'],
            'price' => $validated['price'],
            'stock_quantity' => $validated['stock_quantity'],
            'description' => $validated['description'] ?? null,
            'approval_status' => $validated['approval_status'],
            'version' => $book->version + 1,
        ]);

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $fileName = 'book_' . $book->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/books'), $fileName);
            $imagePath = 'uploads/books/' . $fileName;

            // Xóa ảnh primary cũ nếu là file trong public
            $oldImage = BookImage::where('book_id', $book->id)->where('is_primary', 1)->first();
            if ($oldImage && File::exists(public_path($oldImage->image_url))) {
                File::delete(public_path($oldImage->image_url));
            }

            BookImage::updateOrCreate(
                ['book_id' => $book->id, 'is_primary' => 1],
                ['image_url' => $imagePath, 'sort_order' => 0]
            );
        } elseif (!empty($validated['cover_url'])) {
            BookImage::updateOrCreate(
                ['book_id' => $book->id, 'is_primary' => 1],
                ['image_url' => $validated['cover_url'], 'sort_order' => 0]
            );
        }

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'UPDATE_BOOK',
            'entity_type' => 'BOOK',
            'entity_id' => $book->id,
            'old_value' => $oldVal,
            'new_value' => "Trạng thái: {$book->approval_status}, Giá: " . number_format($book->price),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.books.index')->with('success', "Đã cập nhật cuốn sách '{$book->title}' thành công!");
    }

    public function quickStatus(Request $request, Book $book)
    {
        $status = $request->input('approval_status');
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED', 'HIDDEN'])) {
            return back()->with('error', 'Trạng thái duyệt không hợp lệ!');
        }

        $oldStatus = $book->approval_status;
        $book->update(['approval_status' => $status]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'APPROVE_BOOK',
            'entity_type' => 'BOOK',
            'entity_id' => $book->id,
            'old_value' => "status={$oldStatus}",
            'new_value' => "status={$status}",
            'created_at' => now(),
        ]);

        $statusText = match ($status) {
            'APPROVED' => 'Đã duyệt',
            'REJECTED' => 'Đã từ chối duyệt',
            'HIDDEN' => 'Đã ẩn',
            default => 'Chờ duyệt',
        };

        return back()->with('success', "Cập nhật trạng thái sách '{$book->title}' thành [{$statusText}] thành công!");
    }

    public function destroy(Book $book)
    {
        $bookTitle = $book->title;
        $bookId = $book->id;

        // Xóa ảnh đính kèm
        foreach ($book->images as $img) {
            if (File::exists(public_path($img->image_url))) {
                File::delete(public_path($img->image_url));
            }
        }
        $book->images()->delete();
        $book->delete();

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'DELETE_BOOK',
            'entity_type' => 'BOOK',
            'entity_id' => $bookId,
            'old_value' => "Đã xóa sách: {$bookTitle}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.books.index')->with('success', "Đã xóa cuốn sách '{$bookTitle}' thành công!");
    }
}
