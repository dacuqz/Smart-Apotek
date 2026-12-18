@extends('layouts.app')
@section('title', 'Dashboard Interaktif')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/gridstack@10.3.1/dist/gridstack.min.css"/>
<style>
    .grid-stack { margin: -8px; }
    .grid-stack-item-content {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .widget-handle {
        cursor: move;
        user-select: none;
    }
    .grid-stack-static .widget-handle {
        cursor: default;
    }
    .grid-stack-placeholder > .placeholder-content {
        background-color: rgba(16, 185, 129, 0.12) !important;
        border: 2px dashed #10b981 !important;
        border-radius: 1rem !important;
    }
</style>

<!-- Header Dashboard & Kontrol Tata Letak -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
    <div class="flex items-center gap-3">
        <div class="relative shrink-0">
            @if(auth()->user()->avatar_url)
                <img src="{{ auth()->user()->avatar_url }}" alt="Foto Profil" class="w-14 h-14 rounded-full object-cover border-2 border-emerald-400 shadow">
            @else
                <div class="w-14 h-14 rounded-full bg-emerald-500 text-white font-extrabold text-lg flex items-center justify-center uppercase shadow">
                    {{ substr(auth()->user()->name, 0, 2) }}
                </div>
            @endif
        </div>
        <div>
            <h2 class="text-xl font-bold text-slate-800">Ringkasan Hari Ini</h2>
            <p class="text-xs text-slate-500">{{ $appSetting->pharmacy_name }} &mdash; Geser judul panel untuk memindahkan, atau tarik sudut kanan bawah untuk mengubah ukuran.</p>
        </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <label class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold transition shadow-sm cursor-pointer">
                Ganti Foto Profil
                <input type="file" name="avatar" accept="image/*" required onchange="this.form.submit()" class="hidden">
            </label>
        </form>
        <button type="button" id="btn-lock-layout" onclick="toggleLayoutLock()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold transition shadow-sm">
            Kunci Tata Letak
        </button>
        <button type="button" onclick="resetLayout()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white hover:bg-slate-900 text-xs font-bold transition shadow-sm">
            Reset Tata Letak
        </button>
    </div>
</div>

<!-- Area GridStack (Window Bisa Dipindah & Diatur Ukurannya) -->
<div class="grid-stack" id="dashboard-grid">

    <!-- Window 1: 4 Kartu Ringkasan KPI -->
    <div class="grid-stack-item" gs-id="w-kpi" gs-x="0" gs-y="0" gs-w="8" gs-h="3" gs-min-w="4" gs-min-h="2">
        <div class="grid-stack-item-content">
            <div class="widget-handle px-4 py-2 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
                <span class="text-xs font-bold text-slate-700">Ringkasan KPI Hari Ini</span>
                <span class="text-slate-400 text-xs font-mono tracking-widest" title="Geser panel">⋮⋮</span>
            </div>
            <div class="p-3 overflow-y-auto flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 h-full">
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/40 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-[11px] text-slate-500 font-medium">Penjualan Hari Ini</p>
                                <p class="text-base font-extrabold text-slate-800 mt-0.5">{{ $appSetting->currency_symbol }} {{ number_format($todayRevenue, 0, ',', '.') }}</p>
                            </div>
                            <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-[11px] font-bold shrink-0">Rp</span>
                        </div>
                        <p class="text-[11px] font-semibold mt-1.5 {{ $revenueGrowth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $revenueGrowth >= 0 ? '▲ +' : '▼ ' }}{{ $revenueGrowth }}% <span class="text-slate-400 font-normal">vs kemarin</span>
                        </p>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/40 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-[11px] text-slate-500 font-medium">Transaksi</p>
                                <p class="text-base font-extrabold text-slate-800 mt-0.5">{{ $todayTrxCount }}</p>
                            </div>
                            <span class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-[11px] font-bold shrink-0">#</span>
                        </div>
                        <p class="text-[11px] font-semibold mt-1.5 {{ $trxGrowth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $trxGrowth >= 0 ? '▲ +' : '▼ ' }}{{ $trxGrowth }}% <span class="text-slate-400 font-normal">vs kemarin</span>
                        </p>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/40 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-[11px] text-slate-500 font-medium">Pasien Dilayani</p>
                                <p class="text-base font-extrabold text-slate-800 mt-0.5">{{ $todayPatients }}</p>
                            </div>
                            <span class="w-7 h-7 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center text-[11px] font-bold shrink-0">P</span>
                        </div>
                        <p class="text-[11px] font-semibold mt-1.5 {{ $patientGrowth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $patientGrowth >= 0 ? '▲ +' : '▼ ' }}{{ $patientGrowth }}% <span class="text-slate-400 font-normal">vs kemarin</span>
                        </p>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/40 flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-[11px] text-slate-500 font-medium">Rata-rata Nota</p>
                                <p class="text-base font-extrabold text-slate-800 mt-0.5">{{ $appSetting->currency_symbol }} {{ number_format($todayAvgSale, 0, ',', '.') }}</p>
                            </div>
                            <span class="w-7 h-7 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-[11px] font-bold shrink-0">Ø</span>
                        </div>
                        <p class="text-[11px] font-semibold mt-1.5 {{ $avgGrowth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $avgGrowth >= 0 ? '▲ +' : '▼ ' }}{{ $avgGrowth }}% <span class="text-slate-400 font-normal">vs kemarin</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Window 2: Grafik Penjualan Interaktif -->
    <div class="grid-stack-item" gs-id="w-chart" gs-x="0" gs-y="3" gs-w="5" gs-h="6" gs-min-w="3" gs-min-h="4">
        <div class="grid-stack-item-content">
            <div class="widget-handle px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 text-xs font-mono">⋮⋮</span>
                    <h3 class="font-bold text-xs text-slate-800">Grafik Penjualan</h3>
                </div>
                <div class="flex items-center gap-1 bg-slate-200/70 p-0.5 rounded-lg text-[11px]">
                    <button type="button" id="btn-chart-today" onclick="switchSalesChart('today')" class="px-2 py-0.5 rounded-md font-semibold text-slate-600">Hari Ini</button>
                    <button type="button" id="btn-chart-week" onclick="switchSalesChart('week')" class="px-2 py-0.5 rounded-md font-semibold bg-emerald-500 text-white shadow-sm">7 Hari</button>
                </div>
            </div>
            <div class="p-3 flex-1 min-h-0 relative">
                <canvas id="salesOverviewChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Window 3: Obat Terlaris (30 Hari) -->
    <div class="grid-stack-item" gs-id="w-top" gs-x="5" gs-y="3" gs-w="3" gs-h="6" gs-min-w="3" gs-min-h="4">
        <div class="grid-stack-item-content">
            <div class="widget-handle px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 text-xs font-mono">⋮⋮</span>
                    <h3 class="font-bold text-xs text-slate-800">Obat Terlaris (30 Hari)</h3>
                </div>
                <a href="{{ route('reports.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Semua</a>
            </div>
            <div class="p-3.5 overflow-y-auto flex-1 space-y-3">
                <?php foreach ($topProducts as $idx => $tp): ?>
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-xs flex items-center justify-center shrink-0">
                            #{{ $idx + 1 }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $tp->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ number_format($tp->total_qty, 0, ',', '.') }} {{ $tp->unit }}</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-bold text-slate-800">{{ $appSetting->currency_symbol }} {{ number_format($tp->total_revenue, 0, ',', '.') }}</p>
                        <span class="text-[10px] font-bold {{ $tp->stock_channel === 'prb' ? 'text-indigo-600' : 'text-emerald-600' }}">
                            {{ $tp->stock_channel === 'prb' ? 'PRB' : 'Umum' }}
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if ($topProducts->isEmpty()): ?>
                    <p class="text-xs text-slate-400 text-center py-8">Belum ada data penjualan bulan ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Window 4: Transaksi Terakhir -->
    <div class="grid-stack-item" gs-id="w-recent" gs-x="0" gs-y="9" gs-w="4" gs-h="6" gs-min-w="3" gs-min-h="4">
        <div class="grid-stack-item-content">
            <div class="widget-handle px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 text-xs font-mono">⋮⋮</span>
                    <h3 class="font-bold text-xs text-slate-800">Transaksi Terakhir</h3>
                </div>
                <a href="{{ route('reports.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Semua</a>
            </div>
            <div class="p-3.5 overflow-y-auto flex-1 space-y-2">
                <?php foreach ($recentTransactions as $trx): ?>
                <a href="{{ route('pos.receipt', $trx) }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 border border-slate-100 transition">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $trx->patient->name ?? 'Pasien Umum' }}</p>
                        <p class="text-[11px] text-slate-400">{{ $trx->invoice_number }} &bull; {{ $trx->sale_date->format('H:i') }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-xs font-bold text-slate-800">{{ $appSetting->currency_symbol }} {{ number_format($trx->total_amount, 0, ',', '.') }}</p>
                        <?php if ($trx->billing_target === 'bpjs_prb'): ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">BPJS PRB</span>
                        <?php elseif ($trx->billing_target === 'klinik_jkn'): ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-700">Klinik JKN</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Tunai Lunas</span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
                <?php if ($recentTransactions->isEmpty()): ?>
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada transaksi tercatat.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Window 5: Peringatan Stok, ED & Jatuh Tempo -->
    <div class="grid-stack-item" gs-id="w-alerts" gs-x="4" gs-y="9" gs-w="4" gs-h="6" gs-min-w="3" gs-min-h="4">
        <div class="grid-stack-item-content">
            <div class="widget-handle px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 text-xs font-mono">⋮⋮</span>
                    <h3 class="font-bold text-xs text-slate-800">Peringatan Stok, ED &amp; Jatuh Tempo</h3>
                </div>
                <a href="{{ route('drugs.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Stok</a>
            </div>
            <div class="p-3.5 overflow-y-auto flex-1 space-y-2">
                <?php foreach ($dueSoonInvoices as $inv): ?>
                <?php $dLeft = (int) now()->startOfDay()->diffInDays($inv->due_date->startOfDay(), false); ?>
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-rose-50 border border-rose-200/80">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-rose-900 truncate">Faktur {{ $inv->invoice_number ?: $inv->po_number }}</p>
                        <p class="text-[11px] text-rose-700">{{ $inv->supplier->name ?? '-' }} &bull; <?= $dLeft < 0 ? 'Lewat ' . abs($dLeft) . ' hr' : ($dLeft === 0 ? 'Hari ini' : 'Sisa ' . $dLeft . ' hr') ?></p>
                    </div>
                    <a href="{{ route('purchases.show', $inv) }}" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold shrink-0">Lunasi</a>
                </div>
                <?php endforeach; ?>

                <?php foreach ($outOfStockDrugs->take(5) as $d): ?>
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-rose-50/70 border border-rose-200/60">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $d->name }}</p>
                        <p class="text-[11px] text-rose-600 font-semibold">Kritis: Stok habis (0 {{ $d->unit }})</p>
                    </div>
                    <a href="{{ route('purchases.create') }}" class="px-2.5 py-1 rounded-lg bg-rose-500 text-white text-[11px] font-bold shrink-0">PO</a>
                </div>
                <?php endforeach; ?>

                <?php foreach ($bufferStockDrugs->take(5) as $d): ?>
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-amber-50 border border-amber-200/70">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $d->name }}</p>
                        <p class="text-[11px] text-amber-700 font-semibold">Menipis: Sisa {{ $d->total_stock }} {{ $d->unit }} (Min: {{ $d->min_buffer_stock }})</p>
                    </div>
                    <a href="{{ route('purchases.create') }}" class="px-2.5 py-1 rounded-lg bg-amber-500 text-white text-[11px] font-bold shrink-0">Reorder</a>
                </div>
                <?php endforeach; ?>

                <?php foreach ($expiringBatches->take(5) as $b): ?>
                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-orange-50 border border-orange-200/70">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate">{{ $b->drug->name }}</p>
                        <p class="text-[11px] text-orange-700">Batch {{ $b->batch_number }} &bull; ED: {{ $b->expired_date->format('d/m/Y') }}</p>
                    </div>
                    <span class="px-2 py-1 rounded-lg bg-orange-100 text-orange-800 text-[10px] font-bold shrink-0">{{ $b->stock_qty }} {{ $b->drug->unit }}</span>
                </div>
                <?php endforeach; ?>

                <?php if ($dueSoonInvoices->isEmpty() && $outOfStockDrugs->isEmpty() && $bufferStockDrugs->isEmpty() && $expiringBatches->isEmpty()): ?>
                    <p class="text-xs text-slate-400 text-center py-6">Seluruh stok, tanggal ED, dan tagihan aman.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Window 6: Panel Kasir Cepat (Quick Sale) -->
    <div class="grid-stack-item" gs-id="w-quicksale" gs-x="8" gs-y="0" gs-w="4" gs-h="15" gs-min-w="3" gs-min-h="8">
        <div class="grid-stack-item-content">
            <div class="widget-handle px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 text-xs font-mono">⋮⋮</span>
                    <div>
                        <h3 class="font-bold text-xs text-slate-800 leading-tight">Kasir Cepat (Quick Sale)</h3>
                        <p class="text-[10px] text-slate-400">Penjualan tunai cepat Pasien Umum</p>
                    </div>
                </div>
                <a href="{{ route('pos.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Lengkap &rarr;</a>
            </div>

            <div class="p-3.5 flex flex-col flex-1 min-h-0">
                <input type="text" id="qs-search" oninput="filterQuickDrugs()" placeholder="Cari nama obat / barcode..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs mb-2 focus:outline-none focus:border-emerald-400 shrink-0">

                <div class="flex flex-wrap gap-1 mb-2.5 shrink-0">
                    <button type="button" onclick="setQsUnit('all', this)" class="qs-unit-btn px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500 text-white">Semua</button>
                    <?php foreach ($quickSaleUnits->take(6) as $unit): ?>
                        <button type="button" onclick="setQsUnit('{{ addslashes($unit) }}', this)" class="qs-unit-btn px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">{{ $unit }}</button>
                    <?php endforeach; ?>
                </div>

                <!-- Daftar Obat Siap Klik -->
                <div id="qs-drug-list" class="flex-1 min-h-[110px] overflow-y-auto space-y-1.5 mb-3 pr-1 border-b border-slate-100 pb-2">
                    <?php foreach ($quickSaleDrugs as $qd): ?>
                    <div class="qs-drug-item flex items-center justify-between p-2 rounded-xl border border-slate-100 hover:border-emerald-300 hover:bg-emerald-50/40 cursor-pointer transition"
                         data-name="{{ strtolower($qd->name . ' ' . $qd->barcode) }}"
                         data-unit="{{ $qd->unit }}"
                         onclick="addToQuickCart({{ $qd->id }}, '{{ addslashes($qd->name) }}', {{ (float) $qd->sell_price }}, {{ $qd->total_stock }}, '{{ addslashes($qd->unit) }}')">
                        <div class="min-w-0 pr-2">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $qd->name }}</p>
                            <p class="text-[10px] text-slate-400">Stok: {{ $qd->total_stock }} {{ $qd->unit }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs font-bold text-emerald-700">{{ number_format($qd->sell_price, 0, ',', '.') }}</p>
                            <span class="text-[10px] text-emerald-600 font-bold">+ Tambah</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($quickSaleDrugs->isEmpty()): ?>
                        <p class="text-xs text-slate-400 text-center py-4">Belum ada stok obat umum tersedia.</p>
                    <?php endif; ?>
                </div>

                <!-- Keranjang Belanja -->
                <form action="{{ route('pos.store') }}" method="POST" id="qs-form" class="space-y-2.5 shrink-0">
                    @csrf
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold text-slate-700">Keranjang (<span id="qs-count">0</span> item)</p>
                        <button type="button" onclick="clearQuickCart()" class="text-[11px] text-rose-500 hover:underline font-semibold">Kosongkan</button>
                    </div>

                    <div id="qs-cart-items" class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                        <p class="text-xs text-slate-400 text-center py-3 bg-slate-50 rounded-xl">Klik obat di atas untuk menambah.</p>
                    </div>

                    <div id="qs-hidden-inputs"></div>

                    <div class="pt-2 border-t border-slate-100 space-y-1.5 text-xs">
                        <div class="flex justify-between items-center text-sm font-extrabold text-slate-800">
                            <span>Total Bayar</span>
                            <span id="qs-total" class="text-emerald-700">{{ $appSetting->currency_symbol }} 0</span>
                        </div>
                        <input type="number" name="paid_amount" id="qs-paid" min="0" step="any" oninput="updateQsChange()" placeholder="Uang diterima ({{ $appSetting->currency_symbol }})" class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold bg-slate-50">
                        <div class="flex justify-between text-[11px] text-slate-500">
                            <span>Kembalian:</span>
                            <span id="qs-change" class="font-bold text-emerald-700">{{ $appSetting->currency_symbol }} 0</span>
                        </div>
                    </div>

                    <button type="submit" id="qs-submit-btn" disabled class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 disabled:bg-slate-300 text-white text-xs font-bold shadow-sm transition">
                        Proses Pembayaran &amp; Cetak Nota
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gridstack@10.3.1/dist/gridstack-all.js"></script>
<script>
// 1. Inisialisasi Chart.js
const chartPayload = {
    week: {
        labels: @json($weekLabels),
        total: @json($weekTotalData),
        cash: @json($weekCashData)
    },
    today: {
        labels: @json($todayLabels),
        total: @json($todayTotalData),
        cash: @json($todayCashData)
    }
};

const ctx = document.getElementById('salesOverviewChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: chartPayload.week.labels,
        datasets: [
            {
                label: 'Total Penjualan',
                data: chartPayload.week.total,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.08)',
                borderWidth: 2.5,
                tension: 0.4,
                fill: true,
                pointRadius: 3
            },
            {
                label: 'Penjualan Tunai',
                data: chartPayload.week.cash,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.08)',
                borderWidth: 2.5,
                tension: 0.4,
                fill: true,
                pointRadius: 3
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
        },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } } },
            x: { grid: { display: false }, ticks: { font: { size: 10 } } }
        }
    }
});

function switchSalesChart(mode) {
    salesChart.data.labels = chartPayload[mode].labels;
    salesChart.data.datasets[0].data = chartPayload[mode].total;
    salesChart.data.datasets[1].data = chartPayload[mode].cash;
    salesChart.update();

    const btnToday = document.getElementById('btn-chart-today');
    const btnWeek = document.getElementById('btn-chart-week');
    if (mode === 'today') {
        btnToday.className = 'px-2 py-0.5 rounded-md font-semibold bg-emerald-500 text-white shadow-sm';
        btnWeek.className = 'px-2 py-0.5 rounded-md font-semibold text-slate-600';
    } else {
        btnWeek.className = 'px-2 py-0.5 rounded-md font-semibold bg-emerald-500 text-white shadow-sm';
        btnToday.className = 'px-2 py-0.5 rounded-md font-semibold text-slate-600';
    }
}

// 2. Inisialisasi GridStack (Drag & Resize Window + Auto-Save)
const LAYOUT_KEY = 'apotek_dashboard_layout_u{{ auth()->id() }}';
const LOCK_KEY = 'apotek_dashboard_locked_u{{ auth()->id() }}';

const grid = GridStack.init({
    column: 12,
    cellHeight: 55,
    margin: 8,
    float: true,
    handle: '.widget-handle',
    resizable: { handles: 'se, sw, e, s' },
    animate: true
}, '#dashboard-grid');

// Muat tata letak tersimpan
const savedLayout = localStorage.getItem(LAYOUT_KEY);
if (savedLayout) {
    try {
        const nodes = JSON.parse(savedLayout);
        grid.batchUpdate();
        nodes.forEach(item => {
            const el = document.querySelector(`.grid-stack-item[gs-id="${item.id}"]`);
            if (el) {
                grid.update(el, { x: item.x, y: item.y, w: item.w, h: item.h });
            }
        });
        grid.batchUpdate(false);
    } catch (e) {}
}

function saveLayout() {
    const data = grid.getGridItems().map(el => {
        const n = el.gridstackNode;
        return { id: el.getAttribute('gs-id'), x: n.x, y: n.y, w: n.w, h: n.h };
    });
    localStorage.setItem(LAYOUT_KEY, JSON.stringify(data));
}

grid.on('change resizestop dragstop', function () {
    saveLayout();
    setTimeout(() => salesChart.resize(), 120);
});

let isLayoutLocked = localStorage.getItem(LOCK_KEY) === '1';
function applyLockState() {
    grid.setStatic(isLayoutLocked);
    const btn = document.getElementById('btn-lock-layout');
    if (isLayoutLocked) {
        btn.innerText = 'Buka Kunci Tata Letak';
        btn.className = 'px-3 py-1.5 rounded-lg bg-amber-100 border border-amber-300 text-amber-900 hover:bg-amber-200 text-xs font-bold transition shadow-sm';
    } else {
        btn.innerText = 'Kunci Tata Letak';
        btn.className = 'px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold transition shadow-sm';
    }
}
applyLockState();

function toggleLayoutLock() {
    isLayoutLocked = !isLayoutLocked;
    localStorage.setItem(LOCK_KEY, isLayoutLocked ? '1' : '0');
    applyLockState();
}

function resetLayout() {
    localStorage.removeItem(LAYOUT_KEY);
    localStorage.removeItem(LOCK_KEY);
    window.location.reload();
}

// 3. Logika Kasir Cepat (Quick Sale)
let qsCart = [];
let activeQsUnit = 'all';

function setQsUnit(unit, btnEl) {
    activeQsUnit = unit;
    document.querySelectorAll('.qs-unit-btn').forEach(b => {
        b.className = 'qs-unit-btn px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200';
    });
    btnEl.className = 'qs-unit-btn px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500 text-white';
    filterQuickDrugs();
}

function filterQuickDrugs() {
    const q = (document.getElementById('qs-search').value || '').toLowerCase();
    document.querySelectorAll('.qs-drug-item').forEach(el => {
        const matchText = el.getAttribute('data-name').includes(q);
        const matchUnit = activeQsUnit === 'all' || el.getAttribute('data-unit') === activeQsUnit;
        el.style.display = (matchText && matchUnit) ? 'flex' : 'none';
    });
}

function addToQuickCart(id, name, price, maxStock, unit) {
    const existing = qsCart.find(i => i.id === id);
    if (existing) {
        if (existing.qty < maxStock) existing.qty++;
    } else {
        qsCart.push({ id, name, price, maxStock, unit, qty: 1 });
    }
    renderQuickCart();
}

function updateQsQty(id, delta) {
    const item = qsCart.find(i => i.id === id);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) {
        qsCart = qsCart.filter(i => i.id !== id);
    } else if (item.qty > item.maxStock) {
        item.qty = item.maxStock;
    }
    renderQuickCart();
}

function clearQuickCart() {
    qsCart = [];
    renderQuickCart();
}

function renderQuickCart() {
    const box = document.getElementById('qs-cart-items');
    const hidden = document.getElementById('qs-hidden-inputs');
    const submitBtn = document.getElementById('qs-submit-btn');

    document.getElementById('qs-count').innerText = qsCart.reduce((acc, i) => acc + i.qty, 0);

    if (qsCart.length === 0) {
        box.innerHTML = '<p class="text-xs text-slate-400 text-center py-3 bg-slate-50 rounded-xl">Klik obat di atas untuk menambah.</p>';
        hidden.innerHTML = '';
        document.getElementById('qs-total').innerText = '{{ $appSetting->currency_symbol }} 0';
        submitBtn.disabled = true;
        updateQsChange();
        return;
    }

    let html = '';
    let hiddenHtml = '';
    let total = 0;

    qsCart.forEach((item, idx) => {
        const sub = item.qty * item.price;
        total += sub;
        html += `
            <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-100">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">${item.name}</p>
                    <div class="flex items-center gap-1.5 mt-1">
                        <button type="button" onclick="updateQsQty(${item.id}, -1)" class="w-5 h-5 rounded bg-white border text-xs font-bold">-</button>
                        <span class="text-xs font-bold px-1">${item.qty}</span>
                        <button type="button" onclick="updateQsQty(${item.id}, 1)" class="w-5 h-5 rounded bg-white border text-xs font-bold">+</button>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-xs font-bold text-slate-800">${sub.toLocaleString('id-ID')}</p>
                    <button type="button" onclick="updateQsQty(${item.id}, -9999)" class="text-[10px] text-rose-500 font-semibold mt-1">Hapus</button>
                </div>
            </div>
        `;
        hiddenHtml += `
            <input type="hidden" name="items[${idx}][drug_id]" value="${item.id}">
            <input type="hidden" name="items[${idx}][qty]" value="${item.qty}">
        `;
    });

    box.innerHTML = html;
    hidden.innerHTML = hiddenHtml;
    document.getElementById('qs-total').innerText = '{{ $appSetting->currency_symbol }} ' + total.toLocaleString('id-ID');
    document.getElementById('qs-paid').value = total;
    submitBtn.disabled = false;
    updateQsChange();
}

function updateQsChange() {
    const total = qsCart.reduce((acc, i) => acc + (i.qty * i.price), 0);
    const paid = parseFloat(document.getElementById('qs-paid').value) || 0;
    const change = Math.max(0, paid - total);
    document.getElementById('qs-change').innerText = '{{ $appSetting->currency_symbol }} ' + change.toLocaleString('id-ID');
}
</script>
@endsection
