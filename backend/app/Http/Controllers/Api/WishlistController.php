<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $wishlists = Wishlist::with(['book.category:id,name,slug', 'book.primaryImage', 'book.owner:id,full_name'])
            ->where('user_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách yêu thích thành công',
            'data' => $wishlists,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'book_id' => 'required|integer|exists:books,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'data' => $validator->errors(),
            ], 422);
        }

        $userId = $request->user()->id;
        $bookId = (int) $request->input('book_id');

        $existing = Wishlist::where('user_id', $userId)
            ->where('book_id', $bookId)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'Sách đã có trong danh sách yêu thích',
                'data' => $existing->load('book.primaryImage'),
            ]);
        }

        $book = Book::find($bookId);

        $wishlist = Wishlist::create([
            'user_id' => $userId,
            'book_id' => $bookId,
            'desired_title' => $book->title,
            'desired_author' => $book->author,
            'desired_isbn' => $book->isbn,
            'category_id' => $book->category_id,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm sách vào danh sách yêu thích',
            'data' => $wishlist->load('book.primaryImage'),
        ], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id;

        $wishlist = Wishlist::where('user_id', $userId)
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('book_id', $id);
            })
            ->first();

        if (!$wishlist) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách trong danh sách yêu thích',
                'data' => null,
            ], 404);
        }

        $wishlist->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa khỏi danh sách yêu thích',
            'data' => null,
        ]);
    }

    public function check(Request $request, string $bookId): JsonResponse
    {
        $exists = Wishlist::where('user_id', $request->user()->id)
            ->where('book_id', $bookId)
            ->exists();

        return response()->json([
            'success' => true,
            'message' => 'Kiểm tra trạng thái yêu thích thành công',
            'data' => [
                'book_id' => (int) $bookId,
                'is_wishlisted' => $exists,
            ],
        ]);
    }
}
