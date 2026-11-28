@extends('layouts.app')
@section('title', 'Buat Surat Pesanan (PO)')

@section('content')
<div class="max-w-3xl">
    <div class="mb-6">
        <a href="{{ route('purchases.index') }}" class="text-xs font-bold text-primary hover:underline">&larr; Kembali ke Daftar PO</a>
        <h2 class="text-2xl font-bold text-slate-800 mt-1">Buat Surat Pesanan (PO)</h2>
        <p class="text-sm text-slate-500">Pilih jalur pembelian (Umum atau Khusus PRB BPJS) agar stok dan pembelian tidak tercampur.</p>
    </div>

    <form action="{{ route('purchases.store') }}" method="POST" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Jalur Pemesanan *</label>
                <select name="stock_channel" id="po_stock_channel" required onchange="switchPoChannel()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-bold">
                    <option value="general">Jalur Stok Umum</option>
                    <option value="prb">Jalur Khusus PRB (BPJS)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Distributor / PBF *</label>
                <select name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih Distributor --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Pemesanan *</label>
                <input type="date" name="order_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Pesanan (Opsional)</label>
            <input type="text" name="notes" placeholder="Contoh: Pesanan rutin / pengadaan PRB bulanan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="border-t pt-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-800 text-sm">Daftar Obat / Barang Dipesan</h3>
                <button type="button" onclick="addPoRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold">
                    + Tambah Baris Obat
                </button>
            </div>

            <div id="po-items-container" class="space-y-2.5">
                <div class="grid grid-cols-12 gap-2 items-center po-row">
                    <div class="col-span-8">
                        <select name="items[0][drug_id]" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white drug-select">
                            <option value="">-- Pilih Obat Jalur Umum --</option>
                            <?php foreach ($generalDrugs as $drug): ?>
                                <option value="{{ $drug->id }}">{{ $drug->name }} ({{ $drug->unit }})</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-span-3">
                        <input type="number" name="items[0][qty_ordered]" min="1" required placeholder="Qty Pesan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-1 text-right">
                        <button type="button" onclick="this.closest('.po-row').remove()" class="text-rose-600 font-bold text-sm px-2">X</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t flex justify-end gap-3">
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-sm font-bold shadow-sm">
                Simpan Surat Pesanan (PO)
            </button>
        </div>
    </form>
</div>

<script>
let poRowIndex = 1;
const generalOptionsHtml = `
    <option value="">-- Pilih Obat Jalur Umum --</option>
    <?php foreach ($generalDrugs as $drug): ?>
        <option value="{{ $drug->id }}">{{ addslashes($drug->name) }} ({{ addslashes($drug->unit) }})</option>
    <?php endforeach; ?>
`;
const prbOptionsHtml = `
    <option value="">-- Pilih Obat Khusus PRB (BPJS) --</option>
    <?php foreach ($prbDrugs as $drug): ?>
        <option value="{{ $drug->id }}">{{ addslashes($drug->name) }} ({{ addslashes($drug->unit) }})</option>
    <?php endforeach; ?>
`;

function getActiveOptions() {
    return document.getElementById('po_stock_channel').value === 'prb' ? prbOptionsHtml : generalOptionsHtml;
}

function switchPoChannel() {
    const opts = getActiveOptions();
    document.querySelectorAll('.drug-select').forEach(sel => {
        sel.innerHTML = opts;
    });
}

function addPoRow() {
    const container = document.getElementById('po-items-container');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 items-center po-row';
    div.innerHTML = `
        <div class="col-span-8">
            <select name="items[${poRowIndex}][drug_id]" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white drug-select">
                ${getActiveOptions()}
            </select>
        </div>
        <div class="col-span-3">
            <input type="number" name="items[${poRowIndex}][qty_ordered]" min="1" required placeholder="Qty Pesan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="col-span-1 text-right">
            <button type="button" onclick="this.closest('.po-row').remove()" class="text-rose-600 font-bold text-sm px-2">X</button>
        </div>
    `;
    container.appendChild(div);
    poRowIndex++;
}
</script>
@endsection
