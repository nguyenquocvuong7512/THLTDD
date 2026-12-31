<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = BookReview::with(['book:id,title', 'user:id,full_name,email']);

        if ($request->filled('status')) {
            $query->where('approval_status', $request->input('status'));
        }

        $reviews = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function updateStatus(Request $request, BookReview $review)
    {
        $status = $request->input('approval_status');
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED'])) {
            return back()->with('error', 'Trạng thái đánh giá không hợp lệ!');
        }

        $review->update([
            'approval_status' => $status,
            'approved_by' => in_array($status, ['APPROVED', 'REJECTED']) ? ($request->user()->id ?? 1) : null,
        ]);

        $label = match ($status) {
            'APPROVED' => 'Đã duyệt hiển thị',
            'REJECTED' => 'Đã từ chối',
            default => 'Chờ duyệt',
        };

        return back()->with('success', "Cập nhật trạng thái đánh giá #{$review->id} thành [{$label}] thành công!");
    }
}
