<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}</title>
    @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
        <link rel="icon" type="image/png" href="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}">
        <link rel="apple-touch-icon" href="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230891B2'/%3E%3Cpath d='M32 16v32M16 32h32' stroke='%23ffffff' stroke-width='8' stroke-linecap='round'/%3E%3C/svg%3E">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Work+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Work Sans', ui-sans-serif, system-ui, sans-serif; background-color: #F8FAFC; }
        h1, h2 { font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif; letter-spacing: -0.02em; }
        .sc-login-card {
            animation: scFadeIn 260ms cubic-bezier(0.22, 1, 0.36, 1);
            transition: border-color 220ms ease, box-shadow 220ms ease;
        }
        .sc-login-card:hover {
            border-color: rgba(8, 145, 178, 0.42);
            box-shadow: 0 14px 32px -16px rgba(8, 145, 178, 0.28);
            background-image: radial-gradient(280px circle at var(--mx, 50%) var(--my, 50%), rgba(8, 145, 178, 0.08), transparent 70%);
        }
        .sc-login-btn {
            position: relative;
            overflow: hidden;
            background-image: linear-gradient(135deg, #0891B2 0%, #0E7490 100%);
            transition: transform 140ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 200ms ease, filter 200ms ease;
        }
        .sc-login-btn::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 80%;
            height: 100%;
            background: linear-gradient(110deg, transparent 20%, rgba(255,255,255,0.32) 50%, transparent 80%);
            transition: left 480ms cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        .sc-login-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 20px -6px rgba(8, 145, 178, 0.55); filter: brightness(1.04); }
        .sc-login-btn:hover::after { left: 140%; }
        .sc-login-btn:active { transform: scale(0.97); }
        .sc-ripple {
            position: absolute; border-radius: 9999px; transform: scale(0);
            background: rgba(255,255,255,0.42); animation: scRipple 460ms ease-out forwards; pointer-events: none;
        }
        @keyframes scRipple { to { transform: scale(3.2); opacity: 0; } }
        @keyframes scFadeIn { from { opacity: 0.45; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md">
        <div id="login-card" class="sc-login-card bg-white rounded-2xl border border-slate-200/90 shadow-sm p-7 sm:p-9">
            <div class="text-center mb-7">
                @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
                    <img src="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}"
                         alt="Logo {{ $appSetting->pharmacy_name ?? 'Apotek' }}"
                         class="w-16 h-16 rounded-2xl object-contain mx-auto mb-4 bg-white border border-slate-200 p-1.5 shadow-xs">
                @else
                    <div class="w-14 h-14 rounded-2xl bg-[#0891B2] text-white font-extrabold text-2xl flex items-center justify-center mx-auto mb-4 shadow-xs" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                @endif
                <h1 class="text-2xl font-bold text-slate-900">{{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}</h1>
                <p class="text-sm text-slate-500 mt-1">Masuk ke sistem manajemen &amp; kasir apotek</p>
            </div>

            @if(session('error'))
                <div role="alert" class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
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
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                           placeholder="nama@apotek.com"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:border-[#0891B2] focus:ring-3 focus:ring-cyan-500/20">
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           placeholder="Masukkan password"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:border-[#0891B2] focus:ring-3 focus:ring-cyan-500/20">
                </div>
                <div class="flex items-center justify-between pt-0.5">
                    <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 accent-[#0891B2]">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>
                <button type="submit"
                        id="login-btn" class="sc-login-btn w-full py-2.5 rounded-xl bg-[#0891B2] text-white text-sm font-semibold shadow-xs cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0891B2]">
                    Masuk
                </button>
            </form>
        </div>
        <p class="text-center text-[11px] text-slate-400 mt-4">
            &copy; {{ date('Y') }} {{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}
        </p>
    </div>
<script>
(function () {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const card = document.getElementById('login-card');
    if (card) {
        card.addEventListener('pointermove', function (e) {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        }, { passive: true });
    }
    const btn = document.getElementById('login-btn');
    if (btn) {
        btn.addEventListener('click', function (e) {
            const r = btn.getBoundingClientRect();
            const span = document.createElement('span');
            const size = Math.max(r.width, r.height);
            span.className = 'sc-ripple';
            span.style.width = span.style.height = size + 'px';
            span.style.left = (e.clientX - r.left - size / 2) + 'px';
            span.style.top = (e.clientY - r.top - size / 2) + 'px';
            btn.appendChild(span);
            setTimeout(function () { span.remove(); }, 480);
        });
    }
})();
</script>
</body>
</html>
