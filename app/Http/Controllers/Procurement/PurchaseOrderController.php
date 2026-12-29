<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        $orders = PurchaseOrder::with(['outlet', 'supplier', 'items.item.unit', 'creator'])
            ->latest()
            ->paginate(15);

        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $items = Item::with('unit')->where('is_active', true)->orderBy('name')->get();

        return view('procurement.purchase_orders.index', compact('orders', 'outlets', 'suppliers', 'items'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $total = 0;
            foreach ($data['items'] as $line) {
                $total += ((float) $line['qty']) * ((float) $line['unit_price']);
            }

            $po = PurchaseOrder::create([
                'outlet_id' => $data['outlet_id'],
                'supplier_id' => $data['supplier_id'],
                'po_number' => 'PO-'.now()->format('Ym').'-'.strtoupper(Str::random(4)),
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'status' => 'ordered',
                'total_amount' => round($total, 2),
                'note' => $data['note'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $line) {
                $qty = (float) $line['qty'];
                $price = (float) $line['unit_price'];
                $po->items()->create([
                    'item_id' => $line['item_id'],
                    'qty_ordered' => $qty,
                    'qty_received' => 0,
                    'unit_price' => $price,
                    'subtotal' => round($qty * $price, 2),
                ]);
            }
        });

        return back()->with('success', 'Purchase Order berhasil dibuat.');
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder, StockService $stockService): RedirectResponse
    {
        $data = $request->validate([
            'received' => ['required', 'array'],
            'received.*' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $stockService->receivePurchaseOrder($purchaseOrder, $data['received'], Auth::user(), $data['note'] ?? null);

            return back()->with('success', "Penerimaan barang PO {$purchaseOrder->po_number} berhasil dicatat dan stok telah bertambah.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
