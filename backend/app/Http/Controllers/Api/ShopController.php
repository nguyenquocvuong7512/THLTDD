<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Shop::with(['seller:id,full_name,avatar_url,trust_score'])
            ->withCount('books')
            ->where('approval_status', 'APPROVED');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('shop_name', 'like', "%{$q}%");
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $shops = $query->orderBy('rating_avg', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách cửa hàng thành công',
            'data' => $shops,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $shop = Shop::with(['seller:id,full_name,avatar_url,trust_score'])
            ->withCount('books')
            ->find($id);

        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy cửa hàng',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết cửa hàng thành công',
            'data' => $shop,
        ]);
    }

    public function books(Request $request, string $id): JsonResponse
    {
        $shop = Shop::find($id);
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy cửa hàng',
                'data' => null,
            ], 404);
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $books = Book::with(['category:id,name,slug', 'primaryImage'])
            ->where('shop_id', $id)
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách sách của cửa hàng thành công',
            'data' => $books,
        ]);
    }
}
