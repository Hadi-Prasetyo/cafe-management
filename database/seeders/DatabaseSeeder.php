<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\KpiGradeRule;
use App\Models\KpiIndicator;
use App\Models\KpiTemplate;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\PurchaseOrder;
use App\Models\SalaryComponent;
use App\Models\SalaryTemplate;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\CashAdvanceService;
use App\Services\KpiService;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        foreach (['owner', 'manager', 'finance', 'employee'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        // 2. Outlets
        $outletPusat = Outlet::firstOrCreate(
            ['code' => 'OUT-01'],
            [
                'name' => 'KopiKita — Cabang Pusat Malang',
                'address' => 'Jl. Soekarno Hatta No. 88, Lowokwaru, Kota Malang',
                'latitude' => -7.9465289,
                'longitude' => 112.6156684,
                'radius_meters' => 120,
                'timezone' => 'Asia/Jakarta',
                'strict_geofence' => true,
                'is_active' => true,
            ]
        );

        // 3. Positions
        $posManager = Position::firstOrCreate(['code' => 'MGR'], ['name' => 'Store Manager', 'description' => 'Kepala operasional outlet']);
        $posBarista = Position::firstOrCreate(['code' => 'BAR'], ['name' => 'Barista', 'description' => 'Peracik kopi & minuman']);
        $posKasir = Position::firstOrCreate(['code' => 'KSR'], ['name' => 'Kasir', 'description' => 'Transaksi & pelayanan depan']);
        $posKitchen = Position::firstOrCreate(['code' => 'KTC'], ['name' => 'Kitchen Crew', 'description' => 'Persiapan makanan & pastry']);
        $posFinance = Position::firstOrCreate(['code' => 'FIN'], ['name' => 'Admin Keuangan', 'description' => 'Payroll, kas bon, dan invoice supplier']);

        // 4. Users & Employees
        $owner = User::firstOrCreate(
            ['email' => 'owner@kopikita.id'],
            ['name' => 'Budi Santoso (Owner)', 'password' => Hash::make('password')]
        );
        $owner->syncRoles(['owner']);

        $managerUser = User::firstOrCreate(
            ['email' => 'manager@kopikita.id'],
            ['name' => 'Rina Wijaya', 'password' => Hash::make('password')]
        );
        $managerUser->syncRoles(['manager']);
        $empManager = Employee::firstOrCreate(
            ['user_id' => $managerUser->id],
            [
                'outlet_id' => $outletPusat->id,
                'position_id' => $posManager->id,
                'nik' => 'KK-001',
                'phone' => '081234567801',
                'address' => 'Malang',
                'join_date' => '2024-01-10',
                'status' => 'aktif',
                'bank_name' => 'BCA',
                'bank_account' => '1234567801',
                'bank_holder' => 'Rina Wijaya',
            ]
        );

        $financeUser = User::firstOrCreate(
            ['email' => 'keuangan@kopikita.id'],
            ['name' => 'Siti Aminah', 'password' => Hash::make('password')]
        );
        $financeUser->syncRoles(['finance']);
        Employee::firstOrCreate(
            ['user_id' => $financeUser->id],
            [
                'outlet_id' => $outletPusat->id,
                'position_id' => $posFinance->id,
                'nik' => 'KK-002',
                'phone' => '081234567802',
                'address' => 'Malang',
                'join_date' => '2024-02-01',
                'status' => 'aktif',
                'bank_name' => 'Mandiri',
                'bank_account' => '1440012345678',
                'bank_holder' => 'Siti Aminah',
            ]
        );

        $staffSeed = [
            ['email' => 'barista@kopikita.id', 'name' => 'Andi Pratama', 'pos' => $posBarista, 'nik' => 'KK-003', 'phone' => '081234567803'],
            ['email' => 'kasir@kopikita.id', 'name' => 'Dewi Lestari', 'pos' => $posKasir, 'nik' => 'KK-004', 'phone' => '081234567804'],
            ['email' => 'kitchen@kopikita.id', 'name' => 'Fajar Nugroho', 'pos' => $posKitchen, 'nik' => 'KK-005', 'phone' => '081234567805'],
        ];

        $staffEmployees = [];
        foreach ($staffSeed as $idx => $s) {
            $u = User::firstOrCreate(
                ['email' => $s['email']],
                ['name' => $s['name'], 'password' => Hash::make('password')]
            );
            $u->syncRoles(['employee']);
            $staffEmployees[] = Employee::firstOrCreate(
                ['user_id' => $u->id],
                [
                    'outlet_id' => $outletPusat->id,
                    'position_id' => $s['pos']->id,
                    'nik' => $s['nik'],
                    'phone' => $s['phone'],
                    'address' => 'Kota Malang',
                    'join_date' => '2024-06-0'.($idx + 1),
                    'status' => 'aktif',
                    'bank_name' => 'BRI',
                    'bank_account' => '0051010000'.($idx + 10),
                    'bank_holder' => $s['name'],
                ]
            );
        }

        // 5. Shifts
        $shiftPagi = Shift::firstOrCreate(
            ['outlet_id' => $outletPusat->id, 'name' => 'Shift Pagi'],
            ['start_time' => '07:00:00', 'end_time' => '15:00:00', 'late_tolerance_minutes' => 10, 'color' => '#d97706']
        );
        $shiftSiang = Shift::firstOrCreate(
            ['outlet_id' => $outletPusat->id, 'name' => 'Shift Siang'],
            ['start_time' => '14:00:00', 'end_time' => '22:00:00', 'late_tolerance_minutes' => 10, 'color' => '#0284c7']
        );

        // 6. Leave Types
        $ltCuti = LeaveType::firstOrCreate(['code' => 'CUTI'], ['name' => 'Cuti Tahunan', 'is_paid' => true, 'annual_quota' => 12, 'requires_attachment' => false]);
        $ltSakit = LeaveType::firstOrCreate(['code' => 'SAKIT'], ['name' => 'Sakit (Surat Dokter)', 'is_paid' => true, 'annual_quota' => 0, 'requires_attachment' => true]);
        LeaveType::firstOrCreate(['code' => 'IZIN_UNPAID'], ['name' => 'Izin Pribadi (Potong Gaji)', 'is_paid' => false, 'annual_quota' => 0, 'requires_attachment' => false]);

        // 7. Schedules & Attendances for current week/month
        $today = Carbon::today('Asia/Jakarta');
        $allEmployees = Employee::all();
        foreach ($allEmployees as $eIdx => $emp) {
            for ($d = -5; $d <= 4; $d++) {
                $date = $today->copy()->addDays($d);
                $shift = (($eIdx + $d) % 2 === 0) ? $shiftPagi : $shiftSiang;
                $sched = Schedule::firstOrCreate(
                    ['employee_id' => $emp->id, 'date' => $date->toDateString()],
                    ['shift_id' => $shift->id, 'status' => 'scheduled']
                );

                if ($d < 0) {
                    $lateMin = ($eIdx === 2 && $d === -2) ? 18 : 0;
                    Attendance::firstOrCreate(
                        ['employee_id' => $emp->id, 'date' => $date->toDateString()],
                        [
                            'schedule_id' => $sched->id,
                            'check_in_at' => Carbon::parse($date->toDateString().' '.$shift->start_time, 'Asia/Jakarta')->addMinutes($lateMin),
                            'check_in_lat' => $outletPusat->latitude,
                            'check_in_lng' => $outletPusat->longitude,
                            'check_in_distance_m' => 12,
                            'check_out_at' => Carbon::parse($date->toDateString().' '.$shift->end_time, 'Asia/Jakarta')->addMinutes($d === -1 ? 60 : 0),
                            'late_minutes' => $lateMin,
                            'overtime_minutes' => $d === -1 ? 60 : 0,
                            'status' => $lateMin > 0 ? 'telat' : 'hadir',
                        ]
                    );
                }
            }
        }

        // Sample pending leave request
        if (isset($staffEmployees[0])) {
            LeaveRequest::firstOrCreate(
                ['employee_id' => $staffEmployees[0]->id, 'start_date' => $today->copy()->addDays(6)->toDateString()],
                [
                    'leave_type_id' => $ltCuti->id,
                    'end_date' => $today->copy()->addDays(7)->toDateString(),
                    'total_days' => 2,
                    'reason' => 'Acara keluarga di luar kota',
                    'status' => 'pending',
                ]
            );
        }

        // 8. Dynamic Salary Components & Owner Templates
        $compMakan = SalaryComponent::firstOrCreate(['code' => 'TUNJ_MAKAN'], [
            'name' => 'Tunjangan Makan',
            'type' => 'earning',
            'calc_method' => 'per_attendance',
            'default_amount' => 20000,
        ]);
        $compTransport = SalaryComponent::firstOrCreate(['code' => 'TUNJ_TRANS'], [
            'name' => 'Tunjangan Transport',
            'type' => 'earning',
            'calc_method' => 'fixed',
            'default_amount' => 250000,
        ]);
        $compLembur = SalaryComponent::firstOrCreate(['code' => 'LEMBUR'], [
            'name' => 'Uang Lembur',
            'type' => 'earning',
            'calc_method' => 'per_overtime_hour',
            'default_amount' => 25000,
        ]);
        $compTelat = SalaryComponent::firstOrCreate(['code' => 'POT_TELAT'], [
            'name' => 'Potongan Keterlambatan',
            'type' => 'deduction',
            'calc_method' => 'per_late_minute',
            'default_amount' => 1000,
        ]);
        $compAlpa = SalaryComponent::firstOrCreate(['code' => 'POT_ALPA'], [
            'name' => 'Potongan Alpa / Izin Tak Dibayar',
            'type' => 'deduction',
            'calc_method' => 'per_absent_day',
            'default_amount' => 100000,
        ]);

        $templateConfigs = [
            [$posManager, 'Template Gaji Store Manager', 4500000],
            [$posFinance, 'Template Gaji Admin Keuangan', 3600000],
            [$posBarista, 'Template Gaji Barista', 2800000],
            [$posKasir, 'Template Gaji Kasir', 2600000],
            [$posKitchen, 'Template Gaji Kitchen Crew', 2700000],
        ];

        foreach ($templateConfigs as [$pos, $name, $base]) {
            $tpl = SalaryTemplate::firstOrCreate(
                ['position_id' => $pos->id],
                ['name' => $name, 'base_salary' => $base]
            );
            foreach ([$compMakan, $compTransport, $compLembur, $compTelat, $compAlpa] as $comp) {
                $tpl->items()->firstOrCreate(
                    ['salary_component_id' => $comp->id],
                    ['amount' => $comp->default_amount]
                );
            }
        }

        // Sample Cash Advance (approved with 2 installments)
        if (isset($staffEmployees[0]) && CashAdvance::count() === 0) {
            $ca = CashAdvance::create([
                'employee_id' => $staffEmployees[0]->id,
                'amount' => 600000,
                'installments' => 2,
                'reason' => 'Biaya servis motor',
                'status' => 'pending',
            ]);
            app(CashAdvanceService::class)->approve($ca, $owner);
        }

        // 9. Inventory & Suppliers
        $catBahan = ItemCategory::firstOrCreate(['name' => 'Bahan Baku Kopi & Susu']);
        $catKemasan = ItemCategory::firstOrCreate(['name' => 'Kemasan & Cup']);
        $catSyrup = ItemCategory::firstOrCreate(['name' => 'Sirup & Topping']);

        $unitKg = Unit::firstOrCreate(['name' => 'Kilogram'], ['symbol' => 'kg']);
        $unitLiter = Unit::firstOrCreate(['name' => 'Liter'], ['symbol' => 'L']);
        $unitPcs = Unit::firstOrCreate(['name' => 'Pcs'], ['symbol' => 'pcs']);
        $unitBtl = Unit::firstOrCreate(['name' => 'Botol'], ['symbol' => 'btl']);

        $stockService = app(StockService::class);
        $itemsSeed = [
            ['sku' => 'BHN-001', 'name' => 'Biji Kopi House Blend Arabica', 'cat' => $catBahan, 'unit' => $unitKg, 'min' => 5, 'init' => 12, 'cost' => 185000],
            ['sku' => 'BHN-002', 'name' => 'Susu UHT Full Cream', 'cat' => $catBahan, 'unit' => $unitLiter, 'min' => 20, 'init' => 14, 'cost' => 19500],
            ['sku' => 'SYR-001', 'name' => 'Sirup Vanilla 750ml', 'cat' => $catSyrup, 'unit' => $unitBtl, 'min' => 4, 'init' => 3, 'cost' => 115000],
            ['sku' => 'KMS-001', 'name' => 'Cup Plastik 16oz + Lid', 'cat' => $catKemasan, 'unit' => $unitPcs, 'min' => 200, 'init' => 450, 'cost' => 850],
        ];

        $createdItems = [];
        foreach ($itemsSeed as $is) {
            $item = Item::firstOrCreate(
                ['sku' => $is['sku']],
                [
                    'outlet_id' => $outletPusat->id,
                    'category_id' => $is['cat']->id,
                    'unit_id' => $is['unit']->id,
                    'name' => $is['name'],
                    'min_stock' => $is['min'],
                    'current_stock' => 0,
                    'avg_cost' => $is['cost'],
                ]
            );
            if ($item->movements()->count() === 0) {
                $stockService->recordMovement($item, 'in', $is['init'], $is['cost'], null, null, 'Stok awal', $owner->id);
            }
            $createdItems[] = $item;
        }

        $supKopi = Supplier::firstOrCreate(
            ['name' => 'CV Roastery Nusantara'],
            ['contact_person' => 'Hendra', 'phone' => '081133445566', 'email' => 'order@roasterynusantara.id', 'address' => 'Surabaya', 'payment_terms_days' => 14]
        );
        $supDairy = Supplier::firstOrCreate(
            ['name' => 'PT Segar Dairy Malang'],
            ['contact_person' => 'Lina', 'phone' => '081222334455', 'email' => 'sales@segardairy.id', 'address' => 'Malang', 'payment_terms_days' => 7]
        );

        if (PurchaseOrder::count() === 0 && isset($createdItems[0])) {
            $po = PurchaseOrder::create([
                'outlet_id' => $outletPusat->id,
                'supplier_id' => $supKopi->id,
                'po_number' => 'PO-'.now()->format('Ym').'-001',
                'order_date' => $today->copy()->subDays(3)->toDateString(),
                'expected_date' => $today->copy()->addDays(1)->toDateString(),
                'status' => 'ordered',
                'total_amount' => 1850000,
                'note' => 'Restock biji kopi bulanan',
                'created_by' => $managerUser->id,
            ]);
            $po->items()->create([
                'item_id' => $createdItems[0]->id,
                'qty_ordered' => 10,
                'qty_received' => 0,
                'unit_price' => 185000,
                'subtotal' => 1850000,
            ]);

            Invoice::create([
                'outlet_id' => $outletPusat->id,
                'supplier_id' => $supDairy->id,
                'invoice_number' => 'INV-SD-'.now()->format('Ym').'-01',
                'invoice_date' => $today->copy()->subDays(4)->toDateString(),
                'due_date' => $today->copy()->addDays(3)->toDateString(),
                'total_amount' => 975000,
                'paid_amount' => 0,
                'status' => 'unpaid',
                'note' => 'Pengiriman susu UHT 50L',
                'created_by' => $financeUser->id,
            ]);
        }

        // 10. KPI Indicators, Grade Rules & Templates
        $indDisiplin = KpiIndicator::firstOrCreate(['code' => 'DISIPLIN'], ['name' => 'Kedisiplinan & Kehadiran', 'source' => 'auto_attendance', 'description' => 'Dihitung otomatis dari data absensi']);
        $indSop = KpiIndicator::firstOrCreate(['code' => 'SOP'], ['name' => 'Kualitas Kerja & SOP', 'source' => 'manual', 'description' => 'Ketepatan resep, kecepatan, dan standar kerja']);
        $indBersih = KpiIndicator::firstOrCreate(['code' => 'BERSIH'], ['name' => 'Kebersihan & Kerapian Area', 'source' => 'manual', 'description' => 'Kebersihan bar, mesin, dan area kerja']);
        $indTim = KpiIndicator::firstOrCreate(['code' => 'TIM'], ['name' => 'Kerja Sama Tim & Sikap', 'source' => 'manual', 'description' => 'Komunikasi dan inisiatif membantu rekan']);
        $indPelanggan = KpiIndicator::firstOrCreate(['code' => 'PELANGGAN'], ['name' => 'Pelayanan Pelanggan', 'source' => 'manual', 'description' => 'Keramahan dan minim komplain']);

        $gradeRules = [
            ['grade' => 'A', 'min_score' => 90, 'max_score' => 100, 'bonus_amount' => 300000, 'label' => 'Sangat Baik'],
            ['grade' => 'B', 'min_score' => 75, 'max_score' => 89.99, 'bonus_amount' => 150000, 'label' => 'Baik'],
            ['grade' => 'C', 'min_score' => 60, 'max_score' => 74.99, 'bonus_amount' => 0, 'label' => 'Cukup'],
            ['grade' => 'D', 'min_score' => 0, 'max_score' => 59.99, 'bonus_amount' => 0, 'label' => 'Perlu Pembinaan'],
        ];
        foreach ($gradeRules as $gr) {
            KpiGradeRule::firstOrCreate(['grade' => $gr['grade']], $gr);
        }

        foreach (Position::all() as $pos) {
            $kpiTpl = KpiTemplate::firstOrCreate(
                ['position_id' => $pos->id],
                ['name' => "Template KPI {$pos->name}"]
            );
            $weights = [
                $indDisiplin->id => 30,
                $indSop->id => 25,
                $indBersih->id => 15,
                $indTim->id => 15,
                $indPelanggan->id => 15,
            ];
            foreach ($weights as $indId => $w) {
                $kpiTpl->items()->firstOrCreate(['kpi_indicator_id' => $indId], ['weight' => $w]);
            }
        }

        // Sample finalized KPI for current month for barista
        if (isset($staffEmployees[0])) {
            app(KpiService::class)->evaluate(
                employee: $staffEmployees[0],
                periodMonth: $today->format('Y-m'),
                manualScores: [
                    $indSop->id => ['score' => 92, 'note' => 'Latte art konsisten'],
                    $indBersih->id => ['score' => 88, 'note' => 'Area espresso selalu bersih'],
                    $indTim->id => ['score' => 90, 'note' => 'Aktif bantu kasir saat ramai'],
                    $indPelanggan->id => ['score' => 95, 'note' => 'Sering dipuji pelanggan'],
                ],
                evaluator: $managerUser,
                feedback: 'Performa sangat baik bulan ini, pertahankan konsistensi.',
                improvementTarget: 'Tingkatkan kecepatan saat jam sibuk akhir pekan.',
                finalize: true,
            );
        }
    }
}
