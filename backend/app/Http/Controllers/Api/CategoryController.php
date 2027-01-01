<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::withCount(['books' => fn ($q) => $q->where('approval_status', 'APPROVED')]);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('name', 'like', "%{$q}%");
        }

        $categories = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách thể loại thành công',
            'data' => $categories,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $category = Category::withCount(['books' => fn ($q) => $q->where('approval_status', 'APPROVED')])->find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thể loại',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết thể loại thành công',
            'data' => $category,
        ]);
    }

    public function books(Request $request, string $id): JsonResponse
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thể loại',
                'data' => null,
            ], 404);
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $books = $category->books()
            ->where('approval_status', 'APPROVED')
            ->with(['category:id,name,slug', 'owner:id,full_name', 'primaryImage'])
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách sách theo thể loại thành công',
            'data' => $books,
        ]);
    }
}
