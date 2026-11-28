@extends('layouts.app')
@section('title', 'Riwayat Pembelian - ' . $patient->name)

@section('content')
<div class="space-y-6">
    <!-- Header & Filter Tanggal -->
    <div class="no-print flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <a href="{{ route('patients.index') }}" class="text-xs font-bold text-primary hover:underline">&larr; Kembali ke Database Pasien</a>
            <h2 class="text-2xl font-bold text-slate-800 mt-1">Riwayat Pembelian Pasien</h2>
        </div>

        <form method="GET" action="{{ route('patients.show', $patient) }}" class="flex flex-wrap items-center gap-2">
            <input type="date" name="from" value="{{ $from ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
            <span class="text-xs text-slate-500">s/d</span>
            <input type="date" name="to" value="{{ $to ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold">Filter</button>
            <?php if ($from || $to): ?>
                <a href="{{ route('patients.show', $patient) }}" class="px-3 py-1.5 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">Reset</a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn-primary px-3.5 py-1.5 rounded-lg text-xs font-bold">
                Cetak Riwayat
            </button>
        </form>
    </div>

    <!-- Profil Pasien & Ringkasan -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-100 pb-4 mb-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h3 class="text-xl font-bold text-slate-800">{{ $patient->name }}</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $patient->patient_type === 'Pasien PRB' ? 'bg-indigo-100 text-indigo-800' : ($patient->patient_type === 'Pasien Klinik' ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-700') }}">
                        {{ $patient->patient_type ?? 'Pasien Umum' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    WA / Telp: <strong class="font-mono text-slate-700">{{ $patient->phone_wa ?: '-' }}</strong>
                    &bull; Alamat: <span class="text-slate-700">{{ $patient->address ?: '-' }}</span>
                </p>
            </div>
            <div class="text-xs text-slate-500 md:text-right">
                <div>Kunjungan Terakhir:</div>
                <div class="font-bold text-slate-800 text-sm">
                    {{ $lastVisit ? $lastVisit->format('d/m/Y H:i') : 'Belum pernah transaksi' }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <p class="text-xs text-slate-500 font-semibold">Total Transaksi / Nota</p>
                <p class="text-xl font-bold text-slate-800 mt-0.5">{{ $sales->count() }} <span class="text-xs font-normal text-slate-500">Kali</span></p>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <p class="text-xs text-slate-500 font-semibold">Total Obat / Barang Dibeli</p>
                <p class="text-xl font-bold text-slate-800 mt-0.5">{{ number_format($totalItems, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">Unit</span></p>
            </div>
            <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                <p class="text-xs text-emerald-800 font-semibold">Total Nilai Pembelian</p>
                <p class="text-xl font-bold text-primary mt-0.5">{{ $appSetting->currency_symbol }} {{ number_format($totalSpent, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Daftar Riwayat Transaksi Pembelian -->
    <div class="space-y-4">
        <?php foreach ($sales as $sale): ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="font-mono font-bold text-sm text-slate-800">{{ $sale->invoice_number }}</span>
                    <span class="text-xs text-slate-500">{{ $sale->sale_date->format('d/m/Y H:i') }}</span>
                    <?php if ($sale->billing_target === 'bpjs_prb'): ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800">
                            Klaim BPJS PRB ({{ $sale->billing_status === 'settled' ? 'Lunas' : 'Belum Cair' }})
                        </span>
                    <?php elseif ($sale->billing_target === 'klinik_jkn'): ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-teal-100 text-teal-800">
                            Resep JKN Klinik ({{ $sale->billing_status === 'settled' ? 'Lunas' : 'Belum Dibayar' }})
                        </span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                            Tunai Lunas
                        </span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-3">
                    <span class="font-bold text-sm text-primary">
                        {{ $appSetting->currency_symbol }} {{ number_format($sale->total_amount, 0, ',', '.') }}
                    </span>
                    <?php if (auth()->user()->hasPermission('pos')): ?>
                        <a href="{{ route('pos.receipt', $sale) }}" class="no-print px-2.5 py-1 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold">
                            Lihat Nota
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50/70 text-slate-500 border-b">
                        <tr>
                            <th class="px-4 py-2">Nama Obat / Barang</th>
                            <th class="px-4 py-2">Batch &amp; ED</th>
                            <th class="px-4 py-2 text-center">Qty</th>
                            <th class="px-4 py-2 text-right">Harga Satuan</th>
                            <th class="px-4 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($sale->items as $item): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-slate-800">
                                {{ $item->drug->name ?? '-' }}
                                <?php if (($item->drug->stock_channel ?? 'general') === 'prb'): ?>
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">PRB</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-500">
                                {{ $item->batch->batch_number ?? '-' }}
                                <?php if ($item->batch?->expired_date): ?>
                                    (ED: {{ $item->batch->expired_date->format('d/m/Y') }})
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2.5 text-center font-bold">{{ $item->qty }} {{ $item->drug->unit ?? '' }}</td>
                            <td class="px-4 py-2.5 text-right">{{ number_format($item->sell_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-bold">{{ $appSetting->currency_symbol }} {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($sale->notes || $sale->prescription_path): ?>
            <div class="px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="text-slate-600">
                    <?php if ($sale->notes): ?>
                        <strong>Catatan / Aturan Pakai:</strong> {{ $sale->notes }}
                    <?php endif; ?>
                </div>
                <?php if ($sale->prescription_path): ?>
                    <a href="{{ asset('storage/' . $sale->prescription_path) }}" target="_blank" class="no-print font-bold text-primary hover:underline">
                        Lihat File Resep Dokter
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if ($sales->isEmpty()): ?>
        <div class="bg-white p-8 rounded-xl border border-slate-200 text-center text-sm text-slate-400">
            Belum ada riwayat pembelian untuk pasien ini<?= ($from || $to) ? ' pada rentang tanggal yang dipilih' : '' ?>.
        </div>
        <?php endif; ?>
    </div>
</div>
@endsection
