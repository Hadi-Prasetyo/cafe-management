# KopiKita HR & Ops — Sistem Manajemen Cafe (Laravel + MySQL)

Aplikasi web berbahasa Indonesia penuh untuk mengelola operasional dan SDM cafe secara terintegrasi: penjadwalan shift, absensi foto selfie + GPS (geofencing), perizinan/cuti, payroll dengan template dinamis dari owner, kas bon cicilan otomatis, inventori & stock opname, supplier/PO/nota invoice, hingga penilaian KPI bulanan.

## Fitur Utama

1. **Master Data & Hak Akses (RBAC)** — Multi-outlet ready (bisa 1 cabang atau lebih), jabatan, karyawan, dan 4 role (`owner`, `manager`, `finance`, `employee`).
2. **Penjadwalan Shift & Tukar Shift** — Grid jadwal mingguan, salin jadwal dari minggu sebelumnya, dan pengajuan tukar shift dengan approval manager.
3. **Absensi Foto Selfie + GPS Geofence** — Kamera depan langsung di browser, validasi jarak Haversine terhadap koordinat outlet, watermark waktu & koordinat pada foto, penandaan otomatis alpa via scheduler harian.
4. **Perizinan & Cuti** — Pengajuan cuti tahunan (cek kuota otomatis), sakit (wajib lampiran), izin potong gaji, serta sinkronisasi otomatis ke jadwal dan absensi saat disetujui.
5. **Payroll Dinamis (Template Owner) & Kas Bon** — Owner bebas membuat komponen pendapatan/potongan (tetap, per hari hadir, per menit telat, per jam lembur, per hari alpa, atau persentase gaji pokok), menyusun template per jabatan, menghitung slip otomatis (termasuk bonus KPI & potongan cicilan kas bon), finalisasi/kunci periode, dan cetak **Slip Gaji PDF** + **Export Excel (.xlsx)**.
6. **Inventori & Stock Opname** — Kartu stok, peringatan stok minim, mutasi masuk/keluar/waste, harga rata-rata tertimbang (*weighted average cost*), dan stock opname berkala.
7. **Supplier, Purchase Order & Nota/Invoice** — Buat PO, penerimaan barang otomatis menambah stok, arsip foto nota/invoice supplier, pelacakan jatuh tempo & pembayaran cicilan/lunas.
8. **Penilaian KPI Bulanan** — Bobot indikator per jabatan (wajib 100%), skor kedisiplinan otomatis dari data absensi, aturan grade (A/B/C/D) & bonus yang terhubung langsung ke payroll.
9. **Dashboard, Audit Log & Export** — Grafik tren kehadiran 7 hari, peringatan stok minim & invoice jatuh tempo, serta jejak aktivitas sistem.

## Tech Stack

- **Backend**: Laravel (PHP 8.3), MySQL 8
- **Frontend**: Blade, Tailwind CSS v4, Alpine.js, Livewire, Chart.js
- **Packages**: `spatie/laravel-permission`, `spatie/laravel-activitylog`, `barryvdh/laravel-dompdf`, `spatie/simple-excel`, `intervention/image`

## Instalasi Lokal

```bash
git clone https://github.com/Hadi-Prasetyo/cafe-management.git
cd cafe-management
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

Atur koneksi MySQL di `.env`, lalu jalankan migrasi dan data demo:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

## Akun Demo (Seeder)

Semua akun menggunakan kata sandi `password`:

| Role | Email |
|------|-------|
| Owner | `owner@kopikita.id` |
| Manager | `manager@kopikita.id` |
| Admin Keuangan | `keuangan@kopikita.id` |
| Karyawan (Barista) | `barista@kopikita.id` |
| Karyawan (Kasir) | `kasir@kopikita.id` |

## Menjalankan Pengujian

```bash
php artisan test
```

## Panduan Singkat Deploy ke VPS (Ubuntu + Nginx + HTTPS)

> **Penting**: Fitur kamera dan GPS browser membutuhkan **HTTPS (SSL)**.

1. Install PHP 8.3 (`fpm`, `mysql`, `gd`, `mbstring`, `xml`, `zip`, `bcmath`, `intl`), MySQL 8, Nginx, Composer, dan Node.js.
2. Clone repo ke `/var/www/cafe-management`, jalankan `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan storage:link`, dan `php artisan optimize`.
3. Arahkan `root` Nginx ke `/var/www/cafe-management/public` dan pasang SSL gratis via Certbot (`sudo certbot --nginx -d domaincafe.com`).
4. Tambahkan cron scheduler untuk penandaan alpa otomatis:
   ```cron
   * * * * * cd /var/www/cafe-management && php artisan schedule:run >> /dev/null 2>&1
   ```
