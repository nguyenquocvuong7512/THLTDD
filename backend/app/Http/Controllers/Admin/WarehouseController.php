<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        try {
            DB::statement("ALTER TABLE warehouses MODIFY COLUMN listing_type ENUM('SELL','EXCHANGE','BOTH') NOT NULL DEFAULT 'SELL'");
        } catch (\Throwable $e) {
            // ignore if already updated
        }

        $existingBookIds = Warehouse::pluck('book_id')->all();
        $missingBooks = Book::whereNotIn('id', $existingBookIds)->get();
        foreach ($missingBooks as $book) {
            $avail = max(0, (int) $book->stock_quantity - (int) $book->reserved_quantity);
            Warehouse::create([
                'book_id' => $book->id,
                'owner_id' => $book->owner_id,
                'shop_id' => $book->shop_id,
                'listing_type' => $book->listing_type,
                'available_quantity' => $avail,
                'reserved_quantity' => (int) $book->reserved_quantity,
                'sold_quantity' => 0,
                'exchanged_quantity' => 0,
                'status' => $avail > 0 ? 'ACTIVE' : 'OUT_OF_STOCK',
            ]);
        }

        $query = Warehouse::with(['book:id,title', 'owner:id,full_name', 'shop:id,shop_name']);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->whereHas('book', function ($b) use ($q) {
                $b->where('title', 'like', "%{$q}%");
            });
        }

        if ($request->filled('listing_type')) {
            $query->where('listing_type', $request->input('listing_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $warehouses = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('admin.warehouses.index', compact('warehouses'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'available_quantity' => 'required|integer|min:0',
            'status' => 'required|in:ACTIVE,OUT_OF_STOCK,ARCHIVED',
        ]);

        $warehouse->update($validated);

        return back()->with('success', 'Cập nhật tồn kho thành công!');
    }
}
