@extends('layouts.app')
@section('title', 'Laporan Penjualan & Obat Terlaris')

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Laporan Penjualan &amp; Obat Terlaris</h2>
            <p class="text-sm text-slate-500">Pantau rincian penjualan harian serta peringkat obat paling laris dalam 1 bulan dan 3 bulan terakhir.</p>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            <select name="channel" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Semua Jalur Stok</option>
                <option value="general" {{ ($channel ?? '') === 'general' ? 'selected' : '' }}>Stok Umum</option>
                <option value="prb" {{ ($channel ?? '') === 'prb' ? 'selected' : '' }}>Khusus PRB (BPJS)</option>
            </select>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-bold">
                Cetak Laporan
            </button>
        </form>
    </div>

    <!-- Ringkasan Penjualan Hari Ini -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold text-slate-500 uppercase">Transaksi ({{ \Carbon\Carbon::parse($date)->format('d/m/Y') }})</p>
            <p class="text-2xl font-bold mt-1 text-slate-800">{{ $todayTransactionCount }} <span class="text-xs font-normal text-slate-500">Nota</span></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold text-slate-500 uppercase">Total Obat / Barang Terjual</p>
            <p class="text-2xl font-bold mt-1 text-slate-800">{{ number_format($todayTotalQty, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Unit</span></p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 shadow-sm">
            <p class="text-xs font-bold text-primary uppercase">Total Nilai Penjualan</p>
            <p class="text-2xl font-bold mt-1 text-primary">{{ $appSetting->currency_symbol }} {{ number_format($todayTotalRevenue, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Tabel 1: Daftar Penjualan Obat Hari Ini -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-slate-50 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">Daftar Penjualan Obat ({{ \Carbon\Carbon::parse($date)->format('d/m/Y') }})</h3>
            <span class="text-xs text-slate-500">{{ $todayItems->count() }} baris item</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 border-b">
                    <tr>
                        <th class="p-3">Jam &amp; Nota</th>
                        <th class="p-3">Pasien &amp; Kategori</th>
                        <th class="p-3">Nama Obat / Barang</th>
                        <th class="p-3">Batch</th>
                        <th class="p-3 text-center">Qty</th>
                        <th class="p-3 text-right">Harga Satuan</th>
                        <th class="p-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($todayItems as $item): ?>
                    <tr>
                        <td class="p-3">
                            <div class="font-mono font-bold">
                                <a href="{{ route('pos.receipt', $item->sale_id) }}" class="text-primary hover:underline">
                                    {{ $item->sale->invoice_number ?? '-' }}
                                </a>
                            </div>
                            <div class="text-[11px] text-slate-400">{{ $item->sale?->sale_date?->format('H:i') }}</div>
                        </td>
                        <td class="p-3">
                            <div class="font-semibold text-slate-800">{{ $item->sale->patient->name ?? 'Pasien Umum' }}</div>
                            <div class="text-[11px] text-slate-500">
                                {{ $item->sale->patient_type ?? 'Pasien Umum' }}
                                <?php if (($item->sale->billing_target ?? 'cash') === 'bpjs_prb'): ?>
                                    <span class="text-indigo-700 font-bold">&bull; BPJS</span>
                                <?php elseif (($item->sale->billing_target ?? 'cash') === 'klinik_jkn'): ?>
                                    <span class="text-teal-700 font-bold">&bull; JKN Klinik</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="p-3 font-semibold text-slate-800">
                            {{ $item->drug->name ?? '-' }}
                            <?php if (($item->drug->stock_channel ?? 'general') === 'prb'): ?>
                                <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">PRB</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 font-mono text-[11px] text-slate-500">{{ $item->batch->batch_number ?? '-' }}</td>
                        <td class="p-3 text-center font-bold">{{ $item->qty }} {{ $item->drug->unit ?? '' }}</td>
                        <td class="p-3 text-right">{{ number_format($item->sell_price, 0, ',', '.') }}</td>
                        <td class="p-3 text-right font-bold text-slate-800">{{ $appSetting->currency_symbol }} {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($todayItems->isEmpty()): ?>
                    <tr>
                        <td colspan="7" class="p-6 text-center text-slate-400">Belum ada penjualan obat pada tanggal {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel 2 & 3: Obat Paling Laris 1 Bulan & 3 Bulan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Terlaris 1 Bulan (30 Hari Terakhir) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b bg-emerald-50/70">
                <h3 class="font-bold text-emerald-900 text-sm">Top 20 Obat / Barang Paling Laris (1 Bulan Terakhir)</h3>
                <p class="text-[11px] text-emerald-700">Akumulasi 30 hari terakhir berdasarkan jumlah unit terjual.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b">
                        <tr>
                            <th class="p-3 w-10 text-center">#</th>
                            <th class="p-3">Nama Obat / Barang</th>
                            <th class="p-3 text-center">Trx</th>
                            <th class="p-3 text-right">Terjual</th>
                            <th class="p-3 text-right">Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($top1Month as $idx => $row): ?>
                        <tr>
                            <td class="p-3 text-center font-bold {{ $idx < 3 ? 'text-primary' : 'text-slate-400' }}">{{ $idx + 1 }}</td>
                            <td class="p-3 font-semibold text-slate-800">
                                {{ $row->name }}
                                <?php if ($row->stock_channel === 'prb'): ?>
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">PRB</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 text-center text-slate-500">{{ $row->total_trx }}x</td>
                            <td class="p-3 text-right font-bold text-emerald-700">{{ number_format($row->total_qty, 0, ',', '.') }} {{ $row->unit }}</td>
                            <td class="p-3 text-right font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($row->total_revenue, 0, ',', '.') }}</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($top1Month->isEmpty()): ?>
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-400">Belum ada data penjualan dalam 1 bulan terakhir.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Terlaris 3 Bulan (90 Hari Terakhir) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b bg-amber-50/70">
                <h3 class="font-bold text-amber-900 text-sm">Top 20 Obat / Barang Paling Laris (3 Bulan Terakhir)</h3>
                <p class="text-[11px] text-amber-800">Akumulasi 90 hari terakhir untuk membantu perencanaan stok &amp; PO.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b">
                        <tr>
                            <th class="p-3 w-10 text-center">#</th>
                            <th class="p-3">Nama Obat / Barang</th>
                            <th class="p-3 text-center">Trx</th>
                            <th class="p-3 text-right">Terjual</th>
                            <th class="p-3 text-right">Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($top3Months as $idx => $row): ?>
                        <tr>
                            <td class="p-3 text-center font-bold {{ $idx < 3 ? 'text-amber-700' : 'text-slate-400' }}">{{ $idx + 1 }}</td>
                            <td class="p-3 font-semibold text-slate-800">
                                {{ $row->name }}
                                <?php if ($row->stock_channel === 'prb'): ?>
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">PRB</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 text-center text-slate-500">{{ $row->total_trx }}x</td>
                            <td class="p-3 text-right font-bold text-amber-700">{{ number_format($row->total_qty, 0, ',', '.') }} {{ $row->unit }}</td>
                            <td class="p-3 text-right font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($row->total_revenue, 0, ',', '.') }}</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($top3Months->isEmpty()): ?>
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-400">Belum ada data penjualan dalam 3 bulan terakhir.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
