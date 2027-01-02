@php
    $theme = $appSetting->theme_template ?? 'swiss_clinical';
    $isDark = in_array($theme, ['vision_ui', 'emerald_dark', 'royal_navy'], true);
@endphp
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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Work+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Default / Swiss Clinical */
        body {
            font-family: 'Work Sans', ui-sans-serif, system-ui, sans-serif;
            background-color: #F8FAFC;
            color: #0F172A;
            position: relative;
            overflow-x: hidden;
        }
        h1, h2 {
            font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif;
            letter-spacing: -0.02em;
        }
        .sc-login-card {
            position: relative;
            z-index: 10;
            background: #FFFFFF;
            border: 1px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 4px 20px -8px rgba(15, 23, 42, 0.08);
            animation: scFadeIn 280ms cubic-bezier(0.22, 1, 0.36, 1);
            transition: border-color 220ms ease, box-shadow 220ms ease;
        }
        .sc-login-card:hover {
            border-color: rgba(8, 145, 178, 0.42);
            box-shadow: 0 14px 32px -16px rgba(8, 145, 178, 0.28);
            background-image: radial-gradient(280px circle at var(--mx, 50%) var(--my, 50%), rgba(8, 145, 178, 0.08), transparent 70%);
        }
        .sc-login-input {
            background-color: #FFFFFF;
            border-color: #CBD5E1;
            color: #0F172A;
        }
        .sc-login-input::placeholder { color: #94A3B8; }
        .sc-login-input:focus {
            outline: none;
            border-color: #0891B2;
            box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.18);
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
        .sc-login-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 20px -6px rgba(8, 145, 178, 0.55); filter: brightness(1.05); }
        .sc-login-btn:hover::after { left: 140%; }
        .sc-login-btn:active { transform: scale(0.97); }
        .sc-ripple {
            position: absolute; border-radius: 9999px; transform: scale(0);
            background: rgba(255,255,255,0.42); animation: scRipple 460ms ease-out forwards; pointer-events: none;
        }
        .sc-logo-box {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
        }
        .sc-fallback-icon {
            background: linear-gradient(135deg, #0891B2 0%, #0E7490 100%);
        }
        .sc-title { color: #0F172A; }
        .sc-subtitle { color: #64748B; }
        .sc-label { color: #334155; }
        .sc-remember { color: #475569; }
        .sc-footer { color: #94A3B8; }
        .sc-alert {
            background: #FFF1F2;
            border: 1px solid #FECDD3;
            color: #BE123C;
        }

        /* =========================================================
           THEME: VISION UI PRO (Dark Cosmic Glassmorphism)
           ========================================================= */
        body[data-theme="vision_ui"] {
            font-family: 'Plus Jakarta Sans', 'Work Sans', ui-sans-serif, system-ui, sans-serif;
            background-color: #060B26;
            background-image:
                radial-gradient(620px circle at 12% 14%, rgba(0, 117, 255, 0.28), transparent 60%),
                radial-gradient(580px circle at 88% 85%, rgba(117, 81, 255, 0.24), transparent 60%),
                radial-gradient(460px circle at 52% 48%, rgba(44, 217, 255, 0.09), transparent 65%);
            color: #F8FAFC;
        }
        body[data-theme="vision_ui"] h1,
        body[data-theme="vision_ui"] h2 {
            font-family: 'Plus Jakarta Sans', 'Outfit', sans-serif;
        }
        body[data-theme="vision_ui"] .sc-login-card {
            background: linear-gradient(127.09deg, rgba(15, 21, 53, 0.86) 19.41%, rgba(10, 14, 35, 0.72) 76.65%);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            box-shadow: 0 24px 64px -20px rgba(0, 0, 0, 0.75), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }
        body[data-theme="vision_ui"] .sc-login-card:hover {
            border-color: rgba(44, 217, 255, 0.42);
            box-shadow: 0 28px 70px -18px rgba(0, 117, 255, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.14);
            background-image:
                radial-gradient(300px circle at var(--mx, 50%) var(--my, 50%), rgba(0, 117, 255, 0.18), transparent 70%),
                linear-gradient(127.09deg, rgba(15, 21, 53, 0.88) 19.41%, rgba(10, 14, 35, 0.74) 76.65%);
        }
        body[data-theme="vision_ui"] .sc-logo-box {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(44, 217, 255, 0.45);
            box-shadow: 0 8px 24px -6px rgba(0, 117, 255, 0.45);
        }
        body[data-theme="vision_ui"] .sc-fallback-icon {
            background: linear-gradient(135deg, #0075FF 0%, #2CD9FF 100%);
            box-shadow: 0 8px 24px -6px rgba(0, 117, 255, 0.65);
        }
        body[data-theme="vision_ui"] .sc-title { color: #FFFFFF; }
        body[data-theme="vision_ui"] .sc-subtitle { color: #A0AEC0; }
        body[data-theme="vision_ui"] .sc-label { color: #E2E8F0; }
        body[data-theme="vision_ui"] .sc-remember { color: #CBD5E1; }
        body[data-theme="vision_ui"] .sc-footer { color: #64748B; }
        body[data-theme="vision_ui"] .sc-login-input {
            background-color: rgba(15, 21, 53, 0.72);
            border-color: rgba(226, 232, 240, 0.18);
            color: #FFFFFF;
        }
        body[data-theme="vision_ui"] .sc-login-input::placeholder { color: #64748B; }
        body[data-theme="vision_ui"] .sc-login-input:focus {
            border-color: #2CD9FF;
            background-color: rgba(15, 21, 53, 0.92);
            box-shadow: 0 0 0 3px rgba(0, 117, 255, 0.28);
        }
        body[data-theme="vision_ui"] .sc-login-btn {
            background-image: linear-gradient(135deg, #0075FF 0%, #2CD9FF 100%);
            box-shadow: 0 8px 24px -6px rgba(0, 117, 255, 0.6);
        }
        body[data-theme="vision_ui"] .sc-login-btn:hover {
            box-shadow: 0 12px 28px -6px rgba(44, 217, 255, 0.65);
        }
        body[data-theme="vision_ui"] .sc-alert {
            background: rgba(225, 29, 72, 0.16);
            border: 1px solid rgba(251, 113, 133, 0.35);
            color: #FDA4AF;
        }

        /* =========================================================
           THEME: EMERALD DARK
           ========================================================= */
        body[data-theme="emerald_dark"] {
            background-color: #09111A;
            background-image:
                radial-gradient(560px circle at 15% 15%, rgba(16, 185, 129, 0.22), transparent 60%),
                radial-gradient(520px circle at 85% 85%, rgba(6, 95, 70, 0.24), transparent 60%);
            color: #F8FAFC;
        }
        body[data-theme="emerald_dark"] .sc-login-card {
            background: rgba(15, 23, 42, 0.88);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(16, 185, 129, 0.22);
            box-shadow: 0 24px 56px -20px rgba(0, 0, 0, 0.7);
        }
        body[data-theme="emerald_dark"] .sc-login-card:hover {
            border-color: rgba(16, 185, 129, 0.45);
            box-shadow: 0 24px 60px -18px rgba(16, 185, 129, 0.25);
            background-image: radial-gradient(280px circle at var(--mx, 50%) var(--my, 50%), rgba(16, 185, 129, 0.14), transparent 70%);
        }
        body[data-theme="emerald_dark"] .sc-logo-box { background: #FFFFFF; border-color: rgba(16, 185, 129, 0.35); }
        body[data-theme="emerald_dark"] .sc-fallback-icon { background: linear-gradient(135deg, #10B981 0%, #059669 100%); }
        body[data-theme="emerald_dark"] .sc-title { color: #FFFFFF; }
        body[data-theme="emerald_dark"] .sc-subtitle { color: #94A3B8; }
        body[data-theme="emerald_dark"] .sc-label { color: #E2E8F0; }
        body[data-theme="emerald_dark"] .sc-remember { color: #CBD5E1; }
        body[data-theme="emerald_dark"] .sc-footer { color: #64748B; }
        body[data-theme="emerald_dark"] .sc-login-input {
            background-color: rgba(15, 23, 42, 0.8);
            border-color: rgba(148, 163, 184, 0.25);
            color: #FFFFFF;
        }
        body[data-theme="emerald_dark"] .sc-login-input:focus {
            border-color: #10B981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.22);
        }
        body[data-theme="emerald_dark"] .sc-login-btn {
            background-image: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }
        body[data-theme="emerald_dark"] .sc-login-btn:hover {
            box-shadow: 0 10px 24px -6px rgba(16, 185, 129, 0.5);
        }
        body[data-theme="emerald_dark"] .sc-alert {
            background: rgba(225, 29, 72, 0.16);
            border: 1px solid rgba(251, 113, 133, 0.35);
            color: #FDA4AF;
        }

        /* =========================================================
           THEME: ROYAL NAVY
           ========================================================= */
        body[data-theme="royal_navy"] {
            background-color: #0B1530;
            background-image:
                radial-gradient(560px circle at 18% 18%, rgba(37, 99, 235, 0.28), transparent 60%),
                radial-gradient(520px circle at 85% 85%, rgba(79, 70, 229, 0.22), transparent 60%);
            color: #F8FAFC;
        }
        body[data-theme="royal_navy"] .sc-login-card {
            background: rgba(16, 30, 66, 0.88);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(96, 165, 250, 0.22);
            box-shadow: 0 24px 56px -20px rgba(0, 0, 0, 0.7);
        }
        body[data-theme="royal_navy"] .sc-login-card:hover {
            border-color: rgba(96, 165, 250, 0.45);
            box-shadow: 0 24px 60px -18px rgba(37, 99, 235, 0.32);
            background-image: radial-gradient(280px circle at var(--mx, 50%) var(--my, 50%), rgba(59, 130, 246, 0.16), transparent 70%);
        }
        body[data-theme="royal_navy"] .sc-logo-box { background: #FFFFFF; border-color: rgba(96, 165, 250, 0.35); }
        body[data-theme="royal_navy"] .sc-fallback-icon { background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); }
        body[data-theme="royal_navy"] .sc-title { color: #FFFFFF; }
        body[data-theme="royal_navy"] .sc-subtitle { color: #94A3B8; }
        body[data-theme="royal_navy"] .sc-label { color: #E2E8F0; }
        body[data-theme="royal_navy"] .sc-remember { color: #CBD5E1; }
        body[data-theme="royal_navy"] .sc-footer { color: #64748B; }
        body[data-theme="royal_navy"] .sc-login-input {
            background-color: rgba(11, 21, 48, 0.8);
            border-color: rgba(148, 163, 184, 0.25);
            color: #FFFFFF;
        }
        body[data-theme="royal_navy"] .sc-login-input:focus {
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
        }
        body[data-theme="royal_navy"] .sc-login-btn {
            background-image: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        }
        body[data-theme="royal_navy"] .sc-login-btn:hover {
            box-shadow: 0 10px 24px -6px rgba(37, 99, 235, 0.55);
        }
        body[data-theme="royal_navy"] .sc-alert {
            background: rgba(225, 29, 72, 0.16);
            border: 1px solid rgba(251, 113, 133, 0.35);
            color: #FDA4AF;
        }

        /* =========================================================
           THEME: CLINICAL LIGHT
           ========================================================= */
        body[data-theme="clinical_light"] {
            background-color: #F1F5F9;
        }
        body[data-theme="clinical_light"] .sc-fallback-icon {
            background: linear-gradient(135deg, #0D9488 0%, #0F766E 100%);
        }
        body[data-theme="clinical_light"] .sc-login-btn {
            background-image: linear-gradient(135deg, #0D9488 0%, #0F766E 100%);
        }
        body[data-theme="clinical_light"] .sc-login-input:focus {
            border-color: #0D9488;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.18);
        }

        @keyframes scRipple { to { transform: scale(3.2); opacity: 0; } }
        @keyframes scFadeIn { from { opacity: 0.45; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body data-theme="{{ $theme }}" class="min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md relative z-10">
        <div id="login-card" class="sc-login-card rounded-2xl p-7 sm:p-9">
            <div class="text-center mb-7">
                @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
                    <img src="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}"
                         alt="Logo {{ $appSetting->pharmacy_name ?? 'Apotek' }}"
                         class="sc-logo-box w-16 h-16 rounded-2xl object-contain mx-auto mb-4 p-1.5 shadow-xs">
                @else
                    <div class="sc-fallback-icon w-14 h-14 rounded-2xl text-white font-extrabold text-2xl flex items-center justify-center mx-auto mb-4 shadow-xs" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </div>
                @endif
                <h1 class="sc-title text-2xl font-bold">{{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}</h1>
                <p class="sc-subtitle text-sm mt-1">Masuk ke sistem manajemen &amp; kasir apotek</p>
            </div>

            @if(session('success'))
                <div role="status" class="mb-5 p-3.5 rounded-xl text-xs font-semibold {{ $isDark ? 'bg-emerald-500/15 border border-emerald-400/35 text-emerald-300' : 'bg-emerald-50 border border-emerald-200 text-emerald-700' }}">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div role="alert" class="sc-alert mb-5 p-3.5 rounded-xl text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('recovery_error'))
                <div role="alert" class="sc-alert mb-5 p-3.5 rounded-xl text-xs font-semibold">
                    {{ session('recovery_error') }}
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="sc-alert mb-5 p-3.5 rounded-xl text-xs">
                    <ul class="list-disc pl-4 space-y-1">
                        <?php foreach ($errors->all() as $err): ?>
                            <li>{{ $err }}</li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            @endif

            @php
                $showRecovery = session()->has('recovery_error') || old('recovery_username') || old('recovery_email') || $errors->has('recovery_username') || $errors->has('recovery_email') || $errors->has('new_password');
            @endphp

            <form id="login-form" action="/login" method="POST" class="space-y-4 {{ $showRecovery ? 'hidden' : '' }}">
                @csrf
                <div>
                    <label for="username" class="sc-label block text-xs font-semibold mb-1.5">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username"
                           placeholder="Masukkan username"
                           class="sc-login-input w-full rounded-xl border px-3.5 py-2.5 text-sm transition">
                </div>
                <div>
                    <label for="password" class="sc-label block text-xs font-semibold mb-1.5">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           placeholder="Masukkan password"
                           class="sc-login-input w-full rounded-xl border px-3.5 py-2.5 text-sm transition">
                </div>
                <div class="flex items-center justify-between pt-0.5">
                    <label class="sc-remember flex items-center gap-2 text-xs cursor-pointer select-none">
                        <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 {{ $theme === 'vision_ui' ? 'accent-[#0075FF]' : ($theme === 'emerald_dark' ? 'accent-[#10B981]' : ($theme === 'royal_navy' ? 'accent-[#2563EB]' : 'accent-[#0891B2]')) }}">
                        <span>Ingat sesi saya</span>
                    </label>
                    <button type="button" onclick="toggleRecoveryMode(true)" class="text-xs font-semibold {{ $isDark ? 'text-cyan-300 hover:text-cyan-200' : 'text-[#0891B2] hover:underline' }} cursor-pointer">
                        Lupa password?
                    </button>
                </div>
                <button type="submit"
                        id="login-btn" class="sc-login-btn w-full py-2.5 rounded-xl text-white text-sm font-semibold shadow-xs cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0075FF]">
                    Masuk
                </button>
            </form>

            <!-- Form Recovery Akun menggunakan Email Recovery -->
            <form id="recovery-form" action="{{ route('password.recover') }}" method="POST" class="space-y-3.5 {{ $showRecovery ? '' : 'hidden' }}">
                @csrf
                <div class="p-3 rounded-xl text-xs {{ $isDark ? 'bg-blue-500/10 border border-cyan-400/25 text-slate-300' : 'bg-cyan-50 border border-cyan-200 text-slate-600' }}">
                    Masukkan <strong>Username</strong> dan <strong>Email Recovery</strong> yang terdaftar pada menu <em>Setting &amp; Akun</em> untuk mereset password Anda.
                </div>
                <div>
                    <label for="recovery_username" class="sc-label block text-xs font-semibold mb-1.5">Username</label>
                    <input id="recovery_username" type="text" name="recovery_username" value="{{ old('recovery_username') }}" required
                           placeholder="Masukkan username akun"
                           class="sc-login-input w-full rounded-xl border px-3.5 py-2.5 text-sm transition">
                </div>
                <div>
                    <label for="recovery_email" class="sc-label block text-xs font-semibold mb-1.5">Email Recovery</label>
                    <input id="recovery_email" type="email" name="recovery_email" value="{{ old('recovery_email') }}" required
                           placeholder="email.recovery@domain.com"
                           class="sc-login-input w-full rounded-xl border px-3.5 py-2.5 text-sm transition">
                </div>
                <div>
                    <label for="new_password" class="sc-label block text-xs font-semibold mb-1.5">Password Baru</label>
                    <input id="new_password" type="password" name="new_password" required minlength="6" autocomplete="new-password"
                           placeholder="Minimal 6 karakter"
                           class="sc-login-input w-full rounded-xl border px-3.5 py-2.5 text-sm transition">
                </div>
                <div>
                    <label for="new_password_confirmation" class="sc-label block text-xs font-semibold mb-1.5">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" type="password" name="new_password_confirmation" required minlength="6" autocomplete="new-password"
                           placeholder="Ulangi password baru"
                           class="sc-login-input w-full rounded-xl border px-3.5 py-2.5 text-sm transition">
                </div>
                <button type="submit"
                        class="sc-login-btn w-full py-2.5 rounded-xl text-white text-sm font-semibold shadow-xs cursor-pointer">
                    Reset Password
                </button>
                <div class="text-center pt-1">
                    <button type="button" onclick="toggleRecoveryMode(false)" class="text-xs font-semibold {{ $isDark ? 'text-slate-300 hover:text-white' : 'text-slate-600 hover:text-slate-900' }} cursor-pointer">
                        &larr; Kembali ke Login
                    </button>
                </div>
            </form>
        </div>
        <p class="sc-footer text-center text-[11px] mt-4">
            &copy; {{ date('Y') }} {{ $appSetting->pharmacy_name ?? 'Sistem Apotek' }}
        </p>
    </div>
<script>
function toggleRecoveryMode(showRecovery) {
    const loginForm = document.getElementById('login-form');
    const recForm = document.getElementById('recovery-form');
    if (loginForm && recForm) {
        loginForm.classList.toggle('hidden', showRecovery);
        recForm.classList.toggle('hidden', !showRecovery);
    }
}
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
