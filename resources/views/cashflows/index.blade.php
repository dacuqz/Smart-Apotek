@extends('layouts.app')
@section('title', 'Neraca Keuangan Bulanan & Arus Kas')

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Neraca Keuangan Bulanan &amp; Arus Kas</h2>
            <p class="text-sm text-slate-500">Laporan pemasukan, pembelian obat, biaya operasional (listrik, telepon, gaji), serta posisi aset, piutang &amp; hutang.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('cashflows.index') }}" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            </form>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-bold">
                Cetak Neraca
            </button>
        </div>
    </div>

    <!-- Ringkasan Arus Kas & Laba/Rugi Bersih Bulan Berjalan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold text-emerald-700">TOTAL PEMASUKAN ({{ $month }})</p>
            <p class="text-xl font-bold mt-1 text-emerald-700">{{ $appSetting->currency_symbol }} {{ number_format($totalIn, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold text-amber-700">PEMBELIAN STOK OBAT</p>
            <p class="text-xl font-bold mt-1 text-amber-800">{{ $appSetting->currency_symbol }} {{ number_format($totalStockOut, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs font-bold text-rose-700">BIAYA OPERASIONAL APOTEK</p>
            <p class="text-xl font-bold mt-1 text-rose-700">{{ $appSetting->currency_symbol }} {{ number_format($totalOperationalOut, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border {{ $netMonthlyBalance >= 0 ? 'border-emerald-300 bg-emerald-50/40' : 'border-rose-300 bg-rose-50/40' }} shadow-sm">
            <p class="text-xs font-bold text-slate-700">SURPLUS / DEFISIT BERSIH</p>
            <p class="text-xl font-bold mt-1 {{ $netMonthlyBalance >= 0 ? 'text-primary' : 'text-rose-700' }}">
                {{ $appSetting->currency_symbol }} {{ number_format($netMonthlyBalance, 0, ',', '.') }}
            </p>
        </div>
    </div>

    <!-- Neraca Keuangan Per Bulan (Pendapatan vs Pengeluaran & Posisi Aset/Kewajiban) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Kolom Kiri: Laporan Arus Kas & Biaya Operasional Bulanan -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b bg-slate-50">
                <h3 class="font-bold text-slate-800 text-sm">Rincian Pendapatan &amp; Biaya Bulan {{ $month }}</h3>
            </div>
            <div class="p-4 space-y-4 text-sm">
                <div>
                    <p class="text-xs font-bold uppercase text-emerald-700 mb-1.5">A. Pemasukan Kas</p>
                    <div class="space-y-1 border-l-2 border-emerald-300 pl-3">
                        <?php foreach ($inflowByCategory as $cat => $val): ?>
                        <div class="flex justify-between">
                            <span class="text-slate-600">{{ $cat }}</span>
                            <span class="font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($val, 0, ',', '.') }}</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($inflowByCategory->isEmpty()): ?>
                        <p class="text-xs text-slate-400">Belum ada pemasukan bulan ini.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase text-amber-700 mb-1.5">B. Pembelian Stok Distributor</p>
                    <div class="space-y-1 border-l-2 border-amber-300 pl-3">
                        <?php foreach ($stockByCategory as $cat => $val): ?>
                        <div class="flex justify-between">
                            <span class="text-slate-600">{{ $cat }}</span>
                            <span class="font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($val, 0, ',', '.') }}</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($stockByCategory->isEmpty()): ?>
                        <p class="text-xs text-slate-400">Belum ada pembayaran pembelian stok bulan ini.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <p class="text-xs font-bold uppercase text-rose-700">C. Biaya Operasional (Listrik, Telepon, Gaji, dll.)</p>
                        <a href="{{ route('expenses.index', ['month' => $month]) }}" class="no-print text-[11px] font-bold text-primary hover:underline">+ Input Biaya</a>
                    </div>
                    <div class="space-y-1 border-l-2 border-rose-300 pl-3">
                        <?php foreach ($operationalByCategory as $cat => $val): ?>
                        <div class="flex justify-between">
                            <span class="text-slate-600">{{ $cat }}</span>
                            <span class="font-semibold text-rose-700">{{ $appSetting->currency_symbol }} {{ number_format($val, 0, ',', '.') }}</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($operationalByCategory->isEmpty()): ?>
                        <p class="text-xs text-slate-400">Belum ada biaya operasional diinput bulan ini.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pt-3 border-t flex justify-between font-bold text-base">
                    <span>Selisih Kas Bersih Bulan {{ $month }}:</span>
                    <span class="{{ $netMonthlyBalance >= 0 ? 'text-primary' : 'text-rose-700' }}">
                        {{ $appSetting->currency_symbol }} {{ number_format($netMonthlyBalance, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Neraca Aset Lancar, Piutang & Kewajiban -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b bg-slate-50">
                <h3 class="font-bold text-slate-800 text-sm">Posisi Neraca Aset Stok, Piutang &amp; Hutang Usaha</h3>
            </div>
            <div class="p-4 space-y-4 text-sm">
                <div>
                    <p class="text-xs font-bold uppercase text-primary mb-1.5">Aktiva Lancar (Persediaan &amp; Piutang)</p>
                    <div class="space-y-1.5 border-l-2 border-teal-300 pl-3">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Nilai Persediaan Obat (Modal Batch Aktif)</span>
                            <span class="font-bold">{{ $appSetting->currency_symbol }} {{ number_format($inventoryValue, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Piutang Tagihan BPJS Kesehatan (PRB)</span>
                            <span class="font-bold text-indigo-700">{{ $appSetting->currency_symbol }} {{ number_format($receivableBpjs, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Piutang Tagihan Klinik (Resep JKN)</span>
                            <span class="font-bold text-teal-700">{{ $appSetting->currency_symbol }} {{ number_format($receivableKlinik, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-1 border-t font-bold text-slate-800">
                            <span>Total Aktiva Persediaan &amp; Piutang</span>
                            <span>{{ $appSetting->currency_symbol }} {{ number_format($inventoryValue + $receivableBpjs + $receivableKlinik, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold uppercase text-amber-700 mb-1.5">Kewajiban / Hutang Distributor Belum Lunas</p>
                    <div class="space-y-1.5 border-l-2 border-amber-300 pl-3">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Hutang Faktur Kredit / Tempo Distributor</span>
                            <span class="font-bold text-amber-800">{{ $appSetting->currency_symbol }} {{ number_format($payableCredit, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Faktur Konsinyasi Distributor</span>
                            <span class="font-bold text-slate-700">{{ $appSetting->currency_symbol }} {{ number_format($payableConsignment, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-1 border-t font-bold text-amber-900">
                            <span>Total Kewajiban Distributor</span>
                            <span>{{ $appSetting->currency_symbol }} {{ number_format($payableCredit + $payableConsignment, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Input Mutasi Kas Manual Non-Operasional (Misal: Setor Modal / Kas Masuk Lain) -->
    <div class="no-print bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-700 mb-3">Catat Mutasi Kas Lainnya (Setor Modal / Pemasukan Lain)</h3>
        <form action="{{ route('cashflows.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-2.5">
            @csrf
            <input type="date" name="flow_date" value="{{ date('Y-m-d') }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <select name="type" required class="rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white font-semibold">
                <option value="in">Kas Masuk (+)</option>
                <option value="out">Kas Keluar Lainnya (-)</option>
            </select>
            <input type="text" name="category" required placeholder="Kategori (Misal: Modal Awal)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="number" name="amount" step="any" min="1" required placeholder="Nominal *" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="description" placeholder="Keterangan" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <button type="submit" class="bg-slate-800 text-white px-4 py-2 rounded-lg text-xs font-bold">+ Simpan Mutasi</button>
        </form>
    </div>

    <!-- Jurnal Lengkap Arus Kas Bulan Ini -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm">Jurnal Transaksi Kas Bulan {{ $month }}</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 border-b">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Jenis</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Keterangan</th>
                        <th class="p-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($transactions as $trx): ?>
                    <tr>
                        <td class="p-3">{{ $trx->flow_date->format('d/m/Y') }}</td>
                        <td class="p-3">
                            <?php if ($trx->type === 'in'): ?>
                                <span class="px-2 py-0.5 rounded font-bold bg-emerald-100 text-emerald-800">MASUK</span>
                            <?php elseif ($trx->is_operational): ?>
                                <span class="px-2 py-0.5 rounded font-bold bg-rose-100 text-rose-800">BIAYA OPS</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded font-bold bg-amber-100 text-amber-800">KELUAR STOK</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 font-semibold">{{ $trx->category }}</td>
                        <td class="p-3 text-slate-600">{{ $trx->description ?: '-' }}</td>
                        <td class="p-3 text-right font-bold {{ $trx->type === 'in' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $trx->type === 'in' ? '+' : '-' }} {{ $appSetting->currency_symbol }} {{ number_format($trx->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($transactions->isEmpty()): ?>
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-400">Belum ada transaksi kas pada bulan {{ $month }}.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
