<?php
$u = auth()->user();
$activeTheme = $appSetting->theme_template ?? 'emerald_dark';

$themes = [
    'emerald_dark' => [
        'body'           => 'text-slate-800',
        'sidebar'        => 'bg-[#063b36] text-slate-200 border-r border-emerald-950',
        'sidebar_border' => 'border-white/10',
        'logo_bg'        => 'bg-emerald-500 text-white',
        'brand_title'    => 'text-white',
        'brand_sub'      => 'text-emerald-200/70',
        'nav_active'     => 'bg-emerald-500 text-white shadow-sm',
        'nav_idle'       => 'text-slate-200 hover:bg-white/10',
        'user_box'       => 'bg-white/5 border-white/10',
        'user_name'      => 'text-white',
        'user_role'      => 'text-emerald-300',
        'logout_btn'     => 'bg-emerald-500 hover:bg-emerald-600 text-white',
        'topbar'         => 'bg-[#084741] text-white border-b border-white/10',
        'topbar_accent'  => 'text-emerald-300',
        'clock_badge'    => 'bg-white/10 text-white',
        'avatar_bg'      => 'bg-amber-400 text-slate-900',
        'btn_bg'         => '#10b981',
        'btn_hover'      => '#059669',
        'accent_hex'     => '#0f766e',
    ],
    'clinical_light' => [
        'body'           => 'text-slate-800',
        'sidebar'        => 'bg-[#f4faff] text-slate-700 border-r border-sky-200',
        'sidebar_border' => 'border-sky-100',
        'logo_bg'        => 'bg-sky-600 text-white',
        'brand_title'    => 'text-sky-950',
        'brand_sub'      => 'text-sky-600/80',
        'nav_active'     => 'bg-sky-600 text-white shadow-sm',
        'nav_idle'       => 'text-slate-700 hover:bg-sky-100 hover:text-sky-800',
        'user_box'       => 'bg-sky-50 border-sky-200',
        'user_name'      => 'text-sky-950',
        'user_role'      => 'text-sky-600',
        'logout_btn'     => 'bg-rose-600 hover:bg-rose-700 text-white',
        'topbar'         => 'bg-[#f4faff] text-sky-950 border-b border-sky-200',
        'topbar_accent'  => 'text-sky-600',
        'clock_badge'    => 'bg-sky-100 text-sky-800',
        'avatar_bg'      => 'bg-sky-600 text-white',
        'btn_bg'         => '#0284c7',
        'btn_hover'      => '#0369a1',
        'accent_hex'     => '#0284c7',
    ],
    'royal_navy' => [
        'body'           => 'text-slate-800',
        'sidebar'        => 'bg-[#172554] text-slate-200 border-r border-blue-950',
        'sidebar_border' => 'border-white/10',
        'logo_bg'        => 'bg-amber-400 text-slate-950',
        'brand_title'    => 'text-white',
        'brand_sub'      => 'text-amber-300/90',
        'nav_active'     => 'bg-amber-400 text-slate-950 font-bold shadow-sm',
        'nav_idle'       => 'text-blue-100 hover:bg-white/10 hover:text-white',
        'user_box'       => 'bg-white/10 border-white/10',
        'user_name'      => 'text-white',
        'user_role'      => 'text-amber-300',
        'logout_btn'     => 'bg-amber-400 hover:bg-amber-500 text-slate-950',
        'topbar'         => 'bg-[#1e3a8a] text-white border-b border-blue-900',
        'topbar_accent'  => 'text-amber-300',
        'clock_badge'    => 'bg-white/15 text-amber-100',
        'avatar_bg'      => 'bg-amber-400 text-slate-950',
        'btn_bg'         => '#1d4ed8',
        'btn_hover'      => '#1e40af',
        'accent_hex'     => '#1d4ed8',
    ],
];

$t = $themes[$activeTheme] ?? $themes['emerald_dark'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Apotek') - {{ $appSetting->pharmacy_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { --primary-color: {{ $t['accent_hex'] }}; }
        .bg-primary { background-color: var(--primary-color); }
        .text-primary { color: var(--primary-color); }
        .btn-primary { background-color: {{ $t['btn_bg'] }}; color: #fff; }
        .btn-primary:hover { background-color: {{ $t['btn_hover'] }}; }

        /* === TEMA 1: EMERALD MODERN (Nuansa Mint & Zamrud Lembut) === */
        body[data-theme="emerald_dark"] {
            background-color: #e3f3ee !important;
        }
        body[data-theme="emerald_dark"] main .bg-white,
        body[data-theme="emerald_dark"] main .grid-stack-item-content {
            background-color: #f4fbf9 !important;
            border-color: #c5e6dc !important;
        }
        body[data-theme="emerald_dark"] main .bg-slate-50,
        body[data-theme="emerald_dark"] main .bg-slate-50\/70,
        body[data-theme="emerald_dark"] main .bg-slate-50\/40,
        body[data-theme="emerald_dark"] main .bg-slate-100 {
            background-color: #e7f6f1 !important;
        }
        body[data-theme="emerald_dark"] main .border-slate-100,
        body[data-theme="emerald_dark"] main .border-slate-200,
        body[data-theme="emerald_dark"] main .border-slate-200\/80,
        body[data-theme="emerald_dark"] main .border-slate-300 {
            border-color: #c5e6dc !important;
        }
        body[data-theme="emerald_dark"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-theme="emerald_dark"] main select,
        body[data-theme="emerald_dark"] main textarea {
            background-color: #fbfefd !important;
            border-color: #aed9cc !important;
        }

        /* === TEMA 2: CLINICAL LIGHT (Nuansa Biru Medis Cerah) === */
        body[data-theme="clinical_light"] {
            background-color: #e6f2fc !important;
        }
        body[data-theme="clinical_light"] main .bg-white,
        body[data-theme="clinical_light"] main .grid-stack-item-content {
            background-color: #f6fbff !important;
            border-color: #c7e2f7 !important;
        }
        body[data-theme="clinical_light"] main .bg-slate-50,
        body[data-theme="clinical_light"] main .bg-slate-50\/70,
        body[data-theme="clinical_light"] main .bg-slate-50\/40,
        body[data-theme="clinical_light"] main .bg-slate-100 {
            background-color: #eaf4fd !important;
        }
        body[data-theme="clinical_light"] main .border-slate-100,
        body[data-theme="clinical_light"] main .border-slate-200,
        body[data-theme="clinical_light"] main .border-slate-200\/80,
        body[data-theme="clinical_light"] main .border-slate-300 {
            border-color: #c7e2f7 !important;
        }
        body[data-theme="clinical_light"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-theme="clinical_light"] main select,
        body[data-theme="clinical_light"] main textarea {
            background-color: #ffffff !important;
            border-color: #b1d6f4 !important;
        }

        /* === TEMA 3: ROYAL NAVY (Navy Elegan & Konten Biru Terang Bersih) === */
        body[data-theme="royal_navy"] {
            background-color: #e4eaf6 !important;
        }
        body[data-theme="royal_navy"] main .bg-white,
        body[data-theme="royal_navy"] main .grid-stack-item-content {
            background-color: #f7f9fe !important;
            border-color: #cbd5ee !important;
        }
        body[data-theme="royal_navy"] main .bg-slate-50,
        body[data-theme="royal_navy"] main .bg-slate-50\/70,
        body[data-theme="royal_navy"] main .bg-slate-50\/40,
        body[data-theme="royal_navy"] main .bg-slate-100 {
            background-color: #edf1fa !important;
        }
        body[data-theme="royal_navy"] main .border-slate-100,
        body[data-theme="royal_navy"] main .border-slate-200,
        body[data-theme="royal_navy"] main .border-slate-200\/80,
        body[data-theme="royal_navy"] main .border-slate-300 {
            border-color: #cbd5ee !important;
        }
        body[data-theme="royal_navy"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-theme="royal_navy"] main select,
        body[data-theme="royal_navy"] main textarea {
            background-color: #ffffff !important;
            border-color: #b6c4e6 !important;
        }

        /* === MODE CETAK === */
        @media print {
            .no-print { display: none !important; }
            body, main, main .bg-white, main .grid-stack-item-content {
                background: #ffffff !important;
                color: #000000 !important;
                border-color: #cccccc !important;
            }
        }
    </style>
</head>
<body data-theme="{{ $activeTheme }}" class="{{ $t['body'] }} antialiased">
<div class="min-h-screen flex flex-col md:flex-row">
    <!-- Sidebar -->
    <aside id="app-sidebar" class="no-print w-full md:w-64 {{ $t['sidebar'] }} flex flex-col justify-between shrink-0">
        <div>
            <div class="px-5 py-4 border-b {{ $t['sidebar_border'] }} flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg {{ $t['logo_bg'] }} flex items-center justify-center font-extrabold shadow">
                        +
                    </div>
                    <div>
                        <h1 class="font-bold text-sm {{ $t['brand_title'] }} leading-tight">{{ $appSetting->pharmacy_name }}</h1>
                        <p class="text-[11px] {{ $t['brand_sub'] }}">Sistem Apotek</p>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('sidebar-nav').classList.toggle('hidden')" class="md:hidden text-xs px-2 py-1 rounded border {{ $t['sidebar_border'] }}">Menu</button>
            </div>

            <nav id="sidebar-nav" class="p-3 space-y-1 text-sm hidden md:block">
                <?php if ($u->hasPermission('dashboard')): ?>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('dashboard') ? $t['nav_active'] : $t['nav_idle'] }}">Dashboard</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('pos')): ?>
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('pos.*') ? $t['nav_active'] : $t['nav_idle'] }}">Point of Sales</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('reports')): ?>
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('reports.*') ? $t['nav_active'] : $t['nav_idle'] }}">Laporan Penjualan</a>
                <?php endif; ?>
                <a href="{{ route('ai-assistant.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('ai-assistant.*') ? $t['nav_active'] : $t['nav_idle'] }}">MIRA</a>
                <?php if ($u->hasPermission('drugs_view')): ?>
                    <a href="{{ route('drugs.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('drugs.*') ? $t['nav_active'] : $t['nav_idle'] }}">Master Obat &amp; Batch</a>
                    <a href="{{ route('drug-categories.index') }}" class="flex items-center gap-2.5 pl-8 pr-3.5 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('drug-categories.*') ? $t['nav_active'] : $t['nav_idle'] }}">&rsaquo; Kategori Obat</a>
                    <a href="{{ route('drug-units.index') }}" class="flex items-center gap-2.5 pl-8 pr-3.5 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('drug-units.*') ? $t['nav_active'] : $t['nav_idle'] }}">&rsaquo; Satuan Obat</a>
                    <a href="{{ route('stock-cards.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('stock-cards.*') ? $t['nav_active'] : $t['nav_idle'] }}">Kartu Stok</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('patients')): ?>
                    <a href="{{ route('patients.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('patients.*') ? $t['nav_active'] : $t['nav_idle'] }}">Data Pasien</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('receivables')): ?>
                    <a href="{{ route('receivables.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('receivables.*') ? $t['nav_active'] : $t['nav_idle'] }}">Tagihan BPJS &amp; Klinik</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('purchases')): ?>
                    <a href="{{ route('purchases.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('purchases.*') ? $t['nav_active'] : $t['nav_idle'] }}">Pemesanan (PO)</a>
                    <a href="{{ route('suppliers.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('suppliers.*') ? $t['nav_active'] : $t['nav_idle'] }}">Distributor</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('opnames')): ?>
                    <a href="{{ route('opnames.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('opnames.*') ? $t['nav_active'] : $t['nav_idle'] }}">Stock Opname</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('expenses')): ?>
                    <a href="{{ route('expenses.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('expenses.*') ? $t['nav_active'] : $t['nav_idle'] }}">Pengeluaran Apotek</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('cashflows')): ?>
                    <a href="{{ route('cashflows.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('cashflows.*') ? $t['nav_active'] : $t['nav_idle'] }}">Neraca &amp; Arus Kas</a>
                <?php endif; ?>
                <?php if ($u->hasPermission('settings')): ?>
                    <a href="{{ route('settings.edit') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('settings.*') ? $t['nav_active'] : $t['nav_idle'] }}">Setting &amp; Akun</a>
                <?php endif; ?>
                <a href="{{ route('app.download') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('app.download') ? $t['nav_active'] : $t['nav_idle'] }}">Download APK Android</a>
                <?php if (strtolower($u->role ?? '') === 'admin'): ?>
                    <a href="{{ route('drugs.import.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('drugs.import.*') ? $t['nav_active'] : $t['nav_idle'] }}">Import Database Obat</a>
                <?php endif; ?>
                <?php if (strtolower($u->role ?? '') === 'admin'): ?>
                    <a href="{{ route('drugs.reset.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('drugs.reset.*') ? 'bg-red-600 text-white' : 'text-red-200 hover:bg-red-500/20 hover:text-white' }}">Reset Database Obat</a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="p-3 m-3 rounded-xl border {{ $t['user_box'] }}">
            <p class="text-xs font-bold {{ $t['user_name'] }} truncate">{{ $u->name }}</p>
            <p class="text-[11px] uppercase {{ $t['user_role'] }} font-semibold mb-2.5">{{ $u->role }}</p>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2 rounded-lg {{ $t['logout_btn'] }} text-xs font-bold transition">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Area Kanan: Topbar + Konten -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print {{ $t['topbar'] }} px-5 py-3 flex items-center justify-between">
            <div class="font-semibold text-sm">
                Selamat datang, <span class="{{ $t['topbar_accent'] }} font-bold">{{ $u->name }}</span>!
            </div>
            <div class="hidden sm:block px-3 py-1 rounded-full {{ $t['clock_badge'] }} text-xs font-mono" id="live-clock">
                {{ now()->format('d/m/Y H:i:s') }}
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-bold leading-tight">{{ $u->name }}</div>
                    <div class="text-[10px] uppercase {{ $t['topbar_accent'] }} font-semibold">{{ $u->role }}</div>
                </div>
                <div class="w-8 h-8 rounded-full {{ $t['avatar_bg'] }} font-extrabold text-xs flex items-center justify-center uppercase">
                    {{ substr($u->name, 0, 2) }}
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6">
            @if(session('success'))
                <div class="no-print mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="no-print mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="no-print mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                    <ul class="list-disc pl-5">
                        <?php foreach ($errors->all() as $error): ?>
                            <li>{{ $error }}</li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<script>
setInterval(function () {
    const el = document.getElementById('live-clock');
    if (!el) return;
    const now = new Date();
    el.innerText = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' })
        + ' • ' + now.toLocaleTimeString('id-ID', { hour12: false });
}, 1000);
</script>

@if(!request()->routeIs('ai-assistant.*'))
<style>
    @keyframes mira-f-float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
    @keyframes mira-f-blink { 0%,92%,100% { transform: scaleY(1); } 95% { transform: scaleY(0.1); } }
    @keyframes mira-f-talk { 0%,100% { transform: scaleY(1); } 50% { transform: scaleY(0.55); } }
    @keyframes mira-f-think { 0%,100% { transform: rotate(0deg); } 25% { transform: rotate(-8deg); } 75% { transform: rotate(8deg); } }
    .mira-fab { animation: mira-f-float 3s ease-in-out infinite; }
    .mira-fab .mira-f-eye { animation: mira-f-blink 4s infinite; transform-origin: center; }
    .mira-fab.is-thinking { animation: mira-f-think 0.6s ease-in-out infinite; }
    .mira-fab.is-thinking .mira-f-mouth { animation: mira-f-talk 0.5s ease-in-out infinite; }
    .mira-fab.is-talking .mira-f-mouth { animation: mira-f-talk 0.35s ease-in-out infinite; }
</style>

<div id="mira-widget" class="no-print fixed bottom-5 right-5 z-50 flex flex-col items-end gap-3">
    <!-- Chat Panel -->
    <div id="mira-panel" class="hidden w-[340px] max-w-[90vw] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden" style="height: 460px;">
        <div class="bg-emerald-600 text-white px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="font-bold text-sm">MIRA</span>
                <span class="text-[10px] opacity-80">Maranatha Information &amp; Retail Assistant</span>
            </div>
            <button type="button" id="mira-close" class="text-white/80 hover:text-white text-lg leading-none">&times;</button>
        </div>
        <div id="mira-log" class="flex-1 overflow-y-auto p-3 space-y-2.5 bg-slate-50">
            <div class="text-center text-slate-400 text-xs py-6" id="mira-empty">
                Halo! Saya MIRA. Ada yang bisa dibantu?
            </div>
        </div>
        <form id="mira-form" class="border-t border-slate-200 p-2.5 flex gap-2 bg-white">
            <input type="text" id="mira-input" required placeholder="Tulis pertanyaan..." autocomplete="off"
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" id="mira-send" class="btn-primary px-4 py-2 rounded-lg text-sm font-bold">Kirim</button>
        </form>
    </div>

    <!-- Floating Mascot Button -->
    <button type="button" id="mira-toggle" title="Tanya MIRA"
            class="mira-fab w-16 h-16 rounded-full bg-emerald-500 hover:bg-emerald-600 shadow-xl flex items-center justify-center transition">
        <svg id="mira-fab-svg" class="w-14 h-14" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="miraFabGrad" cx="35%" cy="30%" r="75%">
                    <stop offset="0%" stop-color="#6ee7b7"/>
                    <stop offset="100%" stop-color="#059669"/>
                </radialGradient>
            </defs>
            <circle cx="50" cy="52" r="34" fill="url(#miraFabGrad)"/>
            <line x1="50" y1="18" x2="50" y2="8" stroke="#065f46" stroke-width="3" stroke-linecap="round"/>
            <circle cx="50" cy="6" r="4" fill="#fbbf24"/>
            <ellipse class="mira-f-eye" cx="38" cy="48" rx="6" ry="8" fill="#ffffff"/>
            <ellipse class="mira-f-eye" cx="62" cy="48" rx="6" ry="8" fill="#ffffff"/>
            <circle cx="39" cy="49" r="3" fill="#064e3b"/>
            <circle cx="63" cy="49" r="3" fill="#064e3b"/>
            <circle cx="30" cy="60" r="4" fill="#fca5a5" opacity="0.7"/>
            <circle cx="70" cy="60" r="4" fill="#fca5a5" opacity="0.7"/>
            <path class="mira-f-mouth" d="M40 64 Q50 74 60 64" stroke="#064e3b" stroke-width="3" fill="none" stroke-linecap="round" style="transform-origin: 50px 68px;"/>
        </svg>
    </button>
</div>

<script>
(function () {
    const toggle = document.getElementById('mira-toggle');
    const panel = document.getElementById('mira-panel');
    const closeBtn = document.getElementById('mira-close');
    const form = document.getElementById('mira-form');
    const input = document.getElementById('mira-input');
    const log = document.getElementById('mira-log');
    const sendBtn = document.getElementById('mira-send');
    const empty = document.getElementById('mira-empty');
    const fab = document.getElementById('mira-fab-svg');
    if (!toggle || !panel) return;

    toggle.addEventListener('click', function () {
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) input.focus();
    });
    closeBtn.addEventListener('click', function () { panel.classList.add('hidden'); });

    function appendBubble(text, isUser) {
        if (empty) empty.remove();
        const wrap = document.createElement('div');
        wrap.className = isUser ? 'flex justify-end' : 'flex justify-start';
        const bubble = document.createElement('div');
        bubble.className = isUser
            ? 'max-w-[85%] bg-emerald-600 text-white rounded-2xl rounded-br-sm px-3 py-2 text-xs whitespace-pre-wrap'
            : 'max-w-[85%] bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-bl-sm px-3 py-2 text-xs whitespace-pre-wrap';
        bubble.textContent = text;
        wrap.appendChild(bubble);
        log.appendChild(wrap);
        log.scrollTop = log.scrollHeight;
        return bubble;
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const prompt = input.value.trim();
        if (!prompt) return;

        appendBubble(prompt, true);
        input.value = '';
        sendBtn.disabled = true;
        sendBtn.textContent = '...';
        if (fab) fab.classList.add('is-thinking');

        const loading = appendBubble('MIRA sedang berpikir...', false);

        try {
            const res = await fetch('{{ route('ai-assistant.ask') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ prompt }),
            });
            const data = await res.json();
            loading.textContent = data.answer || 'Tidak ada jawaban.';
        } catch (err) {
            loading.textContent = 'Gagal menghubungi MIRA.';
        } finally {
            if (fab) {
                fab.classList.remove('is-thinking');
                fab.classList.add('is-talking');
                setTimeout(() => fab.classList.remove('is-talking'), 1500);
            }
            sendBtn.disabled = false;
            sendBtn.textContent = 'Kirim';
            log.scrollTop = log.scrollHeight;
        }
    });
})();
</script>
@endif
</body>
</html>
