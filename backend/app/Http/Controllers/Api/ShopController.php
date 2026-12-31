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
            ->where('approval_status', 'APPROVED')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách sách của cửa hàng thành công',
            'data' => $books,
        ]);
    }

    public function myShop(Request $request): JsonResponse
    {
        $shop = Shop::where('seller_id', $request->user()->id)->first();

        return response()->json([
            'success' => true,
            'message' => $shop ? 'Lấy thông tin cửa hàng của bạn thành công' : 'Bạn chưa đăng ký cửa hàng',
            'data' => $shop,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $existing = Shop::where('seller_id', $user->id)->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã đăng ký cửa hàng rồi.',
                'data' => $existing,
            ], 422);
        }

        $validated = $request->validate([
            'shop_name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'pickup_address' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('shops', 'public');
            $imageUrl = '/storage/' . $path;
        }

        $shop = Shop::create([
            'seller_id' => $user->id,
            'shop_name' => $validated['shop_name'],
            'description' => $validated['description'] ?? null,
            'pickup_address' => $validated['pickup_address'],
            'image_url' => $imageUrl,
            'approval_status' => 'PENDING',
            'rating_avg' => 5.00,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đăng ký cửa hàng thành công! Vui lòng chờ Admin duyệt.',
            'data' => $shop,
        ], 201);
    }
}
