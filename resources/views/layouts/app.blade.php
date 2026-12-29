<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#faf8f5] text-stone-800 antialiased min-h-screen" x-data="{ sidebarOpen: false }">
<div class="flex min-h-screen">
    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-stone-950/40 lg:hidden" style="display:none;"></div>

    {{-- Sidebar --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-[#1c1917] text-stone-200 transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-auto flex flex-col">
        <div class="flex items-center justify-between px-5 py-5 border-b border-stone-800">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-600 text-white font-bold text-lg shadow-sm">K</span>
                <div>
                    <p class="font-semibold text-white leading-tight">KopiKita Ops</p>
                    <p class="text-xs text-stone-400">Sistem Manajemen Cafe</p>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-stone-400 hover:text-white p-1" aria-label="Tutup menu">✕</button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Utama</p>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">
                    <span>Dashboard</span>
                </a>
                @if(auth()->user()->employee)
                <a href="{{ route('attendance.checkin') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('attendance.checkin') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">
                    <span>Absen Foto & GPS</span>
                </a>
                @endif
            </div>

            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">SDM & Operasional</p>
                <a href="{{ route('schedules.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('schedules.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Jadwal Shift</a>
                @hasanyrole('owner|manager')
                <a href="{{ route('shifts.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('shifts.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Master Shift</a>
                <a href="{{ route('attendance.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('attendance.index') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Rekap & Verifikasi Absen</a>
                @endhasanyrole
                <a href="{{ route('leaves.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('leaves.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Perizinan & Cuti</a>
            </div>

            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Keuangan Karyawan</p>
                <a href="{{ route('cash-advances.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('cash-advances.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Kas Bon</a>
                <a href="{{ route('payroll.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('payroll.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Payroll & Slip Gaji</a>
                @role('owner')
                <a href="{{ route('salary-templates.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('salary-templates.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Template & Komponen Gaji</a>
                @endrole
            </div>

            @hasanyrole('owner|manager|finance')
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Stok & Supplier</p>
                <a href="{{ route('inventory.items.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('inventory.items.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Inventori & Stok</a>
                <a href="{{ route('inventory.opnames.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('inventory.opnames.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Stock Opname</a>
                <a href="{{ route('suppliers.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Supplier</a>
                <a href="{{ route('purchase-orders.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('purchase-orders.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Purchase Order</a>
                <a href="{{ route('invoices.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('invoices.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Nota & Invoice Supplier</a>
            </div>
            @endhasanyrole

            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pengembangan SDM</p>
                <a href="{{ route('kpi.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('kpi.index') || request()->routeIs('kpi.evaluate') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Penilaian KPI</a>
                @role('owner')
                <a href="{{ route('kpi.templates') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('kpi.templates*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Template & Grade KPI</a>
                @endrole
            </div>

            @hasanyrole('owner|manager')
            <div>
                <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Master Data & Sistem</p>
                @role('owner')
                <a href="{{ route('master.outlets.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('master.outlets.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Outlet & Radius GPS</a>
                <a href="{{ route('master.positions.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('master.positions.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Jabatan</a>
                @endrole
                <a href="{{ route('master.employees.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('master.employees.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Karyawan</a>
                @role('owner')
                <a href="{{ route('reports.audit') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-amber-600/20 text-amber-400 font-medium' : 'text-stone-300 hover:bg-stone-800' }}">Audit Log & Export</a>
                @endrole
            </div>
            @endhasanyrole
        </nav>

        <div class="p-4 border-t border-stone-800 text-xs">
            <p class="font-medium text-white truncate">{{ auth()->user()->name }}</p>
            <p class="text-stone-400 capitalize mb-3">{{ auth()->user()->getRoleNames()->first() ?? 'user' }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-stone-800 hover:bg-stone-700 text-stone-200 transition text-center">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main content --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-stone-200 px-4 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg border border-stone-200 text-stone-700 hover:bg-stone-100" aria-label="Buka menu">
                    ☰
                </button>
                <h1 class="text-lg font-semibold text-stone-900 truncate">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="flex items-center gap-3 text-xs text-stone-500">
                <span class="hidden sm:inline">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span>
                @if(auth()->user()->employee)
                <a href="{{ route('attendance.checkin') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-700 hover:bg-amber-800 text-white font-medium transition">
                    Absen Sekarang
                </a>
                @endif
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-medium mb-1">Periksa kembali input Anda:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@livewireScripts
@stack('scripts')
</body>
</html>
