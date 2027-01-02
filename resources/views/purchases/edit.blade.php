@extends('layouts.app')
@section('title', $purchase->status === 'ordered' ? 'Edit Surat Pesanan (PO)' : 'Edit Faktur Pembelian')

@section('content')
<div class="max-w-6xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ route('purchases.show', $purchase) }}" class="text-xs font-bold text-primary hover:underline">&larr; Kembali ke Detail PO</a>
            <h2 class="text-2xl font-bold text-slate-800 mt-1">
                {{ $purchase->status === 'ordered' ? 'Edit Surat Pesanan (PO)' : 'Edit Faktur Pembelian' }} — <span class="font-mono text-primary">{{ $purchase->po_number }}</span>
            </h2>
        </div>
    </div>

    @if($purchase->status === 'ordered')
    <!-- FORM EDIT PO (BELUM DITERIMA) -->
    <form action="{{ route('purchases.update', $purchase) }}" method="POST" onsubmit="return validatePoEditForm()" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Jalur Default PO *</label>
                <select name="stock_channel" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-bold">
                    <option value="general" {{ $purchase->stock_channel === 'general' ? 'selected' : '' }}>Jalur Stok Umum</option>
                    <option value="prb" {{ $purchase->stock_channel === 'prb' ? 'selected' : '' }}>Jalur Khusus PRB (BPJS)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Distributor / PBF *</label>
                <select name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ $purchase->supplier_id == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Pemesanan *</label>
                <input type="date" name="order_date" value="{{ $purchase->order_date->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Pesanan</label>
            <input type="text" name="notes" value="{{ $purchase->notes }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="border-t pt-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-800 text-sm">Daftar Obat Dipesan</h3>
                <button type="button" onclick="addPoRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold">+ Tambah Baris</button>
            </div>
            <div id="po-items-container" class="space-y-2.5"></div>
        </div>

        <div class="pt-4 border-t flex justify-end gap-2">
            <a href="{{ route('purchases.show', $purchase) }}" class="px-5 py-2.5 rounded-lg bg-slate-100 text-slate-700 text-sm font-bold">Batal</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-sm font-bold shadow-sm">Simpan Perubahan PO</button>
        </div>
    </form>

    @php
        $poDrugsEditArr = $allDrugs->map(function ($d) {
            return [
                'id' => $d->id,
                'name' => $d->name,
                'maker' => $d->maker ?? '',
                'barcode' => $d->barcode ?? '',
                'unit' => $d->unit ?: 'Strip',
            ];
        })->values();
        $poUnitsEditArr = $units->pluck('name')->values();
        $existingPoItemsArr = $purchase->items->map(function ($it) {
            $d = $it->drug;
            return [
                'drug_id' => $it->drug_id,
                'label' => ($d->name ?? '-') . (!empty($d->maker) ? ' [' . $d->maker . ']' : '') . ' (' . ($d->unit ?? 'Strip') . ')',
                'base_unit' => $d->unit ?? 'Strip',
                'order_unit' => $it->order_unit ?: ($d->unit ?? 'Strip'),
                'conversion_factor' => max(1, (int) ($it->conversion_factor ?? 1)),
                'qty_ordered' => (int) $it->qty_ordered,
            ];
        })->values();
    @endphp
    <script>
    const PO_DRUGS = @json($poDrugsEditArr);
    const PO_UNITS = @json($poUnitsEditArr);
    const EXISTING_ITEMS = @json($existingPoItemsArr);
    let poRowIndex = 0;

    function escHtml(s) { return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function filterDrugDropdown(inputEl) {
        const row = inputEl.closest('.po-row');
        const dropdown = row.querySelector('.drug-dropdown');
        const hiddenId = row.querySelector('.drug-id-input');
        const q = inputEl.value.trim().toLowerCase();
        if (hiddenId.dataset.selectedLabel !== inputEl.value) hiddenId.value = '';
        const matches = q === '' ? PO_DRUGS.slice(0, 30) : PO_DRUGS.filter(d => d.name.toLowerCase().includes(q) || d.maker.toLowerCase().includes(q) || d.barcode.toLowerCase().includes(q)).slice(0, 40);
        dropdown.innerHTML = matches.length === 0
            ? `<div class="px-3 py-2 text-xs text-slate-400">Tidak ada obat cocok</div>`
            : matches.map(d => {
                const label = d.name + (d.maker ? ` [${d.maker}]` : '') + ` (${d.unit})`;
                return `<button type="button" onmousedown="selectDrugOption(this, ${d.id}, '${escHtml(label).replace(/'/g,"\\'")}', '${escHtml(d.unit).replace(/'/g,"\\'")}')" class="w-full text-left px-3 py-2 text-xs hover:bg-cyan-50 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2"><span class="font-semibold text-slate-800">${escHtml(d.name)}${d.maker ? ` <span class='text-cyan-700 font-normal'>[${escHtml(d.maker)}]</span>` : ''}</span><span class="text-[10px] text-slate-500">${escHtml(d.unit)}</span></button>`;
            }).join('');
        dropdown.classList.remove('hidden');
    }
    function selectDrugOption(btn, id, label, baseUnit) {
        const row = btn.closest('.po-row');
        row.querySelector('.drug-search-input').value = label;
        const hiddenId = row.querySelector('.drug-id-input');
        hiddenId.value = id;
        hiddenId.dataset.selectedLabel = label;
        hiddenId.dataset.unit = baseUnit;
        row.querySelector('.drug-dropdown').classList.add('hidden');
    }
    function validatePoEditForm() {
        const rows = document.querySelectorAll('#po-items-container .po-row');
        if (rows.length === 0) { alert('Minimal 1 baris obat.'); return false; }
        for (const r of rows) {
            if (!r.querySelector('.drug-id-input').value) { alert('Pilih obat dari daftar pencarian pada setiap baris.'); return false; }
        }
        return true;
    }
    function addPoRow(preset = null) {
        const idx = poRowIndex++;
        const opts = `<option value="">-- Satuan --</option>` + PO_UNITS.map(u => `<option value="${escHtml(u)}" ${preset && preset.order_unit === u ? 'selected' : ''}>${escHtml(u)}</option>`).join('');
        const div = document.createElement('div');
        div.className = 'po-row p-2.5 rounded-xl border border-slate-200 bg-slate-50/50';
        div.innerHTML = `
            <div class="grid grid-cols-12 gap-2 items-center">
                <div class="col-span-12 md:col-span-5 relative">
                    <input type="hidden" name="items[${idx}][drug_id]" class="drug-id-input" value="${preset ? preset.drug_id : ''}" data-selected-label="${preset ? escHtml(preset.label) : ''}" data-unit="${preset ? escHtml(preset.base_unit) : ''}">
                    <input type="text" autocomplete="off" value="${preset ? escHtml(preset.label) : ''}" placeholder="Ketik nama obat / maker / kode..." onfocus="filterDrugDropdown(this)" oninput="filterDrugDropdown(this)" onblur="setTimeout(() => this.closest('.po-row').querySelector('.drug-dropdown').classList.add('hidden'), 180)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white drug-search-input">
                    <div class="drug-dropdown hidden absolute left-0 right-0 top-full mt-1 z-40 max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-xl shadow-lg"></div>
                </div>
                <div class="col-span-5 md:col-span-2">
                    <select name="items[${idx}][order_unit]" required class="w-full rounded-lg border border-cyan-300 px-2 py-2 text-xs bg-white font-semibold">${opts}</select>
                </div>
                <div class="col-span-3 md:col-span-2">
                    <input type="number" name="items[${idx}][conversion_factor]" value="${preset ? preset.conversion_factor : 1}" min="1" max="10000" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white font-semibold">
                </div>
                <div class="col-span-3 md:col-span-2">
                    <input type="number" name="items[${idx}][qty_ordered]" value="${preset ? preset.qty_ordered : 1}" min="1" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white font-bold">
                </div>
                <div class="col-span-1 text-right">
                    <button type="button" onclick="this.closest('.po-row').remove()" class="text-rose-600 font-bold text-sm px-2">X</button>
                </div>
            </div>
        `;
        document.getElementById('po-items-container').appendChild(div);
    }
    EXISTING_ITEMS.forEach(it => addPoRow(it));
    </script>

    @else
    <!-- FORM EDIT FAKTUR (SUDAH DITERIMA) -->
    <form action="{{ route('purchases.update', $purchase) }}" method="POST" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
        @csrf
        @method('PUT')

        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
            <strong>Perhatian:</strong> Perubahan qty penerimaan, PPN, atau harga beli akan otomatis menyesuaikan stok batch dan total faktur terkait.
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Distributor / PBF *</label>
                <select name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ $purchase->supplier_id == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Faktur</label>
                <input type="text" name="invoice_number" value="{{ $purchase->invoice_number }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Terima *</label>
                <input type="date" name="received_date" value="{{ $purchase->received_date ? $purchase->received_date->format('Y-m-d') : date('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">PPN Faktur *</label>
                @php $curPpn = (int) round((float) ($purchase->ppn_percent ?? 11)); @endphp
                <select name="ppn_percent" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white font-bold">
                    <option value="11" {{ $curPpn === 11 ? 'selected' : '' }}>PPN 11%</option>
                    <option value="12" {{ $curPpn === 12 ? 'selected' : '' }}>PPN 12%</option>
                    <option value="0" {{ $curPpn === 0 ? 'selected' : '' }}>Tanpa PPN (0%)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Pembayaran *</label>
                <select name="payment_status" id="edit_payment_status" onchange="document.getElementById('edit_credit_box').classList.toggle('hidden', this.value !== 'credit')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white font-bold">
                    <option value="paid" {{ $purchase->payment_status === 'paid' ? 'selected' : '' }}>Tunai / Lunas</option>
                    <option value="credit" {{ $purchase->payment_status === 'credit' ? 'selected' : '' }}>Kredit / Tempo</option>
                    <option value="consignment" {{ $purchase->payment_status === 'consignment' ? 'selected' : '' }}>Konsinyasi</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div id="edit_credit_box" class="{{ $purchase->payment_status === 'credit' ? '' : 'hidden' }}">
                <label class="block text-xs font-bold text-amber-800 mb-1">Jangka Waktu Kredit (Hari)</label>
                <input type="number" name="credit_days" value="{{ $purchase->credit_days ?? 30 }}" min="1" max="365" class="w-full rounded-lg border border-amber-400 px-3 py-2 text-xs bg-white font-bold">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Faktur</label>
                <input type="text" name="notes" value="{{ $purchase->notes }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 border-b">
                    <tr>
                        <th class="p-2.5">Obat &amp; Isi</th>
                        <th class="p-2.5">Batch *</th>
                        <th class="p-2.5">Tgl ED *</th>
                        <th class="p-2.5 w-20">Qty Umum</th>
                        <th class="p-2.5 w-20">Qty PRB</th>
                        <th class="p-2.5 w-28">Harga / Kemasan *</th>
                        <th class="p-2.5 w-16">Disc %</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($purchase->items as $idx => $item)
                    @php
                        $conv = max(1, (int) ($item->conversion_factor ?? 1));
                        $packsGen = (int) round(((int) ($item->qty_general ?? 0)) / $conv);
                        $packsPrb = (int) round(((int) ($item->qty_prb ?? 0)) / $conv);
                        if ($packsGen === 0 && $packsPrb === 0 && (int) $item->qty_received > 0) {
                            $packsGen = $purchase->stock_channel === 'prb' ? 0 : (int) $item->qty_received;
                            $packsPrb = $purchase->stock_channel === 'prb' ? (int) $item->qty_received : 0;
                        }
                    @endphp
                    <tr>
                        <td class="p-2.5 font-semibold text-slate-800">
                            {{ $item->drug->name ?? '-' }}
                            <span class="block text-[10px] text-slate-500">
                                Kemasan: {{ $item->order_unit ?: ($item->drug->unit ?? '-') }} &bull; Isi:
                                <input type="number" name="items[{{ $idx }}][conversion_factor]" value="{{ $conv }}" min="1" max="10000" class="w-12 rounded border border-cyan-300 px-1 py-0.5 text-[10px] font-bold">
                            </span>
                            <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                        </td>
                        <td class="p-2.5"><input type="text" name="items[{{ $idx }}][batch_number]" value="{{ $item->batch_number }}" required class="w-24 rounded border border-slate-300 px-2 py-1"></td>
                        <td class="p-2.5"><input type="date" name="items[{{ $idx }}][expired_date]" value="{{ $item->expired_date ? $item->expired_date->format('Y-m-d') : '' }}" required class="rounded border border-slate-300 px-2 py-1"></td>
                        <td class="p-2.5"><input type="number" name="items[{{ $idx }}][qty_general]" value="{{ $packsGen }}" min="0" required class="w-16 rounded border border-slate-300 px-2 py-1"></td>
                        <td class="p-2.5"><input type="number" name="items[{{ $idx }}][qty_prb]" value="{{ $packsPrb }}" min="0" required class="w-16 rounded border border-indigo-300 px-2 py-1"></td>
                        <td class="p-2.5"><input type="number" name="items[{{ $idx }}][buy_price]" value="{{ (float) $item->buy_price }}" step="any" min="0" required class="w-24 rounded border border-slate-300 px-2 py-1"></td>
                        <td class="p-2.5"><input type="number" name="items[{{ $idx }}][discount_percent]" value="{{ (float) ($item->discount_percent ?? 0) }}" step="any" min="0" max="100" class="w-14 rounded border border-slate-300 px-2 py-1"></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t flex justify-end gap-2">
            <a href="{{ route('purchases.show', $purchase) }}" class="px-5 py-2.5 rounded-lg bg-slate-100 text-slate-700 text-sm font-bold">Batal</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-sm font-bold shadow-sm">Simpan Perubahan Faktur</button>
        </div>
    </form>
    @endif
</div>
@endsection
