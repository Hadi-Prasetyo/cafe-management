<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Outlet;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = Item::with(['outlet', 'category', 'unit'])
            ->when($request->low_stock === '1', fn ($q) => $q->whereColumn('current_stock', '<=', 'min_stock'))
            ->orderBy('name')
            ->get();

        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();
        $categories = ItemCategory::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();
        $recentMovements = StockMovement::with(['item.unit', 'user'])->latest()->limit(15)->get();

        return view('inventory.items.index', compact('items', 'outlets', 'categories', 'units', 'recentMovements'));
    }

    public function store(Request $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'category_id' => ['required', 'exists:item_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:items,sku'],
            'name' => ['required', 'string', 'max:150'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'initial_stock' => ['nullable', 'numeric', 'min:0'],
            'avg_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $item = Item::create([
            'outlet_id' => $data['outlet_id'],
            'category_id' => $data['category_id'],
            'unit_id' => $data['unit_id'],
            'sku' => $data['sku'],
            'name' => $data['name'],
            'min_stock' => $data['min_stock'],
            'current_stock' => 0,
            'avg_cost' => $data['avg_cost'],
        ]);

        if (! empty($data['initial_stock']) && $data['initial_stock'] > 0) {
            $stockService->recordMovement(
                item: $item,
                type: 'in',
                qty: (float) $data['initial_stock'],
                unitCost: (float) $data['avg_cost'],
                note: 'Stok awal barang baru',
                userId: Auth::id(),
            );
        }

        return back()->with('success', 'Barang berhasil ditambahkan ke inventori.');
    }

    public function recordMovement(Request $request, Item $item, StockService $stockService): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,out,waste,adjustment'],
            'qty' => ['required', 'numeric'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $stockService->recordMovement(
                item: $item,
                type: $data['type'],
                qty: (float) $data['qty'],
                unitCost: (float) ($data['unit_cost'] ?? 0),
                note: $data['note'] ?? null,
                userId: Auth::id(),
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Mutasi stok {$item->name} berhasil dicatat.");
    }
}
