@extends('layouts.app')
@section('title', 'Tagihan Bulanan BPJS & Klinik')

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Rekap Tagihan Bulanan BPJS (PRB) &amp; Klinik (JKN)</h2>
            <p class="text-sm text-slate-500">Penagihan obat Pasien PRB ke BPJS Kesehatan dan Resep JKN ke Klinik pada akhir bulan berjalan.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('receivables.index') }}" class="flex gap-2">
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            </form>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-bold">
                Cetak Rekap
            </button>
        </div>
    </div>

    <!-- Bagian 1: Tagihan Bulanan BPJS Kesehatan (Pasien PRB) -->
    <?php
        $prbTotal = $prbSales->sum('total_amount');
        $prbUnbilled = $prbSales->where('billing_status', 'unbilled')->sum('total_amount');
    ?>
    <div class="bg-white rounded-xl border border-indigo-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-indigo-50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h3 class="font-bold text-indigo-900">1. Tagihan Bulanan BPJS Kesehatan (Pasien PRB) &mdash; Periode {{ $month }}</h3>
                <p class="text-xs text-indigo-700">
                    Total Klaim: <strong>{{ $appSetting->currency_symbol }} {{ number_format($prbTotal, 0, ',', '.') }}</strong>
                    &bull; Belum Cair: <strong>{{ $appSetting->currency_symbol }} {{ number_format($prbUnbilled, 0, ',', '.') }}</strong>
                </p>
            </div>
            <?php if ($prbUnbilled > 0): ?>
            <form action="{{ route('receivables.settle') }}" method="POST" onsubmit="return confirm('Konfirmasi pencairan pembayaran BPJS Kesehatan (PRB) periode {{ $month }}?')" class="no-print flex items-center gap-2">
                @csrf
                <input type="hidden" name="billing_target" value="bpjs_prb">
                <input type="hidden" name="billed_month" value="{{ $month }}">
                <input type="date" name="settled_date" value="{{ date('Y-m-d') }}" required class="rounded border border-indigo-300 px-2.5 py-1.5 text-xs bg-white">
                <button type="submit" class="btn-primary px-3 py-1.5 rounded text-xs font-bold">
                    Konfirmasi Bayar BPJS
                </button>
            </form>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b text-slate-600">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">No. Nota</th>
                        <th class="p-3">Nama Pasien PRB</th>
                        <th class="p-3">Rincian Obat PRB</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($prbSales as $sale): ?>
                    <tr>
                        <td class="p-3">{{ $sale->sale_date->format('d/m/Y') }}</td>
                        <td class="p-3 font-mono font-bold">
                            <a href="{{ route('pos.receipt', $sale) }}" class="text-primary hover:underline">{{ $sale->invoice_number }}</a>
                        </td>
                        <td class="p-3 font-semibold">{{ $sale->patient->name ?? '-' }}</td>
                        <td class="p-3">
                            <?php foreach ($sale->items as $it): ?>
                                <div>{{ $it->drug->name }} ({{ $it->qty }} {{ $it->drug->unit }})</div>
                            <?php endforeach; ?>
                        </td>
                        <td class="p-3">
                            <?php if ($sale->billing_status === 'settled'): ?>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">LUNAS ({{ $sale->settled_date?->format('d/m/Y') }})</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">BELUM CAIR</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-right font-bold">{{ $appSetting->currency_symbol }} {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($prbSales->isEmpty()): ?>
                    <tr><td colspan="6" class="p-4 text-center text-slate-400">Tidak ada transaksi Pasien PRB pada periode {{ $month }}.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bagian 2: Tagihan Akhir Bulan Klinik (Resep JKN) -->
    <?php
        $klinikTotal = $klinikJknSales->sum('total_amount');
        $klinikUnbilled = $klinikJknSales->where('billing_status', 'unbilled')->sum('total_amount');
    ?>
    <div class="bg-white rounded-xl border border-teal-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-teal-50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h3 class="font-bold text-teal-900">2. Tagihan Akhir Bulan Klinik (Resep JKN) &mdash; Periode {{ $month }}</h3>
                <p class="text-xs text-teal-700">
                    Total Tagihan: <strong>{{ $appSetting->currency_symbol }} {{ number_format($klinikTotal, 0, ',', '.') }}</strong>
                    &bull; Belum Dibayar Klinik: <strong>{{ $appSetting->currency_symbol }} {{ number_format($klinikUnbilled, 0, ',', '.') }}</strong>
                </p>
            </div>
            <?php if ($klinikUnbilled > 0): ?>
            <form action="{{ route('receivables.settle') }}" method="POST" onsubmit="return confirm('Konfirmasi pelunasan tagihan Resep JKN dari Klinik periode {{ $month }}?')" class="no-print flex items-center gap-2">
                @csrf
                <input type="hidden" name="billing_target" value="klinik_jkn">
                <input type="hidden" name="billed_month" value="{{ $month }}">
                <input type="date" name="settled_date" value="{{ date('Y-m-d') }}" required class="rounded border border-teal-300 px-2.5 py-1.5 text-xs bg-white">
                <button type="submit" class="btn-primary px-3 py-1.5 rounded text-xs font-bold">
                    Konfirmasi Bayar Klinik
                </button>
            </form>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b text-slate-600">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">No. Nota</th>
                        <th class="p-3">Nama Pasien Klinik</th>
                        <th class="p-3">Rincian Obat Resep JKN</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($klinikJknSales as $sale): ?>
                    <tr>
                        <td class="p-3">{{ $sale->sale_date->format('d/m/Y') }}</td>
                        <td class="p-3 font-mono font-bold">
                            <a href="{{ route('pos.receipt', $sale) }}" class="text-primary hover:underline">{{ $sale->invoice_number }}</a>
                        </td>
                        <td class="p-3 font-semibold">{{ $sale->patient->name ?? '-' }}</td>
                        <td class="p-3">
                            <?php foreach ($sale->items as $it): ?>
                                <div>{{ $it->drug->name }} ({{ $it->qty }} {{ $it->drug->unit }})</div>
                            <?php endforeach; ?>
                        </td>
                        <td class="p-3">
                            <?php if ($sale->billing_status === 'settled'): ?>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">LUNAS ({{ $sale->settled_date?->format('d/m/Y') }})</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">BELUM DIBAYAR</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-right font-bold">{{ $appSetting->currency_symbol }} {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($klinikJknSales->isEmpty()): ?>
                    <tr><td colspan="6" class="p-4 text-center text-slate-400">Tidak ada transaksi Resep JKN Klinik pada periode {{ $month }}.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
