<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookReviewController extends Controller
{
    public function index(Request $request, string $id): JsonResponse
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách',
                'data' => null,
            ], 404);
        }

        if ($book->approval_status !== 'APPROVED') {
            $authUser = $request->user('sanctum');
            $canView = $authUser && (
                (int) $book->owner_id === (int) $authUser->id
                || strtoupper((string) $authUser->role) === 'ADMIN'
            );
            if (!$canView) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy sách',
                    'data' => null,
                ], 404);
            }
        }

        $reviews = BookReview::with(['user:id,full_name,avatar_url'])
            ->where('book_id', $id)
            ->where('approval_status', 'APPROVED')
            ->orderBy('id', 'desc')
            ->get();

        $avgRating = $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : 0;

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách đánh giá thành công',
            'data' => [
                'reviews' => $reviews,
                'avg_rating' => $avgRating,
                'total' => $reviews->count(),
            ],
        ]);
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy sách',
                'data' => null,
            ], 404);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('reviews', 'public');
            $imageUrl = '/storage/' . $path;
        }

        $review = BookReview::create([
            'book_id' => $book->id,
            'user_id' => $request->user()->id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'image_url' => $imageUrl,
            'approval_status' => 'PENDING',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đánh giá của bạn đã được gửi và đang chờ Admin duyệt.',
            'data' => $review,
        ], 201);
    }
}
