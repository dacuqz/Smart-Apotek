@extends('layouts.app')
@section('title', 'Buat Surat Pesanan (PO)')

@section('content')
<div class="max-w-5xl">
    <div class="mb-6">
        <a href="{{ route('purchases.index') }}" class="text-xs font-bold text-primary hover:underline">&larr; Kembali ke Daftar PO</a>
        <h2 class="text-2xl font-bold text-slate-800 mt-1">Buat Surat Pesanan (PO)</h2>
        <p class="text-sm text-slate-500">Pilih <strong>Satuan Beli</strong> dari daftar <strong>Satuan Obat</strong> dan tentukan <strong>Isi / Kemasan</strong>. Saat faktur diterima, stok otomatis dikonversi ke satuan master obat.</p>
    </div>

    <form action="{{ route('purchases.store') }}" method="POST" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Jalur Default PO *</label>
                <select name="stock_channel" id="po_stock_channel" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-bold">
                    <option value="general">Jalur Stok Umum</option>
                    <option value="prb">Jalur Khusus PRB (BPJS)</option>
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Saat penerimaan faktur, qty tetap bisa dibagi ke Umum &amp; PRB.</p>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Distributor / PBF *</label>
                <select name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih Distributor --</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                    @endforeach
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
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm">Daftar Obat / Barang Dipesan</h3>
                    <p class="text-[11px] text-slate-500">
                        Pilihan satuan diambil dari menu
                        <a href="{{ route('drug-units.index') }}" class="text-[#0891B2] font-semibold hover:underline">Satuan Obat</a>
                        (tambahkan Box, Karton, Lusin, dll. di sana bila belum ada).
                    </p>
                </div>
                <button type="button" onclick="addPoRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold whitespace-nowrap">
                    + Tambah Baris Obat
                </button>
            </div>

            <div class="hidden md:grid grid-cols-12 gap-2 text-[11px] font-bold uppercase text-slate-500 px-1 mb-1.5">
                <div class="col-span-5">Obat (Satuan Master)</div>
                <div class="col-span-2">Satuan Beli</div>
                <div class="col-span-2">Isi / Kemasan</div>
                <div class="col-span-2">Qty Pesan</div>
                <div class="col-span-1 text-right">Hapus</div>
            </div>

            <div id="po-items-container" class="space-y-2.5">
                <div class="po-row p-2.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-1.5">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-12 md:col-span-5">
                            <select name="items[0][drug_id]" required onchange="onDrugChange(this)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white drug-select">
                                <option value="">-- Pilih Obat --</option>
                                @foreach($allDrugs as $drug)
                                    <option value="{{ $drug->id }}" data-unit="{{ $drug->unit }}">
                                        {{ $drug->name }}{{ $drug->maker ? ' [' . $drug->maker . ']' : '' }} ({{ $drug->unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-5 md:col-span-2">
                            <select name="items[0][order_unit]" required onchange="onUnitChange(this)" class="w-full rounded-lg border border-cyan-300 px-2 py-2 text-xs bg-white font-semibold unit-select">
                                <option value="">-- Satuan --</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->name }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3 md:col-span-2">
                            <input type="number" name="items[0][conversion_factor]" value="1" min="1" max="10000" required oninput="updateRowPreview(this.closest('.po-row'))" placeholder="Isi" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white factor-input font-semibold">
                        </div>
                        <div class="col-span-3 md:col-span-2">
                            <input type="number" name="items[0][qty_ordered]" value="1" min="1" required oninput="updateRowPreview(this.closest('.po-row'))" placeholder="Qty" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white qty-input font-bold">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" onclick="this.closest('.po-row').remove()" class="text-rose-600 hover:text-rose-800 font-bold text-sm px-2">X</button>
                        </div>
                    </div>
                    <div class="text-[11px] text-[#0E7490] font-medium px-1 row-preview">
                        Pilih obat &amp; satuan beli untuk melihat estimasi stok masuk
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
const allDrugOptionsHtml = `
    <option value="">-- Pilih Obat --</option>
    @foreach($allDrugs as $drug)
        <option value="{{ $drug->id }}" data-unit="{{ addslashes($drug->unit) }}">{{ addslashes($drug->name) }}{{ $drug->maker ? ' [' . addslashes($drug->maker) . ']' : '' }} ({{ addslashes($drug->unit) }})</option>
    @endforeach
`;
const allUnitOptionsHtml = `
    <option value="">-- Satuan --</option>
    @foreach($units as $u)
        <option value="{{ addslashes($u->name) }}">{{ addslashes($u->name) }}</option>
    @endforeach
`;

function guessDefaultFactor(unitName, baseUnit) {
    const u = (unitName || '').trim().toLowerCase();
    const b = (baseUnit || '').trim().toLowerCase();
    if (!u || (b && u === b)) return 1;
    if (u.includes('setengah lusin') || u.includes('1/2 lusin')) return 6;
    if (u.includes('lusin')) return 12;
    if (u.includes('karton') || u.includes('dus')) return 24;
    if (u.includes('box') || u.includes('kotak')) return 10;
    return 1;
}

function onDrugChange(drugSel) {
    const row = drugSel.closest('.po-row');
    const unitSel = row.querySelector('.unit-select');
    const baseUnit = drugSel.options[drugSel.selectedIndex]?.getAttribute('data-unit') || '';
    if (!unitSel.value && baseUnit) {
        for (let i = 0; i < unitSel.options.length; i++) {
            if (unitSel.options[i].value.toLowerCase() === baseUnit.toLowerCase()) {
                unitSel.selectedIndex = i;
                break;
            }
        }
    }
    updateRowPreview(row);
}

function onUnitChange(selectEl) {
    const row = selectEl.closest('.po-row');
    const drugSel = row.querySelector('.drug-select');
    const baseUnit = drugSel.options[drugSel.selectedIndex]?.getAttribute('data-unit') || '';
    const factorInput = row.querySelector('.factor-input');
    factorInput.value = guessDefaultFactor(selectEl.value, baseUnit);
    updateRowPreview(row);
}

function updateRowPreview(row) {
    const drugSel = row.querySelector('.drug-select');
    const unitSel = row.querySelector('.unit-select');
    const factor = Math.max(1, parseInt(row.querySelector('.factor-input').value) || 1);
    const qty = Math.max(0, parseInt(row.querySelector('.qty-input').value) || 0);
    const baseUnit = drugSel.options[drugSel.selectedIndex]?.getAttribute('data-unit') || 'satuan master';
    const orderUnitLabel = unitSel.value || baseUnit;
    const totalBase = qty * factor;
    row.querySelector('.row-preview').innerHTML =
        `Estimasi masuk stok: <strong>${totalBase.toLocaleString('id-ID')} ${baseUnit}</strong> (${qty} ${orderUnitLabel} &times; isi ${factor} ${baseUnit})`;
}

function addPoRow() {
    const container = document.getElementById('po-items-container');
    const div = document.createElement('div');
    div.className = 'po-row p-2.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-1.5';
    div.innerHTML = `
        <div class="grid grid-cols-12 gap-2 items-center">
            <div class="col-span-12 md:col-span-5">
                <select name="items[${poRowIndex}][drug_id]" required onchange="onDrugChange(this)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white drug-select">
                    ${allDrugOptionsHtml}
                </select>
            </div>
            <div class="col-span-5 md:col-span-2">
                <select name="items[${poRowIndex}][order_unit]" required onchange="onUnitChange(this)" class="w-full rounded-lg border border-cyan-300 px-2 py-2 text-xs bg-white font-semibold unit-select">
                    ${allUnitOptionsHtml}
                </select>
            </div>
            <div class="col-span-3 md:col-span-2">
                <input type="number" name="items[${poRowIndex}][conversion_factor]" value="1" min="1" max="10000" required oninput="updateRowPreview(this.closest('.po-row'))" placeholder="Isi" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white factor-input font-semibold">
            </div>
            <div class="col-span-3 md:col-span-2">
                <input type="number" name="items[${poRowIndex}][qty_ordered]" value="1" min="1" required oninput="updateRowPreview(this.closest('.po-row'))" placeholder="Qty" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white qty-input font-bold">
            </div>
            <div class="col-span-1 text-right">
                <button type="button" onclick="this.closest('.po-row').remove()" class="text-rose-600 hover:text-rose-800 font-bold text-sm px-2">X</button>
            </div>
        </div>
        <div class="text-[11px] text-[#0E7490] font-medium px-1 row-preview">
            Pilih obat &amp; satuan beli untuk melihat estimasi stok masuk
        </div>
    `;
    container.appendChild(div);
    poRowIndex++;
}
</script>
@endsection
