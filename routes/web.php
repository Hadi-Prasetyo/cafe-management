<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Hr\AttendanceController;
use App\Http\Controllers\Hr\LeaveController;
use App\Http\Controllers\Hr\ScheduleController;
use App\Http\Controllers\Hr\ShiftController;
use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\Inventory\StockOpnameController;
use App\Http\Controllers\Kpi\KpiController;
use App\Http\Controllers\Master\EmployeeController;
use App\Http\Controllers\Master\OutletController;
use App\Http\Controllers\Master\PositionController;
use App\Http\Controllers\Payroll\CashAdvanceController;
use App\Http\Controllers\Payroll\PayrollController;
use App\Http\Controllers\Payroll\SalaryTemplateController;
use App\Http\Controllers\Procurement\InvoiceController;
use App\Http\Controllers\Procurement\PurchaseOrderController;
use App\Http\Controllers\Procurement\SupplierController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Absensi Foto & GPS (Employee)
    Route::get('/absen', [AttendanceController::class, 'checkinPage'])->name('attendance.checkin');
    Route::post('/absen/masuk', [AttendanceController::class, 'storeCheckIn'])->name('attendance.checkin.store');
    Route::post('/absen/pulang', [AttendanceController::class, 'storeCheckOut'])->name('attendance.checkout.store');
    Route::get('/absen/foto/{attendance}/{type}', [AttendanceController::class, 'photo'])->name('attendance.photo');

    // Jadwal & Tukar Shift
    Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/jadwal/tukar', [ScheduleController::class, 'requestSwap'])->name('schedules.swap.store');

    // Perizinan & Cuti
    Route::get('/perizinan', [LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/perizinan', [LeaveController::class, 'store'])->name('leaves.store');
    Route::get('/perizinan/{leaveRequest}/lampiran', [LeaveController::class, 'attachment'])->name('leaves.attachment');

    // Kas Bon & Payroll (semua role bisa buka halaman masing-masing)
    Route::get('/kas-bon', [CashAdvanceController::class, 'index'])->name('cash-advances.index');
    Route::post('/kas-bon', [CashAdvanceController::class, 'store'])->name('cash-advances.store');
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('/payroll/slip/{payslip}/pdf', [PayrollController::class, 'downloadPdf'])->name('payroll.payslip.pdf');

    // KPI (karyawan melihat rapor sendiri; manager/owner menilai)
    Route::get('/kpi', [KpiController::class, 'index'])->name('kpi.index');

    // Owner + Manager
    Route::middleware('role:owner|manager')->group(function () {
        Route::get('/master/karyawan', [EmployeeController::class, 'index'])->name('master.employees.index');
        Route::post('/master/karyawan', [EmployeeController::class, 'store'])->name('master.employees.store');
        Route::put('/master/karyawan/{employee}', [EmployeeController::class, 'update'])->name('master.employees.update');
        Route::delete('/master/karyawan/{employee}', [EmployeeController::class, 'destroy'])->name('master.employees.destroy');

        Route::get('/shift', [ShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shift', [ShiftController::class, 'store'])->name('shifts.store');
        Route::delete('/shift/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');

        Route::post('/jadwal/upsert', [ScheduleController::class, 'upsert'])->name('schedules.upsert');
        Route::post('/jadwal/salin-minggu', [ScheduleController::class, 'copyPreviousWeek'])->name('schedules.copy-week');
        Route::post('/jadwal/tukar/{swap}/keputusan', [ScheduleController::class, 'decideSwap'])->name('schedules.swap.decide');

        Route::get('/absensi', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/absensi/{attendance}/verifikasi', [AttendanceController::class, 'verify'])->name('attendance.verify');

        Route::post('/perizinan/{leaveRequest}/keputusan', [LeaveController::class, 'decide'])->name('leaves.decide');
        Route::post('/kpi/nilai', [KpiController::class, 'storeEvaluation'])->name('kpi.evaluate.store');
    });

    // Owner + Finance
    Route::middleware('role:owner|finance')->group(function () {
        Route::post('/payroll/periode', [PayrollController::class, 'storePeriod'])->name('payroll.periods.store');
        Route::get('/payroll/periode/{period}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::post('/payroll/periode/{period}/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('/payroll/periode/{period}/finalisasi', [PayrollController::class, 'finalize'])->name('payroll.finalize');
        Route::get('/laporan/payroll/{period}/export', [ReportController::class, 'exportPayroll'])->name('reports.payroll.export');
    });

    // Owner + Manager + Finance (Inventori & Supplier)
    Route::middleware('role:owner|manager|finance')->group(function () {
        Route::get('/inventori/barang', [ItemController::class, 'index'])->name('inventory.items.index');
        Route::post('/inventori/barang', [ItemController::class, 'store'])->name('inventory.items.store');
        Route::post('/inventori/barang/{item}/mutasi', [ItemController::class, 'recordMovement'])->name('inventory.items.movement');

        Route::get('/inventori/opname', [StockOpnameController::class, 'index'])->name('inventory.opnames.index');
        Route::post('/inventori/opname', [StockOpnameController::class, 'store'])->name('inventory.opnames.store');

        Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/purchase-order', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::post('/purchase-order', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::post('/purchase-order/{purchaseOrder}/terima', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');

        Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoice', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoice/{invoice}/bayar', [InvoiceController::class, 'pay'])->name('invoices.pay');
        Route::get('/invoice/{invoice}/file', [InvoiceController::class, 'file'])->name('invoices.file');
    });

    // Owner only
    Route::middleware('role:owner')->group(function () {
        Route::get('/master/outlet', [OutletController::class, 'index'])->name('master.outlets.index');
        Route::post('/master/outlet', [OutletController::class, 'store'])->name('master.outlets.store');
        Route::put('/master/outlet/{outlet}', [OutletController::class, 'update'])->name('master.outlets.update');
        Route::delete('/master/outlet/{outlet}', [OutletController::class, 'destroy'])->name('master.outlets.destroy');

        Route::get('/master/jabatan', [PositionController::class, 'index'])->name('master.positions.index');
        Route::post('/master/jabatan', [PositionController::class, 'store'])->name('master.positions.store');
        Route::put('/master/jabatan/{position}', [PositionController::class, 'update'])->name('master.positions.update');
        Route::delete('/master/jabatan/{position}', [PositionController::class, 'destroy'])->name('master.positions.destroy');

        Route::post('/kas-bon/{cashAdvance}/keputusan', [CashAdvanceController::class, 'decide'])->name('cash-advances.decide');

        Route::get('/template-gaji', [SalaryTemplateController::class, 'index'])->name('salary-templates.index');
        Route::post('/template-gaji/komponen', [SalaryTemplateController::class, 'storeComponent'])->name('salary-templates.components.store');
        Route::delete('/template-gaji/komponen/{component}', [SalaryTemplateController::class, 'destroyComponent'])->name('salary-templates.components.destroy');
        Route::post('/template-gaji/simpan', [SalaryTemplateController::class, 'saveTemplate'])->name('salary-templates.save');

        Route::get('/kpi/template', [KpiController::class, 'templates'])->name('kpi.templates');
        Route::post('/kpi/template', [KpiController::class, 'saveTemplate'])->name('kpi.templates.save');
        Route::put('/kpi/grade/{rule}', [KpiController::class, 'updateGradeRule'])->name('kpi.grade-rules.update');

        Route::get('/laporan/audit', [ReportController::class, 'audit'])->name('reports.audit');
        Route::get('/laporan/inventori/export', [ReportController::class, 'exportInventory'])->name('reports.inventory.export');
    });
});
