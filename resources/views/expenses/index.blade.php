@extends('layouts.app')
@section('title', 'Pengeluaran Operasional Apotek')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Pengeluaran Operasional Apotek</h2>
            <p class="text-sm text-slate-500">Catat biaya rutin (Listrik, Telepon, Gaji, dll.) agar otomatis terhitung di Neraca Keuangan Bulanan.</p>
        </div>
        <form method="GET" action="{{ route('expenses.index') }}" class="flex items-center gap-2">
            <label class="text-xs font-bold text-slate-600">Periode Bulan:</label>
            <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
        </form>
    </div>

    <!-- Kelola Daftar Jenis Pembayaran Secara Manual -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-700">Daftar Jenis Pembayaran / Biaya Operasional</h3>
                <p class="text-xs text-slate-500">Tambahkan jenis pengeluaran baru secara manual agar muncul di pilihan form pembayaran.</p>
            </div>
            <form action="{{ route('expense-categories.store') }}" method="POST" class="flex gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Contoh: Iuran Sampah, BPJS TK, Internet" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap">
                    + Tambah Jenis
                </button>
            </form>
        </div>

        <div class="flex flex-wrap gap-2">
            <?php foreach ($categories as $cat): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $cat->name }}
                    <form action="{{ route('expense-categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Hapus jenis pembayaran {{ $cat->name }} dari daftar?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="Hapus dari daftar" class="text-slate-400 hover:text-rose-600 font-bold ml-0.5">&times;</button>
                    </form>
                </span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Form Input Pengeluaran Apotek -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-3">Input Pembayaran / Biaya Baru</h3>
        <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Bayar *</label>
                <input type="date" name="flow_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pembayaran *</label>
                <select name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                    <option value="">-- Pilih Jenis --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nominal ({{ $appSetting->currency_symbol }}) *</label>
                <input type="number" name="amount" step="any" min="1" required placeholder="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. Bukti / ID Pelanggan</label>
                <input type="text" name="reference_number" placeholder="Opsional" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan</label>
                <input type="text" name="description" placeholder="Contoh: Tagihan PLN Nov / Gaji Apoteker" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex flex-col justify-between">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Struk / Bukti (Opsional)</label>
                    <input type="file" name="proof_file" accept="image/*,.pdf" class="w-full text-[11px] text-slate-600">
                </div>
                <button type="submit" class="mt-2 w-full btn-primary py-2 px-4 rounded-lg text-xs font-bold shadow-sm">
                    + Simpan Biaya
                </button>
            </div>
        </form>
    </div>

    <!-- Ringkasan Biaya Bulan Ini per Kategori -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden h-fit">
            <div class="p-4 border-b bg-rose-50">
                <h3 class="font-bold text-rose-900 text-sm">Rekap Biaya Bulan {{ $month }}</h3>
                <p class="text-lg font-bold text-rose-700 mt-0.5">{{ $appSetting->currency_symbol }} {{ number_format($totalExpense, 0, ',', '.') }}</p>
            </div>
            <div class="divide-y text-sm">
                <?php foreach ($byCategory as $catName => $subtotal): ?>
                <div class="px-4 py-2.5 flex justify-between items-center">
                    <span class="font-medium text-slate-700">{{ $catName }}</span>
                    <span class="font-bold text-slate-800">{{ $appSetting->currency_symbol }} {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <?php endforeach; ?>
                <?php if ($byCategory->isEmpty()): ?>
                <div class="p-4 text-center text-xs text-slate-400">Belum ada pengeluaran pada bulan {{ $month }}.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabel Rincian Transaksi Pengeluaran -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b bg-slate-50">
                <h3 class="font-bold text-slate-800 text-sm">Rincian Pengeluaran Operasional ({{ $month }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b">
                        <tr>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Jenis Biaya</th>
                            <th class="p-3">Keterangan &amp; Ref</th>
                            <th class="p-3 text-right">Nominal</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($expenses as $exp): ?>
                        <tr>
                            <td class="p-3">{{ $exp->flow_date->format('d/m/Y') }}</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800">
                                    {{ $exp->category }}
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="font-medium text-slate-800">{{ $exp->description ?: '-' }}</div>
                                <?php if ($exp->reference_number): ?>
                                    <div class="text-[11px] font-mono text-slate-500">Ref: {{ $exp->reference_number }}</div>
                                <?php endif; ?>
                                <?php if ($exp->proof_path): ?>
                                    <a href="{{ asset('storage/' . $exp->proof_path) }}" target="_blank" class="text-[11px] font-bold text-primary hover:underline">Lihat Bukti</a>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 text-right font-bold text-rose-700">
                                {{ $appSetting->currency_symbol }} {{ number_format($exp->amount, 0, ',', '.') }}
                            </td>
                            <td class="p-3 text-right">
                                <form action="{{ route('expenses.destroy', $exp) }}" method="POST" onsubmit="return confirm('Hapus catatan biaya ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-bold">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($expenses->isEmpty()): ?>
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-400">Belum ada data pengeluaran operasional pada periode {{ $month }}.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
