<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\StockOpname;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function index(): View
    {
        $opnames = StockOpname::with(['outlet', 'user', 'items.item.unit'])->latest()->paginate(15);
        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();
        $items = Item::with(['unit', 'outlet'])->where('is_active', true)->orderBy('name')->get();

        return view('inventory.opnames.index', compact('opnames', 'outlets', 'items'));
    }

    public function store(Request $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'opname_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'physical' => ['required', 'array'],
            'physical.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $stockService) {
            $opname = StockOpname::create([
                'outlet_id' => $data['outlet_id'],
                'code' => 'OPN-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'opname_date' => $data['opname_date'],
                'note' => $data['note'] ?? null,
                'status' => 'draft',
                'user_id' => Auth::id(),
            ]);

            foreach ($data['physical'] as $itemId => $physicalQty) {
                if ($physicalQty === null || $physicalQty === '') {
                    continue;
                }
                $item = Item::find($itemId);
                if (! $item) {
                    continue;
                }
                $sys = (float) $item->current_stock;
                $phys = (float) $physicalQty;
                $opname->items()->create([
                    'item_id' => $item->id,
                    'system_qty' => $sys,
                    'physical_qty' => $phys,
                    'difference' => round($phys - $sys, 3),
                ]);
            }

            $stockService->completeOpname($opname, Auth::user());
        });

        return back()->with('success', 'Stock opname berhasil dicatat dan stok sistem telah disesuaikan.');
    }
}
