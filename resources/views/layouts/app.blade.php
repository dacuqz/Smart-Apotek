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
    'swiss_clinical' => [
        'body'           => 'text-slate-800',
        'sidebar'        => 'bg-white text-slate-700 border-r border-slate-200',
        'sidebar_border' => 'border-slate-200/80',
        'logo_bg'        => 'bg-[#0891B2] text-white',
        'brand_title'    => 'text-slate-900',
        'brand_sub'      => 'text-[#0891B2]',
        'nav_active'     => 'bg-[#0891B2] text-white font-semibold shadow-xs',
        'nav_idle'       => 'text-slate-600 hover:bg-cyan-50/80 hover:text-[#0E7490]',
        'user_box'       => 'bg-slate-50 border-slate-200',
        'user_name'      => 'text-slate-900',
        'user_role'      => 'text-[#0891B2]',
        'logout_btn'     => 'bg-slate-900 hover:bg-slate-800 text-white',
        'topbar'         => 'bg-white text-slate-900 border-b border-slate-200',
        'topbar_accent'  => 'text-[#0891B2]',
        'clock_badge'    => 'bg-cyan-50 text-[#0E7490] border border-cyan-200/80',
        'avatar_bg'      => 'bg-[#0891B2] text-white',
        'btn_bg'         => '#0891B2',
        'btn_hover'      => '#0E7490',
        'accent_hex'     => '#0891B2',
    ],
    'vision_ui' => [
        'body'           => 'text-slate-100',
        'sidebar'        => 'bg-[#060B26]/95 text-slate-300 border-r border-white/10',
        'sidebar_border' => 'border-white/10',
        'logo_bg'        => 'bg-gradient-to-br from-[#0075FF] to-[#2CD9FF] text-white shadow-lg shadow-blue-500/30',
        'brand_title'    => 'text-white',
        'brand_sub'      => 'text-[#2CD9FF]',
        'nav_active'     => 'bg-[#1A1F37] text-white font-semibold shadow-xs border border-[#0075FF]/40',
        'nav_idle'       => 'text-slate-300 hover:bg-white/10 hover:text-white',
        'user_box'       => 'bg-[#1A1F37]/80 border-white/10',
        'user_name'      => 'text-white',
        'user_role'      => 'text-[#2CD9FF]',
        'logout_btn'     => 'bg-[#0075FF] hover:bg-blue-500 text-white',
        'topbar'         => 'bg-[#060B26]/85 text-white border-b border-white/10 backdrop-blur-md',
        'topbar_accent'  => 'text-[#2CD9FF]',
        'clock_badge'    => 'bg-[#1A1F37] text-[#2CD9FF] border border-[#0075FF]/30',
        'avatar_bg'      => 'bg-[#0075FF] text-white',
        'btn_bg'         => '#0075FF',
        'btn_hover'      => '#005CE6',
        'accent_hex'     => '#2CD9FF',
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
    @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
        <link rel="icon" type="image/png" href="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}">
        <link rel="apple-touch-icon" href="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230891B2'/%3E%3Cpath d='M32 16v32M16 32h32' stroke='%23ffffff' stroke-width='8' stroke-linecap='round'/%3E%3C/svg%3E">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Work+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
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

        /* === TEMA 4: SWISS CLINICAL CLEAN (UI/UX Pro Max — Minimalist SaaS Medis) === */
        body[data-theme="swiss_clinical"] {
            background-color: #F8FAFC !important;
            color: #0F172A !important;
            font-family: 'Work Sans', ui-sans-serif, system-ui, sans-serif;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        body[data-theme="swiss_clinical"] h1,
        body[data-theme="swiss_clinical"] h2,
        body[data-theme="swiss_clinical"] h3,
        body[data-theme="swiss_clinical"] .font-extrabold {
            font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif;
            letter-spacing: -0.015em;
        }
        body[data-theme="swiss_clinical"] table,
        body[data-theme="swiss_clinical"] td,
        body[data-theme="swiss_clinical"] th,
        body[data-theme="swiss_clinical"] .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        body[data-theme="swiss_clinical"] main .bg-white,
        body[data-theme="swiss_clinical"] main .grid-stack-item-content {
            background-color: #FFFFFF !important;
            border-color: #E2E8F0 !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        body[data-theme="swiss_clinical"] main .bg-slate-50,
        body[data-theme="swiss_clinical"] main .bg-slate-50\/70,
        body[data-theme="swiss_clinical"] main .bg-slate-50\/40,
        body[data-theme="swiss_clinical"] main .bg-slate-100 {
            background-color: #F1F5F9 !important;
        }
        body[data-theme="swiss_clinical"] main .border-slate-100,
        body[data-theme="swiss_clinical"] main .border-slate-200,
        body[data-theme="swiss_clinical"] main .border-slate-200\/80,
        body[data-theme="swiss_clinical"] main .border-slate-300 {
            border-color: #E2E8F0 !important;
        }
        body[data-theme="swiss_clinical"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-theme="swiss_clinical"] main select,
        body[data-theme="swiss_clinical"] main textarea {
            background-color: #FFFFFF !important;
            border-color: #CBD5E1 !important;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        body[data-theme="swiss_clinical"] main input:focus,
        body[data-theme="swiss_clinical"] main select:focus,
        body[data-theme="swiss_clinical"] main textarea:focus {
            border-color: #0891B2 !important;
            box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.16) !important;
            outline: none !important;
        }
        body[data-theme="swiss_clinical"] main tbody tr:hover {
            background-color: #F0FDFA !important;
        }
        body[data-theme="swiss_clinical"] button,
        body[data-theme="swiss_clinical"] a {
            cursor: pointer;
        }
        body[data-theme="swiss_clinical"] button:focus-visible,
        body[data-theme="swiss_clinical"] a:focus-visible {
            outline: 2px solid #0891B2;
            outline-offset: 2px;
        }
        /* === SWISS CLINICAL INTERACTIVE LIGHTING & MOTION === */
        body[data-theme="swiss_clinical"] main {
            animation: scFadeIn 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes scFadeIn {
            from { opacity: 0.55; transform: translateY(4px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        /* Sidebar menu motion & active ambient glow */
        body[data-theme="swiss_clinical"] aside nav a {
            position: relative;
            transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1),
                        background-color 200ms ease,
                        color 200ms ease,
                        box-shadow 200ms ease;
        }
        body[data-theme="swiss_clinical"] aside nav a::before {
            content: "";
            position: absolute;
            left: 0;
            top: 50%;
            width: 3px;
            height: 0;
            border-radius: 9999px;
            background: #0891B2;
            transform: translateY(-50%);
            transition: height 200ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        body[data-theme="swiss_clinical"] aside nav a:hover:not(.shadow-xs) {
            transform: translateX(3px);
        }
        body[data-theme="swiss_clinical"] aside nav a:hover:not(.shadow-xs)::before {
            height: 55%;
        }
        body[data-theme="swiss_clinical"] aside nav a.shadow-xs {
            background-image: linear-gradient(135deg, #0891B2 0%, #0E7490 100%);
            box-shadow: 0 6px 16px -6px rgba(8, 145, 178, 0.55);
        }

        /* Card cursor-tracking ambient lighting & micro-lift (non-clipping) */
        body[data-theme="swiss_clinical"] main .bg-white.rounded-xl,
        body[data-theme="swiss_clinical"] main .bg-white.rounded-2xl,
        body[data-theme="swiss_clinical"] main .grid-stack-item-content {
            transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 200ms ease,
                        box-shadow 200ms ease;
        }
        body[data-theme="swiss_clinical"] main .bg-white.rounded-xl:hover,
        body[data-theme="swiss_clinical"] main .bg-white.rounded-2xl:hover,
        body[data-theme="swiss_clinical"] main .grid-stack-item-content:hover {
            border-color: rgba(8, 145, 178, 0.42) !important;
            box-shadow: 0 10px 24px -12px rgba(8, 145, 178, 0.26);
            background-image: radial-gradient(260px circle at var(--mx, 50%) var(--my, 50%), rgba(8, 145, 178, 0.085), transparent 70%);
        }

        /* Interactive buttons: shimmer sweep + tactile press + ripple */
        body[data-theme="swiss_clinical"] .btn-primary,
        body[data-theme="swiss_clinical"] main button[type="submit"] {
            position: relative;
            overflow: hidden;
            transition: transform 140ms cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 200ms ease,
                        filter 200ms ease,
                        background-color 200ms ease;
        }
        body[data-theme="swiss_clinical"] .btn-primary {
            background-image: linear-gradient(135deg, #0891B2 0%, #0E7490 100%);
        }
        body[data-theme="swiss_clinical"] .btn-primary::after,
        body[data-theme="swiss_clinical"] main button[type="submit"]::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 80%;
            height: 100%;
            background: linear-gradient(110deg, transparent 20%, rgba(255, 255, 255, 0.30) 50%, transparent 80%);
            transition: left 480ms cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        body[data-theme="swiss_clinical"] .btn-primary:hover,
        body[data-theme="swiss_clinical"] main button[type="submit"]:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px -6px rgba(8, 145, 178, 0.55);
            filter: brightness(1.03);
        }
        body[data-theme="swiss_clinical"] .btn-primary:hover::after,
        body[data-theme="swiss_clinical"] main button[type="submit"]:hover::after {
            left: 140%;
        }
        body[data-theme="swiss_clinical"] button:active,
        body[data-theme="swiss_clinical"] .btn-primary:active {
            transform: scale(0.97);
        }
        .sc-ripple {
            position: absolute;
            border-radius: 9999px;
            transform: scale(0);
            background: rgba(255, 255, 255, 0.40);
            animation: scRipple 460ms ease-out forwards;
            pointer-events: none;
        }
        @keyframes scRipple {
            to { transform: scale(3.2); opacity: 0; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* === TEMA 5: VISION UI PRO (Cosmic Dark Glassmorphism) === */
        body[data-theme="vision_ui"] {
            background-color: #060B26 !important;
            background-image:
                radial-gradient(circle at 12% 10%, rgba(0, 117, 255, 0.28) 0%, transparent 38%),
                radial-gradient(circle at 88% 12%, rgba(88, 44, 255, 0.22) 0%, transparent 40%),
                radial-gradient(circle at 50% 92%, rgba(1, 181, 116, 0.14) 0%, transparent 42%);
            background-attachment: fixed;
            color: #F8FAFC !important;
            font-family: 'Work Sans', ui-sans-serif, system-ui, sans-serif;
        }
        body[data-theme="vision_ui"] h1,
        body[data-theme="vision_ui"] h2,
        body[data-theme="vision_ui"] h3,
        body[data-theme="vision_ui"] .font-extrabold {
            font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif;
            letter-spacing: -0.015em;
        }
        body[data-theme="vision_ui"] table,
        body[data-theme="vision_ui"] td,
        body[data-theme="vision_ui"] th,
        body[data-theme="vision_ui"] .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        body[data-theme="vision_ui"] main {
            animation: scFadeIn 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        body[data-theme="vision_ui"] aside {
            background: linear-gradient(111.84deg, rgba(6, 11, 38, 0.96) 59.3%, rgba(26, 31, 55, 0.72) 100%) !important;
            backdrop-filter: blur(22px);
        }
        body[data-theme="vision_ui"] aside nav a {
            position: relative;
            transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1), background-color 200ms ease, color 200ms ease, box-shadow 200ms ease;
        }
        body[data-theme="vision_ui"] aside nav a::before {
            content: "";
            position: absolute;
            left: 0;
            top: 50%;
            width: 3px;
            height: 0;
            border-radius: 9999px;
            background: #2CD9FF;
            transform: translateY(-50%);
            transition: height 200ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        body[data-theme="vision_ui"] aside nav a:hover:not(.shadow-xs) {
            transform: translateX(3px);
        }
        body[data-theme="vision_ui"] aside nav a:hover:not(.shadow-xs)::before {
            height: 55%;
        }
        body[data-theme="vision_ui"] aside nav a.shadow-xs {
            background: linear-gradient(135deg, rgba(0, 117, 255, 0.92) 0%, rgba(26, 31, 55, 0.95) 100%) !important;
            box-shadow: 0 8px 20px -6px rgba(0, 117, 255, 0.55);
        }
        body[data-theme="vision_ui"] main .bg-white,
        body[data-theme="vision_ui"] main .grid-stack-item-content {
            background: linear-gradient(127.09deg, rgba(6, 11, 40, 0.92) 19.41%, rgba(15, 21, 53, 0.74) 76.65%) !important;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-color: rgba(226, 232, 240, 0.13) !important;
            color: #F8FAFC !important;
            box-shadow: 0 14px 34px -20px rgba(0, 0, 0, 0.75);
            transition: border-color 220ms ease, box-shadow 220ms ease, transform 200ms ease;
        }
        body[data-theme="vision_ui"] main .bg-white.rounded-xl:hover,
        body[data-theme="vision_ui"] main .bg-white.rounded-2xl:hover,
        body[data-theme="vision_ui"] main .grid-stack-item-content:hover {
            border-color: rgba(44, 217, 255, 0.42) !important;
            box-shadow: 0 18px 40px -18px rgba(0, 117, 255, 0.35);
            background-image:
                radial-gradient(280px circle at var(--mx, 50%) var(--my, 50%), rgba(44, 217, 255, 0.12), transparent 70%),
                linear-gradient(127.09deg, rgba(6, 11, 40, 0.92) 19.41%, rgba(15, 21, 53, 0.74) 76.65%) !important;
        }
        body[data-theme="vision_ui"] main .bg-slate-50,
        body[data-theme="vision_ui"] main .bg-slate-50\/70,
        body[data-theme="vision_ui"] main .bg-slate-50\/50,
        body[data-theme="vision_ui"] main .bg-slate-50\/40,
        body[data-theme="vision_ui"] main .bg-slate-100,
        body[data-theme="vision_ui"] main .bg-slate-200,
        body[data-theme="vision_ui"] main .bg-slate-200\/70 {
            background-color: rgba(26, 31, 55, 0.78) !important;
            color: #E2E8F0 !important;
        }
        body[data-theme="vision_ui"] main .bg-indigo-50,
        body[data-theme="vision_ui"] main .bg-indigo-50\/40,
        body[data-theme="vision_ui"] main .bg-indigo-50\/70,
        body[data-theme="vision_ui"] main .bg-indigo-100 {
            background-color: rgba(0, 117, 255, 0.18) !important;
            color: #93C5FD !important;
            border-color: rgba(44, 217, 255, 0.25) !important;
        }
        body[data-theme="vision_ui"] main .bg-sky-50,
        body[data-theme="vision_ui"] main .bg-sky-100,
        body[data-theme="vision_ui"] main .bg-cyan-50,
        body[data-theme="vision_ui"] main .bg-cyan-50\/40 {
            background-color: rgba(44, 217, 255, 0.15) !important;
            color: #67E8F9 !important;
            border-color: rgba(44, 217, 255, 0.28) !important;
        }
        body[data-theme="vision_ui"] main .bg-emerald-50,
        body[data-theme="vision_ui"] main .bg-emerald-50\/60,
        body[data-theme="vision_ui"] main .bg-emerald-100 {
            background-color: rgba(1, 181, 116, 0.18) !important;
            color: #6EE7B7 !important;
            border-color: rgba(1, 181, 116, 0.30) !important;
        }
        body[data-theme="vision_ui"] main .bg-amber-50,
        body[data-theme="vision_ui"] main .bg-amber-50\/40,
        body[data-theme="vision_ui"] main .bg-amber-100 {
            background-color: rgba(245, 158, 11, 0.18) !important;
            color: #FCD34D !important;
            border-color: rgba(245, 158, 11, 0.30) !important;
        }
        body[data-theme="vision_ui"] main .bg-rose-50,
        body[data-theme="vision_ui"] main .bg-rose-100,
        body[data-theme="vision_ui"] main .bg-red-100 {
            background-color: rgba(244, 63, 94, 0.20) !important;
            color: #FDA4AF !important;
            border-color: rgba(244, 63, 94, 0.32) !important;
        }
        body[data-theme="vision_ui"] main .text-slate-900,
        body[data-theme="vision_ui"] main .text-slate-800,
        body[data-theme="vision_ui"] main .text-slate-700 {
            color: #F8FAFC !important;
        }
        body[data-theme="vision_ui"] main .text-slate-600,
        body[data-theme="vision_ui"] main .text-slate-500 {
            color: #94A3B8 !important;
        }
        body[data-theme="vision_ui"] main .text-indigo-950,
        body[data-theme="vision_ui"] main .text-indigo-900,
        body[data-theme="vision_ui"] main .text-indigo-800,
        body[data-theme="vision_ui"] main .text-indigo-700 {
            color: #93C5FD !important;
        }
        body[data-theme="vision_ui"] main .text-sky-800,
        body[data-theme="vision_ui"] main .text-sky-700 {
            color: #7DD3FC !important;
        }
        body[data-theme="vision_ui"] main .text-emerald-900,
        body[data-theme="vision_ui"] main .text-emerald-800,
        body[data-theme="vision_ui"] main .text-emerald-700,
        body[data-theme="vision_ui"] main .text-teal-700 {
            color: #34D399 !important;
        }
        body[data-theme="vision_ui"] main .text-amber-900,
        body[data-theme="vision_ui"] main .text-amber-800 {
            color: #FCD34D !important;
        }
        body[data-theme="vision_ui"] main .text-rose-700,
        body[data-theme="vision_ui"] main .text-rose-600,
        body[data-theme="vision_ui"] main .text-red-700 {
            color: #FDA4AF !important;
        }
        body[data-theme="vision_ui"] main .border-slate-100,
        body[data-theme="vision_ui"] main .border-slate-200,
        body[data-theme="vision_ui"] main .border-slate-200\/80,
        body[data-theme="vision_ui"] main .border-slate-300,
        body[data-theme="vision_ui"] main .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        body[data-theme="vision_ui"] main .divide-y > :not([hidden]) ~ :not([hidden]) {
            border-color: rgba(226, 232, 240, 0.12) !important;
        }
        body[data-theme="vision_ui"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-theme="vision_ui"] main select,
        body[data-theme="vision_ui"] main textarea {
            background-color: #0F1535 !important;
            color: #F8FAFC !important;
            border-color: rgba(148, 163, 184, 0.28) !important;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }
        body[data-theme="vision_ui"] main input::placeholder,
        body[data-theme="vision_ui"] main textarea::placeholder {
            color: #64748B !important;
        }
        body[data-theme="vision_ui"] main input:focus,
        body[data-theme="vision_ui"] main select:focus,
        body[data-theme="vision_ui"] main textarea:focus {
            border-color: #2CD9FF !important;
            box-shadow: 0 0 0 3px rgba(0, 117, 255, 0.28) !important;
            outline: none !important;
        }
        body[data-theme="vision_ui"] main option {
            background-color: #0F1535;
            color: #F8FAFC;
        }
        body[data-theme="vision_ui"] main tbody tr:hover {
            background-color: rgba(0, 117, 255, 0.10) !important;
        }
        body[data-theme="vision_ui"] .btn-primary,
        body[data-theme="vision_ui"] main button[type="submit"] {
            position: relative;
            overflow: hidden;
            transition: transform 140ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 200ms ease, filter 200ms ease;
        }
        body[data-theme="vision_ui"] .btn-primary {
            background-image: linear-gradient(135deg, #0075FF 0%, #2CD9FF 100%) !important;
            box-shadow: 0 8px 22px -6px rgba(0, 117, 255, 0.65);
        }
        body[data-theme="vision_ui"] .btn-primary::after,
        body[data-theme="vision_ui"] main button[type="submit"]::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 80%;
            height: 100%;
            background: linear-gradient(110deg, transparent 20%, rgba(255, 255, 255, 0.34) 50%, transparent 80%);
            transition: left 480ms cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        body[data-theme="vision_ui"] .btn-primary:hover,
        body[data-theme="vision_ui"] main button[type="submit"]:hover {
            transform: translateY(-1px);
            filter: brightness(1.06);
        }
        body[data-theme="vision_ui"] .btn-primary:hover::after,
        body[data-theme="vision_ui"] main button[type="submit"]:hover::after {
            left: 140%;
        }
        body[data-theme="vision_ui"] button:active,
        body[data-theme="vision_ui"] .btn-primary:active {
            transform: scale(0.97);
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
                    @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
                        <img src="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}"
                             alt="Logo" class="w-8 h-8 rounded-lg object-contain bg-white p-0.5 shadow">
                    @else
                        <div class="w-8 h-8 rounded-lg {{ $t['logo_bg'] }} flex items-center justify-center font-extrabold shadow">
                            +
                        </div>
                    @endif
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
                    <a href="{{ route('drug-classes.index') }}" class="flex items-center gap-2.5 pl-8 pr-3.5 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('drug-classes.*') ? $t['nav_active'] : $t['nav_idle'] }}">&rsaquo; Golongan Obat</a>
                    <a href="{{ route('dosage-forms.index') }}" class="flex items-center gap-2.5 pl-8 pr-3.5 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('dosage-forms.*') ? $t['nav_active'] : $t['nav_idle'] }}">&rsaquo; Sediaan Obat</a>
                    <a href="{{ route('drug-makers.index') }}" class="flex items-center gap-2.5 pl-8 pr-3.5 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('drug-makers.*') ? $t['nav_active'] : $t['nav_idle'] }}">&rsaquo; Daftar Maker</a>
                    <?php if ($u->hasPermission('purchases')): ?>
                        <a href="{{ route('suppliers.index') }}" class="flex items-center gap-2.5 pl-8 pr-3.5 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('suppliers.*') ? $t['nav_active'] : $t['nav_idle'] }}">&rsaquo; Distributor</a>
                    <?php endif; ?>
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
                    <a href="{{ route('drugs.reset.index') }}" class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('drugs.reset.*') ? 'bg-red-600 text-white' : (in_array($activeTheme, ['swiss_clinical', 'clinical_light']) ? 'text-rose-600 hover:bg-rose-50 hover:text-rose-700' : 'text-red-200 hover:bg-red-500/20 hover:text-white') }}">Reset Database Obat</a>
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
                @if($u->avatar_url)
                    <img src="{{ $u->avatar_url }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover border border-white/30">
                @else
                    <div class="w-8 h-8 rounded-full {{ $t['avatar_bg'] }} font-extrabold text-xs flex items-center justify-center uppercase">
                        {{ substr($u->name, 0, 2) }}
                    </div>
                @endif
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
            class="mira-fab w-16 h-16 rounded-full bg-transparent shadow-none flex items-center justify-center transition">
        <img id="mira-fab-img" src="{{ asset('images/mira_idle.png') }}" alt="MIRA" class="w-16 h-16 object-contain drop-shadow-lg">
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
    const fab = document.getElementById('mira-fab-img');
    const MIRA_IDLE = '{{ asset('images/mira_idle.png') }}';
    const MIRA_THINK = '{{ asset('images/mira_think.png') }}';
    const MIRA_HAPPY = '{{ asset('images/mira_happy.png') }}';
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
        if (fab) {
            fab.classList.add('is-thinking');
            fab.src = MIRA_THINK;
        }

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
                fab.src = MIRA_HAPPY;
                setTimeout(() => {
                    fab.classList.remove('is-talking');
                    fab.src = MIRA_IDLE;
                }, 3000);
            }
            sendBtn.disabled = false;
            sendBtn.textContent = 'Kirim';
            log.scrollTop = log.scrollHeight;
        }
    });
})();
</script>
@endif
<script>
(function () {
    if (!['swiss_clinical', 'vision_ui'].includes(document.body.dataset.theme)) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // Cursor-tracking spotlight on cards (delegated, lightweight)
    document.addEventListener('pointermove', function (e) {
        const card = e.target.closest('main .bg-white.rounded-xl, main .bg-white.rounded-2xl, main .grid-stack-item-content');
        if (!card) return;
        const r = card.getBoundingClientRect();
        card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        card.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });

    // Tactile click ripple on primary & submit buttons
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-primary, main button[type="submit"]');
        if (!btn || btn.disabled) return;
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
})();
</script>
</body>
</html>
