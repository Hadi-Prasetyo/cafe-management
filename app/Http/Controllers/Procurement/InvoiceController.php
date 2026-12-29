<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $invoices = Invoice::with(['supplier', 'outlet', 'purchaseOrder', 'payments'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'unpaid' THEN 1 WHEN 'partial' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->paginate(20)
            ->withQueryString();

        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $orders = PurchaseOrder::with('supplier')->latest()->limit(30)->get();

        return view('procurement.invoices.index', compact('invoices', 'outlets', 'suppliers', 'orders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'invoice_number' => ['required', 'string', 'max:100', 'unique:invoices,invoice_number'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'total_amount' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('invoices/'.now()->format('Y/m'), 'local');
        }

        Invoice::create([
            'outlet_id' => $data['outlet_id'],
            'supplier_id' => $data['supplier_id'],
            'purchase_order_id' => $data['purchase_order_id'] ?? null,
            'invoice_number' => $data['invoice_number'],
            'invoice_date' => $data['invoice_date'],
            'due_date' => $data['due_date'],
            'total_amount' => $data['total_amount'],
            'paid_amount' => 0,
            'status' => 'unpaid',
            'file_path' => $filePath,
            'note' => $data['note'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Nota / Invoice supplier berhasil disimpan.');
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === 'paid') {
            return back()->with('error', 'Invoice ini sudah lunas.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ((float) $data['amount'] > $invoice->remainingAmount()) {
            return back()->with('error', 'Nominal pembayaran melebihi sisa tagihan invoice.');
        }

        DB::transaction(function () use ($invoice, $data, $request) {
            $proofPath = null;
            if ($request->hasFile('proof')) {
                $proofPath = $request->file('proof')->store('invoice_payments/'.now()->format('Y/m'), 'local');
            }

            $invoice->payments()->create([
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'method' => $data['method'],
                'proof_path' => $proofPath,
                'note' => $data['note'] ?? null,
                'paid_by' => Auth::id(),
            ]);

            $newPaid = round($invoice->paid_amount + (float) $data['amount'], 2);
            $status = $newPaid >= $invoice->total_amount ? 'paid' : 'partial';

            $invoice->update([
                'paid_amount' => min($newPaid, $invoice->total_amount),
                'status' => $status,
            ]);
        });

        return back()->with('success', 'Pembayaran invoice berhasil dicatat.');
    }

    public function file(Invoice $invoice): StreamedResponse
    {
        abort_unless($invoice->file_path && Storage::disk('local')->exists($invoice->file_path), 404);

        return Storage::disk('local')->response($invoice->file_path);
    }
}
