<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Category::withCount('books');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('name', 'like', "%{$q}%")
                  ->orWhere('description', 'like', "%{$q}%");
        }

        $categories = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.max' => 'Tên danh mục không được vượt quá 120 ký tự.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $count = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$count}";
            $count++;
        }

        $category = Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'created_at' => now(),
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'CREATE_CATEGORY',
            'entity_type' => 'CATEGORY',
            'entity_id' => $category->id,
            'new_value' => "Tạo danh mục: {$category->name} ({$category->slug})",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.categories.index')->with('success', "Đã thêm danh mục '{$category->name}' thành công!");
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.max' => 'Tên danh mục không được vượt quá 120 ký tự.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $count = 1;
        while (Category::where('slug', $slug)->where('id', '<>', $category->id)->exists()) {
            $slug = "{$baseSlug}-{$count}";
            $count++;
        }

        $oldValue = "Tên: {$category->name}, Slug: {$category->slug}";

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'UPDATE_CATEGORY',
            'entity_type' => 'CATEGORY',
            'entity_id' => $category->id,
            'old_value' => $oldValue,
            'new_value' => "Tên: {$category->name}, Slug: {$category->slug}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.categories.index')->with('success', "Đã cập nhật danh mục '{$category->name}' thành công!");
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            $bookCount = $category->books()->count();
            return redirect()->route('admin.categories.index')->with('error', "Không thể xóa danh mục '{$category->name}' vì hiện có {$bookCount} cuốn sách đang thuộc danh mục này!");
        }

        $catName = $category->name;
        $catId = $category->id;
        $category->delete();

        TransactionAuditLog::create([
            'actor_id' => 1,
            'action_type' => 'DELETE_CATEGORY',
            'entity_type' => 'CATEGORY',
            'entity_id' => $catId,
            'old_value' => "Đã xóa danh mục: {$catName}",
            'created_at' => now(),
        ]);

        return redirect()->route('admin.categories.index')->with('success', "Đã xóa danh mục '{$catName}' thành công!");
    }
}
