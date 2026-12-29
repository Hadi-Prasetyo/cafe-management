<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PayrollPeriod;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function audit(): View
    {
        $activities = Activity::with('causer')->latest()->paginate(30);

        return view('reports.audit', compact('activities'));
    }

    public function exportPayroll(PayrollPeriod $period): BinaryFileResponse
    {
        $period->load('payslips.employee.user', 'payslips.employee.position');
        $filename = 'Payroll_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $period->name).'.xlsx';
        $tmpPath = storage_path('app/private/'.uniqid('export_', true).'.xlsx');

        $writer = SimpleExcelWriter::create($tmpPath);
        foreach ($period->payslips as $slip) {
            $writer->addRow([
                'NIK' => $slip->employee->nik,
                'Nama' => $slip->employee->user->name,
                'Jabatan' => $slip->employee->position->name,
                'Gaji Pokok' => $slip->base_salary,
                'Total Pendapatan' => $slip->total_earnings,
                'Total Potongan' => $slip->total_deductions,
                'Potongan Kas Bon' => $slip->cash_advance_deduction,
                'Bonus KPI' => $slip->kpi_bonus,
                'Gaji Bersih' => $slip->net_salary,
                'Bank' => $slip->employee->bank_name,
                'No Rekening' => $slip->employee->bank_account,
            ]);
        }
        $writer->close();

        return response()->download($tmpPath, $filename)->deleteFileAfterSend(true);
    }

    public function exportInventory(): BinaryFileResponse
    {
        $items = Item::with(['outlet', 'category', 'unit'])->orderBy('name')->get();
        $filename = 'Laporan_Inventori_'.now()->format('Ymd').'.xlsx';
        $tmpPath = storage_path('app/private/'.uniqid('export_', true).'.xlsx');

        $writer = SimpleExcelWriter::create($tmpPath);
        foreach ($items as $item) {
            $writer->addRow([
                'SKU' => $item->sku,
                'Nama Barang' => $item->name,
                'Outlet' => $item->outlet->name,
                'Kategori' => $item->category->name,
                'Stok Saat Ini' => $item->current_stock,
                'Stok Minimum' => $item->min_stock,
                'Satuan' => $item->unit->symbol,
                'HPP Rata-rata' => $item->avg_cost,
                'Nilai Persediaan' => round($item->current_stock * $item->avg_cost, 2),
            ]);
        }
        $writer->close();

        return response()->download($tmpPath, $filename)->deleteFileAfterSend(true);
    }
}
