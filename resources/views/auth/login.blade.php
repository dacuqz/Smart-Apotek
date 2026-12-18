<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 p-6 sm:p-8">
        <div class="text-center mb-6">
            @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
                <img src="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}"
                     alt="Logo" class="w-16 h-16 rounded-xl object-contain mx-auto mb-3 shadow bg-white border border-slate-200 p-1">
            @else
                <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white font-extrabold text-xl flex items-center justify-center mx-auto mb-3 shadow">
                    +
                </div>
            @endif
            <h1 class="text-xl font-bold text-slate-800">{{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}</h1>
            <p class="text-xs text-slate-500 mt-1">Silakan masuk menggunakan akun Anda</p>
        </div>

        @if(session('error'))
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                <ul class="list-disc pl-4 space-y-1">
                    <?php foreach ($errors->all() as $err): ?>
                        <li>{{ $err }}</li>
                    <?php endforeach; ?>
                </ul>
            </div>
        @endif

        <form action="/login" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="email@apotek.com" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
                <span>Ingat saya</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                Masuk
            </button>
        </form>
    </div>
</body>
</html>
