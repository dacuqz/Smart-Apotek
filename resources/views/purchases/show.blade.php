@extends('layouts.app')
@section('title', 'Detail PO & Penerimaan Faktur')

@section('content')
<div class="max-w-6xl space-y-6">
    <div class="no-print flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('purchases.index') }}" class="text-xs font-bold text-primary hover:underline">&larr; Kembali ke Daftar PO</a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('purchases.edit', $purchase) }}" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                {{ $purchase->status === 'ordered' ? 'Edit PO' : 'Edit Faktur' }}
            </a>
            <a href="{{ route('purchases.print-sp', $purchase) }}" target="_blank" class="px-4 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold">
                Cetak SP (16,5&times;21,5cm)
            </a>
            <form action="{{ route('purchases.destroy', $purchase) }}" method="POST" onsubmit="if(!confirm('Hapus dokumen {{ addslashes($purchase->po_number) }}?')) return false; return (prompt('Konfirmasi Ganda: Ketik HAPUS untuk melanjutkan:') || '').trim().toUpperCase() === 'HAPUS';" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                    Hapus {{ $purchase->status === 'ordered' ? 'PO' : 'Faktur' }}
                </button>
            </form>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-xs font-bold">
                Cetak Dokumen
            </button>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4 border-b pb-4">
            <div>
                <h2 class="text-xl font-bold text-slate-800">{{ $appSetting->pharmacy_name }}</h2>
                <p class="text-xs text-slate-500">{{ $appSetting->address }} {{ $appSetting->phone ? '• Telp: ' . $appSetting->phone : '' }}</p>
                <div class="mt-3">
                    <span class="text-xs uppercase font-bold text-slate-400">Kepada Distributor:</span>
                    <p class="font-bold text-slate-800">{{ $purchase->supplier->name ?? '-' }}</p>
                    <p class="text-xs text-slate-500">{{ $purchase->supplier->address ?? '' }}</p>
                </div>
            </div>
            <div class="md:text-right">
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $purchase->status === 'received' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $purchase->status === 'received' ? 'FAKTUR DITERIMA' : 'SURAT PESANAN (PO)' }}
                </span>
                <p class="font-mono font-bold text-base mt-2">{{ $purchase->po_number }}</p>
                <p class="text-xs text-slate-500">Tanggal Pesan: {{ $purchase->order_date->format('d/m/Y') }}</p>
                <?php if ($purchase->invoice_number): ?>
                    <p class="text-xs font-bold text-slate-700 mt-1">No. Faktur: {{ $purchase->invoice_number }}</p>
                <?php endif; ?>
                <?php if ($purchase->received_date): ?>
                    <p class="text-xs text-slate-500">Tanggal Terima: {{ $purchase->received_date->format('d/m/Y') }}</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($purchase->status === 'ordered'): ?>
        <form action="{{ route('purchases.receive', $purchase) }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5">
            @csrf

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 md:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Faktur</label>
                    <input type="text" name="invoice_number" placeholder="FK-2026-001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Terima *</label>
                    <input type="date" name="received_date" id="received_date" value="{{ date('Y-m-d') }}" required onchange="updateDueDatePreview()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">PPN Faktur (%) *</label>
                    <select name="ppn_percent" id="ppn_percent" onchange="recalcInvoice()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                        <option value="11" selected>PPN 11%</option>
                        <option value="12">PPN 12%</option>
                        <option value="0">Tanpa PPN (0%)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pembayaran *</label>
                    <select name="payment_status" id="payment_status" onchange="toggleCreditBox()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                        <option value="paid">Tunai (Langsung Lunas)</option>
                        <option value="credit">Kredit / Tempo</option>
                        <option value="consignment">Konsinyasi (Titip Jual)</option>
                    </select>
                </div>
                <div id="credit-days-box" class="hidden">
                    <label class="block text-xs font-bold text-amber-800 mb-1">Jangka Waktu Kredit (Hari) *</label>
                    <input type="number" name="credit_days" id="credit_days" value="30" min="1" max="365" oninput="updateDueDatePreview()" class="w-full rounded-lg border border-amber-400 px-3 py-2 text-sm bg-white font-bold">
                    <p id="due-date-preview" class="text-[11px] font-semibold text-amber-700 mt-1"></p>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-700 border-b">
                        <tr>
                            <th class="p-2.5">Nama Obat</th>
                            <th class="p-2.5">Batch *</th>
                            <th class="p-2.5">Tgl ED *</th>
                            <th class="p-2.5 w-20 bg-slate-200/70">Qty Umum</th>
                            <th class="p-2.5 w-20 bg-indigo-50 text-indigo-900">Qty PRB</th>
                            <th class="p-2.5 w-28">Harga / Kemasan *</th>
                            <th class="p-2.5 w-16">Disc %</th>
                            <th class="p-2.5 text-right">Modal Net+PPN / Satuan</th>
                            <th class="p-2.5 w-28 bg-emerald-50 text-emerald-900">Harga Jual Baru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($purchase->items as $idx => $item): ?>
                        <?php $lastBuy = $item->drug->batches->sortByDesc('id')->first()?->buy_price ?? 0; ?>
                        <tr class="invoice-row">
                            <td class="p-2.5 font-semibold text-slate-800">
                                {{ $item->drug->name }}
                                <span class="block text-[10px] font-normal text-slate-500">
                                    Kemasan: <strong>{{ $item->order_unit ?: $item->drug->unit }}</strong>
                                    &bull; Isi:
                                    <input type="number" name="items[{{ $idx }}][conversion_factor]" value="{{ max(1, (int) ($item->conversion_factor ?? 1)) }}" min="1" max="10000" oninput="recalcInvoice()" class="w-12 rounded border border-cyan-300 px-1 py-0.5 text-[10px] font-bold text-[#0E7490] bg-white conv-input">
                                    {{ $item->drug->unit }}
                                </span>
                                <span class="block text-[10px] font-normal text-slate-500">
                                    Modal lama: {{ number_format($lastBuy, 0, ',', '.') }}/{{ $item->drug->unit }}
                                </span>
                                <span class="block text-[10px] font-semibold text-[#0891B2] row-base-info" data-unit="{{ $item->drug->unit }}"></span>
                                <input type="hidden" name="items[{{ $idx }}][id]" value="{{ $item->id }}">
                            </td>
                            <td class="p-2.5">
                                <input type="text" name="items[{{ $idx }}][batch_number]" required placeholder="Batch" class="w-24 rounded border border-slate-300 px-2 py-1">
                            </td>
                            <td class="p-2.5">
                                <input type="date" name="items[{{ $idx }}][expired_date]" required class="rounded border border-slate-300 px-2 py-1">
                            </td>
                            <td class="p-2.5 bg-slate-50/70">
                                <input type="number" name="items[{{ $idx }}][qty_general]" value="{{ $purchase->stock_channel === 'prb' ? 0 : $item->qty_ordered }}" min="0" required oninput="recalcInvoice()" class="w-16 rounded border border-slate-300 px-2 py-1 qty-gen-input bg-white">
                            </td>
                            <td class="p-2.5 bg-indigo-50/40">
                                <input type="number" name="items[{{ $idx }}][qty_prb]" value="{{ $purchase->stock_channel === 'prb' ? $item->qty_ordered : 0 }}" min="0" required oninput="recalcInvoice()" class="w-16 rounded border border-indigo-300 px-2 py-1 qty-prb-input bg-white font-semibold text-indigo-900">
                                <input type="hidden" name="items[{{ $idx }}][qty_received]" value="{{ $item->qty_ordered }}" class="qty-input">
                            </td>
                            <td class="p-2.5">
                                <input type="number" name="items[{{ $idx }}][buy_price]" step="any" min="0" required placeholder="0" oninput="recalcInvoice()" class="w-24 rounded border border-slate-300 px-2 py-1 price-input">
                            </td>
                            <td class="p-2.5">
                                <input type="number" name="items[{{ $idx }}][discount_percent]" step="any" min="0" max="100" value="0" oninput="recalcInvoice()" class="w-14 rounded border border-slate-300 px-2 py-1 disc-input">
                            </td>
                            <td class="p-2.5 text-right font-mono font-semibold text-slate-700 row-unit-net">0</td>
                            <td class="p-2.5 bg-emerald-50/60">
                                <input type="number" name="items[{{ $idx }}][new_sell_price]" step="any" min="0" value="{{ (int) $item->drug->sell_price }}" class="w-24 rounded border border-emerald-300 px-2 py-1 font-bold text-emerald-900 bg-white">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <div class="no-print space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Foto / PDF Faktur Pembelian (Opsional)</label>
                        <input type="file" name="invoice_file" accept="image/*,.pdf" class="w-full text-xs text-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Foto Bukti Barang Masuk (Opsional)</label>
                        <input type="file" name="delivery_proof" accept="image/*,.pdf" class="w-full text-xs text-slate-600">
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Bruto:</span>
                        <span id="sum-bruto" class="font-semibold">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Total Diskon:</span>
                        <span id="sum-discount" class="font-semibold">- Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-700 border-t pt-1.5">
                        <span>Dasar Pengenaan Pajak (DPP):</span>
                        <span id="sum-dpp" class="font-semibold">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-700">
                        <span>PPN (<span id="label-ppn">11</span>%):</span>
                        <span id="sum-ppn" class="font-semibold">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-base font-bold text-primary border-t pt-2">
                        <span>Total Tagihan Faktur:</span>
                        <span id="sum-grand">Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="no-print flex justify-end pt-2">
                <button type="submit" class="btn-primary px-6 py-2.5 rounded-lg text-sm font-bold shadow-sm">
                    Konfirmasi Barang Masuk &amp; Simpan Faktur
                </button>
            </div>
        </form>

        <script>
        function toggleCreditBox() {
            const status = document.getElementById('payment_status').value;
            const box = document.getElementById('credit-days-box');
            const input = document.getElementById('credit_days');
            if (status === 'credit') {
                box.classList.remove('hidden');
                input.required = true;
                updateDueDatePreview();
            } else {
                box.classList.add('hidden');
                input.required = false;
            }
        }
        function updateDueDatePreview() {
            const recStr = document.getElementById('received_date').value;
            const days = parseInt(document.getElementById('credit_days').value) || 0;
            const label = document.getElementById('due-date-preview');
            if (recStr && days > 0) {
                const dt = new Date(recStr + 'T00:00:00');
                dt.setDate(dt.getDate() + days);
                label.innerText = 'Jatuh Tempo: ' + dt.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
            } else {
                label.innerText = '';
            }
        }
        function fmtId(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }
        function recalcInvoice() {
            let bruto = 0, discTotal = 0, dppTotal = 0;
            const ppnPct = parseFloat(document.getElementById('ppn_percent').value) || 0;
            document.getElementById('label-ppn').innerText = ppnPct;

            document.querySelectorAll('.invoice-row').forEach(row => {
                const qGen = parseFloat(row.querySelector('.qty-gen-input')?.value) || 0;
                const qPrb = parseFloat(row.querySelector('.qty-prb-input')?.value) || 0;
                const qty = qGen + qPrb;
                const hiddenQty = row.querySelector('.qty-input');
                if (hiddenQty) hiddenQty.value = qty;
                const price = parseFloat(row.querySelector('.price-input').value) || 0;
                const discPct = parseFloat(row.querySelector('.disc-input').value) || 0;

                const lineBruto = qty * price;
                const lineDisc = lineBruto * (discPct / 100);
                const lineDpp = lineBruto - lineDisc;
                const conv = Math.max(1, parseInt(row.querySelector('.conv-input')?.value) || 1);
                const baseGen = qGen * conv;
                const basePrb = qPrb * conv;
                const totalBase = baseGen + basePrb;
                const unitNetPpn = totalBase > 0 ? (lineDpp * (1 + (ppnPct / 100))) / totalBase : 0;

                bruto += lineBruto;
                discTotal += lineDisc;
                dppTotal += lineDpp;
                row.querySelector('.row-unit-net').innerText = Math.round(unitNetPpn).toLocaleString('id-ID');
                const infoEl = row.querySelector('.row-base-info');
                if (infoEl) {
                    const u = infoEl.getAttribute('data-unit') || 'unit';
                    infoEl.innerText = `Masuk stok: ${baseGen} ${u} Umum + ${basePrb} ${u} PRB`;
                }
            });

            const ppnAmt = dppTotal * (ppnPct / 100);
            const grand = dppTotal + ppnAmt;

            document.getElementById('sum-bruto').innerText = fmtId(bruto);
            document.getElementById('sum-discount').innerText = '- ' + fmtId(discTotal);
            document.getElementById('sum-dpp').innerText = fmtId(dppTotal);
            document.getElementById('sum-ppn').innerText = fmtId(ppnAmt);
            document.getElementById('sum-grand').innerText = fmtId(grand);
        }
        </script>

        <?php else: ?>
        <div class="mt-5 overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 border-b">
                    <tr>
                        <th class="p-3">Nama Obat</th>
                        <th class="p-3">Batch &amp; ED</th>
                        <th class="p-3 text-center">Pesan / Terima</th>
                        <th class="p-3 text-right">Harga Faktur</th>
                        <th class="p-3 text-right">Diskon</th>
                        <th class="p-3 text-right">Subtotal (DPP)</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($purchase->items as $item): ?>
                    <tr>
                        <td class="p-3 font-semibold">{{ $item->drug->name }}</td>
                        <td class="p-3 font-mono">{{ $item->batch_number }} (ED: {{ $item->expired_date ? $item->expired_date->format('d/m/Y') : '-' }})</td>
                        <td class="p-3 text-center">{{ $item->qty_ordered }} / <strong>{{ $item->qty_received }}</strong> {{ $item->drug->unit }}</td>
                        <td class="p-3 text-right">{{ number_format($item->buy_price, 0, ',', '.') }}</td>
                        <td class="p-3 text-right text-rose-600">{{ number_format($item->discount_percent, 1, ',', '.') }}% ({{ number_format($item->discount_amount, 0, ',', '.') }})</td>
                        <td class="p-3 text-right font-bold">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
            <div class="space-y-3 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div>
                    <span class="font-bold text-slate-700 block mb-1">Metode &amp; Status Pembayaran:</span>
                    <?php if ($purchase->payment_status === 'paid'): ?>
                        <span class="px-2.5 py-1 rounded-full font-bold bg-emerald-100 text-emerald-800">
                            TUNAI / LUNAS {{ $purchase->paid_date ? '(' . $purchase->paid_date->format('d/m/Y') . ')' : '' }}
                        </span>
                    <?php elseif ($purchase->payment_status === 'credit'): ?>
                        <span class="px-2.5 py-1 rounded-full font-bold bg-amber-100 text-amber-800">
                            KREDIT / TEMPO ({{ $purchase->credit_days ?? '-' }} Hari)
                        </span>
                        <?php if ($purchase->due_date): ?>
                            <?php $daysLeft = (int) now()->startOfDay()->diffInDays($purchase->due_date->startOfDay(), false); ?>
                            <p class="mt-2 font-bold {{ $daysLeft < 0 ? 'text-red-600' : ($daysLeft <= 7 ? 'text-amber-700' : 'text-slate-700') }}">
                                Jatuh Tempo: {{ $purchase->due_date->format('d/m/Y') }}
                                (<?= $daysLeft < 0 ? 'Lewat ' . abs($daysLeft) . ' hari!' : ($daysLeft === 0 ? 'Hari ini!' : 'Sisa ' . $daysLeft . ' hari') ?>)
                            </p>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="px-2.5 py-1 rounded-full font-bold bg-indigo-100 text-indigo-800">
                            KONSINYASI (Titip Jual)
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($purchase->payment_status !== 'paid'): ?>
                <form action="{{ route('purchases.pay', $purchase) }}" method="POST" onsubmit="return confirm('Konfirmasi pelunasan tagihan faktur ini? Nominal akan otomatis dicatat di Kas Keluar.')" class="no-print pt-2 border-t border-slate-200 flex items-center gap-2">
                    @csrf
                    <input type="date" name="paid_date" value="{{ date('Y-m-d') }}" required class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                    <button type="submit" class="btn-primary px-3 py-1.5 rounded text-xs font-bold">
                        Lunasi Tagihan Sekarang
                    </button>
                </form>
                <?php endif; ?>

                <div class="no-print flex flex-wrap gap-2 pt-1">
                    <?php if ($purchase->invoice_file_path): ?>
                        <a href="{{ asset('storage/' . $purchase->invoice_file_path) }}" target="_blank" class="px-3 py-1.5 rounded bg-white border font-bold text-primary hover:underline">
                            Lihat File Faktur
                        </a>
                    <?php endif; ?>
                    <?php if ($purchase->delivery_proof_path): ?>
                        <a href="{{ asset('storage/' . $purchase->delivery_proof_path) }}" target="_blank" class="px-3 py-1.5 rounded bg-white border font-bold text-primary hover:underline">
                            Lihat Bukti Barang
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-600">Subtotal Bruto:</span>
                    <span class="font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($purchase->subtotal_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-rose-600">
                    <span>Total Diskon:</span>
                    <span>- {{ $appSetting->currency_symbol }} {{ number_format($purchase->discount_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t pt-1.5">
                    <span class="text-slate-600">DPP (Setelah Diskon):</span>
                    <span class="font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($purchase->subtotal_amount - $purchase->discount_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600">PPN ({{ number_format($purchase->ppn_percent, 0) }}%):</span>
                    <span class="font-semibold">{{ $appSetting->currency_symbol }} {{ number_format($purchase->ppn_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-base font-bold text-primary border-t pt-2">
                    <span>Total Tagihan Faktur:</span>
                    <span>{{ $appSetting->currency_symbol }} {{ number_format($purchase->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
@endsection
