@extends('layouts.app')
@section('title', 'Buat Surat Pesanan (PO)')

@section('content')
<div class="max-w-5xl">
    <div class="mb-6">
        <a href="{{ route('purchases.index') }}" class="text-xs font-bold text-primary hover:underline">&larr; Kembali ke Daftar PO</a>
        <h2 class="text-2xl font-bold text-slate-800 mt-1">Buat Surat Pesanan (PO)</h2>
        <p class="text-sm text-slate-500">Ketik nama obat / maker / barcode untuk mencari cepat, pilih <strong>Satuan Beli</strong> dan <strong>Isi / Kemasan</strong>.</p>
    </div>

    <form action="{{ route('purchases.store') }}" method="POST" id="po-create-form" onsubmit="return validatePoForm()" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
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
                        Ketik minimal 1 huruf pada kolom obat untuk memfilter daftar secara instan.
                    </p>
                </div>
                <button type="button" onclick="addPoRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold whitespace-nowrap">
                    + Tambah Baris Obat
                </button>
            </div>

            <div class="hidden md:grid grid-cols-12 gap-2 text-[11px] font-bold uppercase text-slate-500 px-1 mb-1.5">
                <div class="col-span-5">Cari &amp; Pilih Obat (Ketik Nama / Maker / Kode)</div>
                <div class="col-span-2">Satuan Beli</div>
                <div class="col-span-2">Isi / Kemasan</div>
                <div class="col-span-2">Qty Pesan</div>
                <div class="col-span-1 text-right">Hapus</div>
            </div>

            <div id="po-items-container" class="space-y-2.5"></div>
        </div>

        <div class="pt-4 border-t flex justify-end gap-3">
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-sm font-bold shadow-sm">
                Simpan Surat Pesanan (PO)
            </button>
        </div>
    </form>
</div>

@php
    $poDrugsArr = $allDrugs->map(function ($d) {
        return [
            'id' => $d->id,
            'name' => $d->name,
            'maker' => $d->maker ?? '',
            'barcode' => $d->barcode ?? '',
            'unit' => $d->unit ?: 'Strip',
        ];
    })->values();
    $poUnitsArr = $units->pluck('name')->values();
@endphp
<script>
const PO_DRUGS = @json($poDrugsArr);

const PO_UNITS = @json($poUnitsArr);
let poRowIndex = 0;

function escHtml(str) {
    return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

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

function filterDrugDropdown(inputEl) {
    const row = inputEl.closest('.po-row');
    const dropdown = row.querySelector('.drug-dropdown');
    const hiddenId = row.querySelector('.drug-id-input');
    const q = inputEl.value.trim().toLowerCase();

    // Reset id if user edits text manually
    if (hiddenId.dataset.selectedLabel !== inputEl.value) {
        hiddenId.value = '';
    }

    const matches = q === ''
        ? PO_DRUGS.slice(0, 30)
        : PO_DRUGS.filter(d =>
            d.name.toLowerCase().includes(q) ||
            d.maker.toLowerCase().includes(q) ||
            d.barcode.toLowerCase().includes(q)
          ).slice(0, 40);

    if (matches.length === 0) {
        dropdown.innerHTML = `<div class="px-3 py-2 text-xs text-slate-400">Tidak ada obat cocok dengan "${escHtml(inputEl.value)}"</div>`;
    } else {
        dropdown.innerHTML = matches.map(d => {
            const label = d.name + (d.maker ? ` [${d.maker}]` : '') + ` (${d.unit})`;
            return `<button type="button" onmousedown="selectDrugOption(this, ${d.id}, '${escHtml(label).replace(/'/g,"\\'")}', '${escHtml(d.unit).replace(/'/g,"\\'")}')"
                class="w-full text-left px-3 py-2 text-xs hover:bg-cyan-50 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                <span class="font-semibold text-slate-800">${escHtml(d.name)}${d.maker ? ` <span class='text-cyan-700 font-normal'>[${escHtml(d.maker)}]</span>` : ''}</span>
                <span class="text-[10px] text-slate-500 shrink-0">${escHtml(d.unit)}</span>
            </button>`;
        }).join('');
    }
    dropdown.classList.remove('hidden');
}

function selectDrugOption(btn, id, label, baseUnit) {
    const row = btn.closest('.po-row');
    const input = row.querySelector('.drug-search-input');
    const hiddenId = row.querySelector('.drug-id-input');
    const dropdown = row.querySelector('.drug-dropdown');
    const unitSel = row.querySelector('.unit-select');

    input.value = label;
    hiddenId.value = id;
    hiddenId.dataset.selectedLabel = label;
    hiddenId.dataset.unit = baseUnit;
    dropdown.classList.add('hidden');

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
    const baseUnit = row.querySelector('.drug-id-input').dataset.unit || '';
    row.querySelector('.factor-input').value = guessDefaultFactor(selectEl.value, baseUnit);
    updateRowPreview(row);
}

function updateRowPreview(row) {
    const hiddenId = row.querySelector('.drug-id-input');
    const unitSel = row.querySelector('.unit-select');
    const factor = Math.max(1, parseInt(row.querySelector('.factor-input').value) || 1);
    const qty = Math.max(0, parseInt(row.querySelector('.qty-input').value) || 0);
    const baseUnit = hiddenId.dataset.unit || 'satuan master';
    const orderUnitLabel = unitSel.value || baseUnit;
    const totalBase = qty * factor;
    row.querySelector('.row-preview').innerHTML =
        `Estimasi masuk stok: <strong>${totalBase.toLocaleString('id-ID')} ${escHtml(baseUnit)}</strong> (${qty} ${escHtml(orderUnitLabel)} &times; isi ${factor} ${escHtml(baseUnit)})`;
}

function validatePoForm() {
    const rows = document.querySelectorAll('#po-items-container .po-row');
    if (rows.length === 0) {
        alert('Tambahkan minimal 1 baris obat.');
        return false;
    }
    for (const row of rows) {
        const idVal = row.querySelector('.drug-id-input').value;
        if (!idVal) {
            alert('Pastikan setiap baris sudah memilih obat dari daftar pencarian.');
            row.querySelector('.drug-search-input').focus();
            return false;
        }
    }
    return true;
}

function addPoRow(preset = null) {
    const container = document.getElementById('po-items-container');
    const idx = poRowIndex++;
    const unitOpts = `<option value="">-- Satuan --</option>` + PO_UNITS.map(u => `<option value="${escHtml(u)}">${escHtml(u)}</option>`).join('');

    const div = document.createElement('div');
    div.className = 'po-row p-2.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-1.5';
    div.innerHTML = `
        <div class="grid grid-cols-12 gap-2 items-center">
            <div class="col-span-12 md:col-span-5 relative">
                <input type="hidden" name="items[${idx}][drug_id]" class="drug-id-input" value="">
                <input type="text" autocomplete="off"
                       placeholder="Ketik nama obat / maker / kode..."
                       onfocus="filterDrugDropdown(this)"
                       oninput="filterDrugDropdown(this)"
                       onblur="setTimeout(() => this.closest('.po-row').querySelector('.drug-dropdown').classList.add('hidden'), 180)"
                       class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white drug-search-input font-medium">
                <div class="drug-dropdown hidden absolute left-0 right-0 top-full mt-1 z-40 max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-xl shadow-lg"></div>
            </div>
            <div class="col-span-5 md:col-span-2">
                <select name="items[${idx}][order_unit]" required onchange="onUnitChange(this)" class="w-full rounded-lg border border-cyan-300 px-2 py-2 text-xs bg-white font-semibold unit-select">
                    ${unitOpts}
                </select>
            </div>
            <div class="col-span-3 md:col-span-2">
                <input type="number" name="items[${idx}][conversion_factor]" value="1" min="1" max="10000" required oninput="updateRowPreview(this.closest('.po-row'))" placeholder="Isi" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white factor-input font-semibold">
            </div>
            <div class="col-span-3 md:col-span-2">
                <input type="number" name="items[${idx}][qty_ordered]" value="1" min="1" required oninput="updateRowPreview(this.closest('.po-row'))" placeholder="Qty" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white qty-input font-bold">
            </div>
            <div class="col-span-1 text-right">
                <button type="button" onclick="this.closest('.po-row').remove()" class="text-rose-600 hover:text-rose-800 font-bold text-sm px-2">X</button>
            </div>
        </div>
        <div class="text-[11px] text-[#0E7490] font-medium px-1 row-preview">
            Ketik &amp; pilih obat serta satuan beli untuk melihat estimasi stok masuk
        </div>
    `;
    container.appendChild(div);
}

// Baris awal otomatis
addPoRow();
</script>
@endsection
