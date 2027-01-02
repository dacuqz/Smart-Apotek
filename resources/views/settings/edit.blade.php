@extends('layouts.app')
@section('title', 'Setting Apotek & Hak Akses Akun')

@section('content')
<div class="max-w-5xl space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Setting Profil Apotek, Template &amp; Akun</h2>
        <p class="text-sm text-slate-500">Atur identitas apotek, ukuran kertas printer nota, template tampilan, serta data akun pengguna.</p>
    </div>

    <!-- Upload Logo Apotek (Khusus Admin) -->
    @if(strtolower(auth()->user()->role ?? '') === 'admin')
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-1">Logo Apotek</h3>
        <p class="text-xs text-slate-500 mb-4">Logo ini tampil di halaman login, sidebar, dan aplikasi Android. Format PNG/JPG, maks. 2MB.</p>
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="w-24 h-24 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0">
                @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
                    <img src="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}"
                         alt="Logo Apotek" class="w-full h-full object-contain p-1">
                @else
                    <span class="text-slate-400 text-xs font-semibold">Belum ada logo</span>
                @endif
            </div>
            <form action="{{ route('settings.logo.upload') }}" method="POST" enctype="multipart/form-data" class="flex-1 space-y-3">
                @csrf
                <input type="file" name="logo" accept="image/*" required
                       class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                <button type="submit" class="btn-primary px-5 py-2 rounded-lg text-xs font-bold shadow-sm">
                    Upload / Ganti Logo
                </button>
            </form>
        </div>
    </div>
    @endif

    <!-- Profil Apotek, Ukuran Kertas Nota & Pilihan 3 Template Front-End -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4">Profil, Printer Nota &amp; Template Tampilan</h3>
        <form action="{{ route('settings.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Apotek *</label>
                    <input type="text" name="pharmacy_name" value="{{ $setting->pharmacy_name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon / WA</label>
                    <input type="text" name="phone" value="{{ $setting->phone }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Apotek</label>
                    <input type="text" name="address" value="{{ $setting->address }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Simbol Mata Uang</label>
                    <input type="text" name="currency_symbol" value="{{ $setting->currency_symbol ?? 'Rp' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <?php $curPaper = $setting->receipt_paper_size ?? 'thermal_58'; ?>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kertas Nota Penjualan (Default) *</label>
                    <select name="receipt_paper_size" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                        <option value="thermal_58" {{ $curPaper === 'thermal_58' ? 'selected' : '' }}>Thermal 58mm (Mini / Bluetooth / EDC)</option>
                        <option value="thermal_76" {{ $curPaper === 'thermal_76' ? 'selected' : '' }}>Thermal / Dot Matrix 76mm (Sedang)</option>
                        <option value="thermal_80" {{ $curPaper === 'thermal_80' ? 'selected' : '' }}>Thermal 80mm (Standar Kasir POS)</option>
                        <option value="a5" {{ $curPaper === 'a5' ? 'selected' : '' }}>Kertas A5 / Setengah A4 (Printer Biasa)</option>
                    </select>
                </div>
                <input type="hidden" name="primary_color" value="{{ $setting->primary_color ?? '#0f766e' }}">
            </div>

            <!-- Pemilih 5 Template Front-End -->
            <?php $curTheme = $setting->theme_template ?? 'emerald_dark'; ?>
            <div class="pt-3 border-t border-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700">Pilih Template Front-End Aplikasi *</label>
                        <p class="text-[11px] text-slate-500">Klik kartu tema untuk melihat preview langsung, lalu klik <strong>Terapkan Tema</strong>.</p>
                    </div>
                    <button type="submit" class="btn-primary px-4 py-1.5 rounded-lg text-xs font-bold shadow-sm">
                        Terapkan Tema
                    </button>
                </div>
                <div id="theme-cards-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3.5">

                    <!-- Template 1: Emerald Modern -->
                    <label data-theme-card="emerald_dark" class="theme-card relative block rounded-xl border-2 p-3 cursor-pointer transition {{ $curTheme === 'emerald_dark' ? 'border-emerald-500 ring-2 ring-emerald-400/50 bg-emerald-50/40' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" name="theme_template" value="emerald_dark" onchange="onSelectThemeCard(this.value)" {{ $curTheme === 'emerald_dark' ? 'checked' : '' }} class="sr-only peer">
                        <div class="h-20 rounded-lg overflow-hidden border border-slate-200 flex mb-2.5 shadow-inner">
                            <div class="w-1/3 bg-[#063b36] p-2 space-y-1.5">
                                <div class="h-2.5 w-full rounded bg-emerald-500"></div>
                                <div class="h-2 w-4/5 rounded bg-white/20"></div>
                                <div class="h-2 w-3/4 rounded bg-white/20"></div>
                            </div>
                            <div class="w-2/3 bg-slate-50 flex flex-col">
                                <div class="h-5 bg-[#084741] px-2 flex items-center justify-end">
                                    <div class="w-2.5 h-2.5 rounded-full bg-amber-400"></div>
                                </div>
                                <div class="p-2 grid grid-cols-2 gap-1.5 flex-1">
                                    <div class="rounded bg-white border border-slate-200"></div>
                                    <div class="rounded bg-white border border-slate-200"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">1. Emerald Modern</span>
                            <?php if ($curTheme === 'emerald_dark'): ?>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-500 text-white font-bold">Aktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Sidebar hijau zamrud gelap dengan aksen tombol emerald cerah.</p>
                    </label>

                    <!-- Template 2: Clinical Light -->
                    <label data-theme-card="clinical_light" class="theme-card relative block rounded-xl border-2 p-3 cursor-pointer transition {{ $curTheme === 'clinical_light' ? 'border-sky-500 ring-2 ring-sky-400/50 bg-sky-50/40' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" name="theme_template" value="clinical_light" onchange="onSelectThemeCard(this.value)" {{ $curTheme === 'clinical_light' ? 'checked' : '' }} class="sr-only peer">
                        <div class="h-20 rounded-lg overflow-hidden border border-slate-200 flex mb-2.5 shadow-inner">
                            <div class="w-1/3 bg-white border-r border-slate-200 p-2 space-y-1.5">
                                <div class="h-2.5 w-full rounded bg-sky-600"></div>
                                <div class="h-2 w-4/5 rounded bg-slate-200"></div>
                                <div class="h-2 w-3/4 rounded bg-slate-200"></div>
                            </div>
                            <div class="w-2/3 bg-slate-100 flex flex-col">
                                <div class="h-5 bg-white border-b border-slate-200 px-2 flex items-center justify-end">
                                    <div class="w-2.5 h-2.5 rounded-full bg-sky-600"></div>
                                </div>
                                <div class="p-2 grid grid-cols-2 gap-1.5 flex-1">
                                    <div class="rounded bg-white border border-slate-200"></div>
                                    <div class="rounded bg-white border border-slate-200"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">2. Clinical Light</span>
                            <?php if ($curTheme === 'clinical_light'): ?>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-sky-600 text-white font-bold">Aktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Tampilan terang serba putih bersih dengan aksen biru medis.</p>
                    </label>

                    <!-- Template 3: Royal Navy -->
                    <label data-theme-card="royal_navy" class="theme-card relative block rounded-xl border-2 p-3 cursor-pointer transition {{ $curTheme === 'royal_navy' ? 'border-amber-500 ring-2 ring-amber-400/50 bg-amber-50/40' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" name="theme_template" value="royal_navy" onchange="onSelectThemeCard(this.value)" {{ $curTheme === 'royal_navy' ? 'checked' : '' }} class="sr-only peer">
                        <div class="h-20 rounded-lg overflow-hidden border border-slate-200 flex mb-2.5 shadow-inner">
                            <div class="w-1/3 bg-[#172554] p-2 space-y-1.5">
                                <div class="h-2.5 w-full rounded bg-amber-400"></div>
                                <div class="h-2 w-4/5 rounded bg-blue-800"></div>
                                <div class="h-2 w-3/4 rounded bg-blue-800"></div>
                            </div>
                            <div class="w-2/3 bg-[#e4eaf6] flex flex-col">
                                <div class="h-5 bg-[#1e3a8a] px-2 flex items-center justify-end">
                                    <div class="w-2.5 h-2.5 rounded-full bg-amber-400"></div>
                                </div>
                                <div class="p-2 grid grid-cols-2 gap-1.5 flex-1">
                                    <div class="rounded bg-white border border-slate-200"></div>
                                    <div class="rounded bg-white border border-slate-200"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">3. Royal Navy</span>
                            <?php if ($curTheme === 'royal_navy'): ?>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 font-bold">Aktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Sidebar biru navy elegan dengan konten terang &amp; aksen emas.</p>
                    </label>

                    <!-- Template 4: Swiss Clinical Clean -->
                    <label data-theme-card="swiss_clinical" class="theme-card relative block rounded-xl border-2 p-3 cursor-pointer transition {{ $curTheme === 'swiss_clinical' ? 'border-[#0891B2] ring-2 ring-cyan-400/50 bg-cyan-50/40' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" name="theme_template" value="swiss_clinical" onchange="onSelectThemeCard(this.value)" {{ $curTheme === 'swiss_clinical' ? 'checked' : '' }} class="sr-only peer">
                        <div class="h-20 rounded-lg overflow-hidden border border-slate-200 flex mb-2.5 shadow-inner">
                            <div class="w-1/3 bg-white border-r border-slate-200 p-2 space-y-1.5">
                                <div class="h-2.5 w-full rounded bg-[#0891B2]"></div>
                                <div class="h-2 w-4/5 rounded bg-slate-200"></div>
                                <div class="h-2 w-3/4 rounded bg-slate-200"></div>
                            </div>
                            <div class="w-2/3 bg-[#F8FAFC] flex flex-col">
                                <div class="h-5 bg-white border-b border-slate-200 px-2 flex items-center justify-end gap-1">
                                    <div class="w-2 h-2 rounded-full bg-[#059669]"></div>
                                    <div class="w-2.5 h-2.5 rounded-full bg-[#0891B2]"></div>
                                </div>
                                <div class="p-2 grid grid-cols-2 gap-1.5 flex-1">
                                    <div class="rounded bg-white border border-slate-200"></div>
                                    <div class="rounded bg-white border border-slate-200"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">4. Swiss Clinical Clean</span>
                            <?php if ($curTheme === 'swiss_clinical'): ?>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#0891B2] text-white font-bold">Aktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Minimalis SaaS medis modern, putih bersih, kontras tinggi &amp; aksen teal.</p>
                    </label>

                    <!-- Template 5: Vision UI PRO (Dark Glass) -->
                    <label data-theme-card="vision_ui" class="theme-card relative block rounded-xl border-2 p-3 cursor-pointer transition {{ $curTheme === 'vision_ui' ? 'border-[#0075FF] ring-2 ring-blue-400/60 bg-blue-950/30' : 'border-slate-200 hover:border-slate-300' }}">
                        <input type="radio" name="theme_template" value="vision_ui" onchange="onSelectThemeCard(this.value)" {{ $curTheme === 'vision_ui' ? 'checked' : '' }} class="sr-only peer">
                        <div class="h-20 rounded-lg overflow-hidden border border-slate-700 flex mb-2.5 shadow-inner bg-[#060B26]">
                            <div class="w-1/3 bg-[#0B1238] border-r border-white/10 p-2 space-y-1.5">
                                <div class="h-2.5 w-full rounded bg-[#0075FF]"></div>
                                <div class="h-2 w-4/5 rounded bg-white/15"></div>
                                <div class="h-2 w-3/4 rounded bg-white/15"></div>
                            </div>
                            <div class="w-2/3 bg-[#060B26] flex flex-col">
                                <div class="h-5 bg-[#0F1535] border-b border-white/10 px-2 flex items-center justify-end gap-1">
                                    <div class="w-2 h-2 rounded-full bg-[#01B574]"></div>
                                    <div class="w-2.5 h-2.5 rounded-full bg-[#2CD9FF]"></div>
                                </div>
                                <div class="p-2 grid grid-cols-2 gap-1.5 flex-1">
                                    <div class="rounded bg-[#11183D] border border-white/15"></div>
                                    <div class="rounded bg-[#11183D] border border-white/15"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">5. Vision UI PRO</span>
                            <?php if ($curTheme === 'vision_ui'): ?>
                                <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#0075FF] text-white font-bold">Aktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Dark glassmorphism futuristik ala Vision UI dengan cahaya biru elektrik &amp; cyan.</p>
                    </label>

                </div>
                <script>
                function onSelectThemeCard(val) {
                    document.querySelectorAll('#theme-cards-grid .theme-card').forEach(card => {
                        const isSel = card.getAttribute('data-theme-card') === val;
                        card.style.outline = isSel ? '2px solid #0075FF' : 'none';
                        card.style.outlineOffset = isSel ? '2px' : '0';
                        card.style.borderColor = isSel ? '#2CD9FF' : '';
                    });
                    if (document.body) {
                        document.body.dataset.theme = val;
                    }
                }
                </script>
            </div>

            @if(strtolower(auth()->user()->role ?? '') === 'admin')
            <?php
                $curProvider = $setting->ai_provider ?: 'gemini';
                $savedAiKey  = $setting->ai_api_key ?: ($curProvider === 'gemini' ? $setting->gemini_api_key : null);
                $hasAiKey    = !empty($savedAiKey);
                $maskedKey   = $hasAiKey
                    ? substr($savedAiKey, 0, 6) . '••••••••' . substr($savedAiKey, -4)
                    : '';
                $curModel    = $setting->ai_model ?: ($curProvider === 'gemini' ? ($setting->gemini_model ?: 'gemini-2.5-flash') : '');
                $curBaseUrl  = $setting->ai_base_url ?: '';
                $providerLabels = [
                    'gemini'     => 'Google Gemini',
                    'deepseek'   => 'DeepSeek',
                    'openai'     => 'OpenAI (ChatGPT)',
                    'groq'       => 'Groq',
                    'openrouter' => 'OpenRouter',
                    'custom'     => 'Custom / Ollama Lokal',
                ];
            ?>
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-800">Pengaturan AI Assistant (MIRA — Multi-Provider)</label>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Pilih provider AI pilihan Anda (Gemini, DeepSeek, OpenAI, Groq, OpenRouter, atau Ollama lokal) dan masukkan API key sendiri.
                        </p>
                    </div>
                    @if($hasAiKey)
                        <span class="text-[11px] px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                            Aktif &bull; {{ $providerLabels[$curProvider] ?? strtoupper($curProvider) }} ({{ $maskedKey }})
                        </span>
                    @elseif($curProvider === 'custom' && $curBaseUrl)
                        <span class="text-[11px] px-2.5 py-1 rounded-full bg-cyan-50 text-[#0E7490] border border-cyan-200 font-bold">
                            Aktif &bull; Custom Lokal
                        </span>
                    @else
                        <span class="text-[11px] px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-bold">Belum Diatur</span>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="ai_provider" class="block text-xs font-bold text-slate-700 mb-1">Provider AI</label>
                        <select id="ai_provider" name="ai_provider" onchange="onAiProviderChange(this.value)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                            @foreach($providerLabels as $pk => $pl)
                                <option value="{{ $pk }}" {{ $curProvider === $pk ? 'selected' : '' }}>{{ $pl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ai_model" class="block text-xs font-bold text-slate-700 mb-1">Model AI</label>
                        <input id="ai_model" type="text" name="ai_model" list="ai-model-suggestions" value="{{ $curModel }}"
                               placeholder="Misal: gemini-2.5-flash / deepseek-chat / gpt-4o-mini"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <datalist id="ai-model-suggestions">
                            <option value="gemini-2.5-flash">
                            <option value="gemini-2.5-flash-lite">
                            <option value="deepseek-chat">
                            <option value="deepseek-reasoner">
                            <option value="gpt-4o-mini">
                            <option value="gpt-4.1-mini">
                            <option value="llama-3.3-70b-versatile">
                            <option value="google/gemini-2.5-flash">
                            <option value="anthropic/claude-3.5-sonnet">
                            <option value="llama3.1">
                        </datalist>
                    </div>
                    <div>
                        <label for="ai_api_key" class="block text-xs font-bold text-slate-700 mb-1">API Key</label>
                        <input id="ai_api_key" type="password" name="ai_api_key" autocomplete="off"
                               placeholder="{{ $hasAiKey ? 'Kosongkan jika tidak mengubah key' : 'Tempel API key provider...' }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        @if($hasAiKey)
                            <label class="inline-flex items-center gap-2 text-xs text-rose-600 mt-1.5 cursor-pointer">
                                <input type="checkbox" name="clear_ai_api_key" value="1" class="rounded border-slate-300">
                                <span>Hapus API key tersimpan</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div id="ai-base-url-box" class="{{ $curProvider === 'custom' ? '' : 'hidden' }}">
                    <label for="ai_base_url" class="block text-xs font-bold text-slate-700 mb-1">Base URL (OpenAI-Compatible / Ollama)</label>
                    <input id="ai_base_url" type="url" name="ai_base_url" value="{{ $curBaseUrl }}"
                           placeholder="Contoh: http://192.168.10.121:11434/v1"
                           class="w-full rounded-lg border border-cyan-300 px-3 py-2 text-sm bg-white">
                    <p class="text-[11px] text-slate-500 mt-1">Untuk Ollama / LM Studio lokal, API Key boleh dikosongkan.</p>
                </div>

                <script>
                function onAiProviderChange(p) {
                    const defaults = {
                        gemini: 'gemini-2.5-flash',
                        deepseek: 'deepseek-chat',
                        openai: 'gpt-4o-mini',
                        groq: 'llama-3.3-70b-versatile',
                        openrouter: 'google/gemini-2.5-flash',
                        custom: 'llama3.1',
                    };
                    const modelEl = document.getElementById('ai_model');
                    const urlBox = document.getElementById('ai-base-url-box');
                    if (modelEl && defaults[p]) {
                        modelEl.value = defaults[p];
                    }
                    if (urlBox) {
                        urlBox.classList.toggle('hidden', p !== 'custom');
                    }
                }
                </script>
            </div>
            @endif

            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-xs font-bold shadow-sm">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>

    <!-- Email Recovery Akun Aktif -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Email Recovery Akun Anda ({{ '@' . (auth()->user()->username ?? '-') }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">Login cukup menggunakan <strong>Username</strong>. Tambahkan email di sini untuk pemulihan (reset password) jika suatu saat lupa sandi.</p>
            </div>
            @if(auth()->user()->email)
                <span class="text-[11px] px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                    Terdaftar: {{ auth()->user()->email }}
                </span>
            @else
                <span class="text-[11px] px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-bold">
                    Belum Diatur
                </span>
            @endif
        </div>
        <form action="{{ route('profile.recovery-email') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
            @csrf
            <div class="flex-1">
                <label for="recovery_email_self" class="block text-xs font-bold text-slate-700 mb-1">Alamat Email Recovery</label>
                <input id="recovery_email_self" type="email" name="email" value="{{ auth()->user()->email }}" required
                       placeholder="Contoh: nama@gmail.com"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary px-5 py-2 rounded-lg text-xs font-bold shadow-sm">
                    {{ auth()->user()->email ? 'Perbarui Email Recovery' : '+ Tambah Email Recovery' }}
                </button>
                @if(auth()->user()->email)
                    <button type="submit" name="clear_email" value="1" formnovalidate onclick="return confirm('Hapus email recovery dari akun Anda?')" class="px-4 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold">
                        Hapus Email
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- Form Tambah Akun Baru + Daftar Privileges -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-3">Tambah Akun Pengguna Baru</h3>
        <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required placeholder="Nama Karyawan / Apoteker" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username Login *</label>
                    <input type="text" name="username" required minlength="3" pattern="[A-Za-z0-9_-]+" placeholder="Contoh: kasir1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email Recovery (Opsional)</label>
                    <input type="email" name="email" placeholder="Opsional untuk recovery" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Awal *</label>
                    <input type="password" name="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Role / Jabatan *</label>
                    <select name="role" id="new_user_role" onchange="applyRolePreset()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                        <option value="kasir">Kasir</option>
                        <option value="apoteker">Apoteker</option>
                        <option value="staff">Staff</option>
                        <option value="admin">Admin (Akses Penuh)</option>
                    </select>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <p class="text-xs font-bold text-slate-800">Daftar Privileges (Hak Akses Menu &amp; Fitur)</p>
                        <p class="text-[11px] text-slate-500">Centang menu yang diizinkan untuk akun ini. Role Admin otomatis memiliki seluruh akses.</p>
                    </div>
                    <div class="flex gap-2 text-[11px]">
                        <button type="button" onclick="toggleAllNewPerms(true)" class="px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 font-bold text-slate-700">Pilih Semua</button>
                        <button type="button" onclick="toggleAllNewPerms(false)" class="px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-300 font-bold text-slate-700">Kosongkan</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    <?php foreach ($availablePermissions as $key => $label): ?>
                    <label class="flex items-center gap-2 p-2.5 rounded-lg bg-white border border-slate-200 cursor-pointer hover:border-teal-400 text-xs">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}" class="new-perm-cb rounded border-slate-300" {{ in_array($key, ['dashboard', 'pos', 'drugs_view', 'patients']) ? 'checked' : '' }}>
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-xs font-bold shadow-sm">
                    + Simpan Akun Baru
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Akun & Edit Data / Password / Privileges -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm">Daftar Akun Terdaftar</h3>
        </div>
        <div class="divide-y">
            <?php foreach ($users as $usr): ?>
            <div class="p-4 space-y-3">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-slate-800">{{ $usr->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $usr->role === 'admin' ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-700' }}">
                                {{ $usr->role }}
                            </span>
                            <?php if ($usr->id === auth()->id()): ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Akun Aktif</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Username: <strong class="text-slate-700">{{ $usr->username ?? '-' }}</strong>
                            &bull;
                            Email Recovery:
                            @if($usr->email)
                                <span class="text-emerald-700 font-medium">{{ $usr->email }}</span>
                            @else
                                <span class="italic text-slate-400">Belum diatur</span>
                            @endif
                        </p>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <?php if ($usr->role === 'admin'): ?>
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Semua Hak Akses (Full Access)</span>
                            <?php else: ?>
                                <?php foreach (($usr->permissions ?? []) as $pKey): ?>
                                    <?php if (isset($availablePermissions[$pKey])): ?>
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">{{ $availablePermissions[$pKey] }}</span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="document.getElementById('edit-user-{{ $usr->id }}').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                            Edit Akun &amp; Password
                        </button>
                        <?php if ($usr->id !== auth()->id()): ?>
                        <form action="{{ route('users.destroy', $usr) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $usr->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold">
                                Hapus
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Form Edit Data User, Password & Privileges -->
                <form id="edit-user-{{ $usr->id }}" action="{{ route('users.update', $usr) }}" method="POST" class="hidden p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input type="text" name="name" value="{{ $usr->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Username Login *</label>
                            <input type="text" name="username" value="{{ $usr->username }}" required minlength="3" pattern="[A-Za-z0-9_-]+" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Email Recovery (Opsional)</label>
                            <input type="email" name="email" value="{{ $usr->email }}" placeholder="Opsional untuk recovery" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Password Baru (Opsional)</label>
                            <input type="password" name="password" minlength="6" autocomplete="new-password" placeholder="Kosongkan jika tetap" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Role / Jabatan *</label>
                            <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white font-semibold">
                                <option value="kasir" {{ $usr->role === 'kasir' ? 'selected' : '' }}>Kasir</option>
                                <option value="apoteker" {{ $usr->role === 'apoteker' ? 'selected' : '' }}>Apoteker</option>
                                <option value="staff" {{ $usr->role === 'staff' ? 'selected' : '' }}>Staff</option>
                                <option value="admin" {{ $usr->role === 'admin' ? 'selected' : '' }}>Admin (Akses Penuh)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold text-slate-700 mb-2">Privileges (Hak Akses Menu):</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                            <?php foreach ($availablePermissions as $key => $label): ?>
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-200 text-xs cursor-pointer">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" {{ $usr->hasPermission($key) ? 'checked' : '' }}>
                                <span>{{ $label }}</span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" onclick="document.getElementById('edit-user-{{ $usr->id }}').classList.add('hidden')" class="px-4 py-1.5 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary px-5 py-1.5 rounded-lg text-xs font-bold shadow-sm">
                            Simpan Perubahan Akun
                        </button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
const rolePresets = {
    admin: Object.keys(@json($availablePermissions)),
    apoteker: ['dashboard', 'pos', 'reports', 'drugs_view', 'drugs_manage', 'patients', 'purchases', 'opnames'],
    kasir: ['dashboard', 'pos', 'drugs_view', 'patients'],
    staff: ['dashboard', 'drugs_view', 'opnames']
};

function applyRolePreset() {
    const role = document.getElementById('new_user_role').value;
    const preset = rolePresets[role] || [];
    document.querySelectorAll('.new-perm-cb').forEach(cb => {
        cb.checked = preset.includes(cb.value);
    });
}

function toggleAllNewPerms(checked) {
    document.querySelectorAll('.new-perm-cb').forEach(cb => {
        cb.checked = checked;
    });
}
</script>
@endsection
