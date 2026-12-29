<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji — {{ $payslip->employee->user->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1c1917; }
        .header { border-bottom: 2px solid #92400e; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #92400e; margin: 0; }
        .meta { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta td { padding: 3px 0; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .items th, .items td { border: 1px solid #d6d3d1; padding: 6px 8px; }
        .items th { background: #f5f5f4; text-align: left; }
        .right { text-align: right; }
        .summary { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .summary td { padding: 6px 8px; }
        .net { background: #fef3c7; font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $payslip->employee->outlet->name ?? 'KopiKita Cafe' }}</p>
        <p style="margin:2px 0 0;color:#57534e;">SLIP GAJI KARYAWAN — {{ $payslip->period->name }}</p>
    </div>

    <table class="meta">
        <tr>
            <td width="18%">Nama</td><td width="32%">: <strong>{{ $payslip->employee->user->name }}</strong></td>
            <td width="18%">Periode</td><td width="32%">: {{ $payslip->period->start_date->format('d/m/Y') }} – {{ $payslip->period->end_date->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td>NIK</td><td>: {{ $payslip->employee->nik }}</td>
            <td>Jabatan</td><td>: {{ $payslip->employee->position->name }}</td>
        </tr>
        <tr>
            <td>Rekening</td><td>: {{ $payslip->employee->bank_name }} {{ $payslip->employee->bank_account }}</td>
            <td>Kehadiran</td><td>: {{ $payslip->snapshot_json['attendance_summary']['days_present'] ?? 0 }} hari hadir, {{ $payslip->snapshot_json['attendance_summary']['late_minutes'] ?? 0 }} mnt telat</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Komponen</th>
                <th>Tipe</th>
                <th class="right">Qty</th>
                <th class="right">Tarif</th>
                <th class="right">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Gaji Pokok</td>
                <td>Pendapatan</td>
                <td class="right">1</td>
                <td class="right">{{ number_format($payslip->base_salary, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($payslip->base_salary, 0, ',', '.') }}</td>
            </tr>
            @foreach($payslip->items as $line)
            <tr>
                <td>{{ $line->name }}</td>
                <td>{{ $line->type === 'earning' ? 'Pendapatan' : 'Potongan' }}</td>
                <td class="right">{{ $line->quantity }}</td>
                <td class="right">{{ number_format($line->rate, 0, ',', '.') }}</td>
                <td class="right">{{ $line->type === 'deduction' ? '-' : '' }}{{ number_format($line->amount, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td width="65%">Total Pendapatan</td>
            <td class="right">Rp {{ number_format($payslip->total_earnings, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Total Potongan (termasuk Kas Bon Rp {{ number_format($payslip->cash_advance_deduction, 0, ',', '.') }})</td>
            <td class="right">- Rp {{ number_format($payslip->total_deductions, 0, ',', '.') }}</td>
        </tr>
        <tr class="net">
            <td>GAJI BERSIH DITERIMA (TAKE HOME PAY)</td>
            <td class="right">Rp {{ number_format($payslip->net_salary, 0, ',', '.') }}</td>
        </tr>
    </table>

    <p style="margin-top:32px;font-size:10px;color:#78716c;">
        Dicetak otomatis oleh sistem KopiKita HR & Ops pada {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
    </p>
</body>
</html>
