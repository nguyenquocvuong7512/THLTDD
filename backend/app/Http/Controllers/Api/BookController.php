<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Book::with(['category:id,name,slug', 'owner:id,full_name', 'shop:id,shop_name', 'primaryImage']);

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
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $books = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách sách thành công',
            'data' => $books,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $book = Book::with(['category:id,name,slug', 'owner:id,full_name', 'shop:id,shop_name', 'primaryImage', 'images'])
            ->find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết sách thành công',
            'data' => $book,
        ]);
    }

    public function myBooks(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 10), 50);
        $books = Book::with(['category:id,name,slug', 'primaryImage'])
            ->where('owner_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách sách của bạn thành công',
            'data' => $books,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:150',
            'isbn' => 'nullable|string|max:30',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'book_condition' => 'required|in:NEW,LIKE_NEW,GOOD,FAIR',
            'condition_percent' => 'nullable|integer|min:10|max:100',
            'listing_type' => 'required|in:SALE,EXCHANGE,BOTH',
            'price' => 'required_if:listing_type,SALE,BOTH|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();
        $book = Book::create([
            'owner_id' => $user->id,
            'shop_id' => $user->shop?->id,
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'author' => $validated['author'],
            'isbn' => $validated['isbn'] ?? null,
            'publisher' => $validated['publisher'] ?? null,
            'publish_year' => $validated['publish_year'] ?? null,
            'book_condition' => $validated['book_condition'],
            'condition_percent' => $validated['condition_percent'] ?? 90,
            'listing_type' => $validated['listing_type'],
            'price' => $validated['price'] ?? 0,
            'stock_quantity' => $validated['stock_quantity'] ?? 1,
            'reserved_quantity' => 0,
            'version' => 1,
            'description' => $validated['description'] ?? null,
            'approval_status' => 'PENDING',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đăng sách mới thành công, đang chờ duyệt',
            'data' => $book->load(['category:id,name,slug', 'primaryImage']),
        ], 201);
    }
                
    public function update(Request $request, string $id): JsonResponse
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy sách', 'data' => null], 404);
        }
        if ((int) $book->owner_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa sách này', 'data' => null], 403);
        }

        $validated = $request->validate([
            'category_id' => 'sometimes|integer|exists:categories,id',
            'title' => 'sometimes|string|max:255',
            'author' => 'sometimes|string|max:150',
            'book_condition' => 'sometimes|in:NEW,LIKE_NEW,GOOD,FAIR',
            'condition_percent' => 'sometimes|integer|min:10|max:100',
            'listing_type' => 'sometimes|in:SALE,EXCHANGE,BOTH',
            'price' => 'sometimes|numeric|min:0',
            'stock_quantity' => 'sometimes|integer|min:0',
            'description' => 'nullable|string',
        ]);

        $book->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thông tin sách thành công',
            'data' => $book->fresh(['category:id,name,slug', 'primaryImage']),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy sách', 'data' => null], 404);
        }
        if ((int) $book->owner_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền xóa sách này', 'data' => null], 403);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa sách thành công',
            'data' => null,
        ]);
    }

    public function uploadImages(Request $request, string $id): JsonResponse
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy sách', 'data' => null], 404);
        }
        if ((int) $book->owner_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền tải ảnh cho sách này', 'data' => null], 403);
        }

        $request->validate([
            'images' => 'required|array|min:1|max:5',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $hasPrimary = $book->images()->where('is_primary', 1)->exists();
        $uploaded = [];
        $sortOrder = (int) $book->images()->max('sort_order');

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store('books', 'public');
            $relativeUrl = '/storage/' . $path;
            $isPrimary = (!$hasPrimary && $index === 0) ? 1 : 0;
            $sortOrder++;

            $uploaded[] = $book->images()->create([
                'image_url' => $relativeUrl,
                'is_primary' => $isPrimary,
                'sort_order' => $sortOrder,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tải lên hình ảnh sách thành công',
            'data' => $uploaded,
        ], 201);
    }
}
