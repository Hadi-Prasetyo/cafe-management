<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#faf8f5] text-stone-800 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md space-y-6">
        <div class="text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-700 text-white font-bold text-xl shadow-sm">
                K
            </div>
            <h1 class="mt-4 text-2xl font-bold text-stone-900">KopiKita HR & Ops</h1>
            <p class="mt-1 text-sm text-stone-500">Sistem Manajemen Operasional & SDM Cafe</p>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-6 sm:p-8">
            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-stone-700 mb-1">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-stone-700 mb-1">Kata Sandi</label>
                    <input id="password" type="password" name="password" required
                           class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                </div>

                <label class="flex items-center gap-2 text-sm text-stone-600">
                    <input type="checkbox" name="remember" class="rounded border-stone-300 text-amber-700">
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-medium text-sm transition shadow-sm">
                    Masuk ke Sistem
                </button>
            </form>

            @if(app()->environment('local'))
            <div class="mt-6 pt-5 border-t border-stone-100">
                <p class="text-xs font-medium text-stone-500 mb-2">Akun Demo (kata sandi: <code class="bg-stone-100 px-1.5 py-0.5 rounded">password</code>):</p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    @foreach([
                        ['Owner', 'owner@kopikita.id'],
                        ['Manager', 'manager@kopikita.id'],
                        ['Keuangan', 'keuangan@kopikita.id'],
                        ['Barista', 'barista@kopikita.id'],
                    ] as [$role, $mail])
                    <button type="button"
                            onclick="document.getElementById('email').value='{{ $mail }}';document.getElementById('password').value='password';"
                            class="text-left px-2.5 py-1.5 rounded-lg border border-stone-200 hover:border-amber-500 hover:bg-amber-50 transition">
                        <span class="font-semibold text-stone-800 block">{{ $role }}</span>
                        <span class="text-stone-500 truncate block">{{ $mail }}</span>
                    </button>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</body>
</html>
