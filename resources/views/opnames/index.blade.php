@extends('layouts.app')
@section('title', 'Stock Opname & Scanner Barcode')

@section('content')
<div class="max-w-5xl space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Stock Opname</h2>
            <p class="text-sm text-slate-500">Scan barcode dengan kamera HP untuk mengecek stok inventory dan menentukan kecocokan atau penyesuaian.</p>
        </div>
        <button type="button" onclick="document.getElementById('manual-opname-box').classList.toggle('hidden')" class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold self-start sm:self-auto">
            Input Manual Tanpa Scan
        </button>
    </div>

    <!-- Notifikasi AJAX Cepat -->
    <div id="opname-toast" class="hidden p-3.5 rounded-xl text-sm font-semibold border"></div>

    <!-- Panel Scanner Barcode Kamera HP -->
    <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Scan Barcode Obat (Kamera HP)</h3>
                <p class="text-xs text-slate-500">Arahkan kamera ke barcode kemasan/rak, atau ketik kode/nama obat di bawah.</p>
            </div>
            <div class="flex gap-2">
                <button type="button" id="btn-start-scan" onclick="startBarcodeScanner()" class="btn-primary px-4 py-2 rounded-lg text-xs font-bold shadow-sm">
                    Mulai Scan Kamera
                </button>
                <button type="button" id="btn-stop-scan" onclick="stopBarcodeScanner()" class="hidden px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                    Hentikan Kamera
                </button>
            </div>
        </div>

        <!-- Viewport Kamera -->
        <div id="scanner-container" class="hidden max-w-md mx-auto overflow-hidden rounded-xl border-2 border-emerald-500 bg-black">
            <div id="barcode-reader" class="w-full"></div>
        </div>

        <!-- Pencarian Cepat Barcode / Nama -->
        <form onsubmit="lookupCode(event)" class="flex gap-2">
            <input type="text" id="barcode-input" placeholder="Hasil scan / ketik kode barcode atau nama obat..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold whitespace-nowrap">
                Cek Stok
            </button>
        </form>

        <!-- Daftar Pilihan jika pencarian nama mengembalikan > 1 obat -->
        <div id="match-list" class="hidden space-y-1.5 border-t pt-3"></div>

        <!-- Kartu Hasil Scan: Tampilkan Stok Inventory & Pilihan Cocok / Penyesuaian -->
        <div id="scan-result-card" class="hidden p-4 rounded-xl bg-slate-50 border-2 border-slate-300 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="res-channel" class="text-[11px] px-2 py-0.5 rounded font-bold bg-slate-200 text-slate-700"></span>
                        <span id="res-barcode" class="font-mono text-xs px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600"></span>
                        <span id="res-category" class="text-xs px-2 py-0.5 rounded bg-sky-100 text-sky-800 font-semibold"></span>
                    </div>
                    <h4 id="res-name" class="text-lg font-bold text-slate-900 mt-1"></h4>
                </div>
                <div class="bg-white px-4 py-2.5 rounded-xl border border-slate-200 text-center min-w-[150px]">
                    <p class="text-[11px] font-bold uppercase text-slate-500">Stok Inventory Saat Ini</p>
                    <p class="text-2xl font-extrabold text-primary mt-0.5">
                        <span id="res-total-stock">0</span>
                        <span id="res-unit" class="text-xs font-semibold text-slate-600"></span>
                    </p>
                </div>
            </div>

            <!-- Pilihan Batch -->
            <div id="res-batch-wrap" class="space-y-1">
                <label for="res-batch-select" class="block text-xs font-bold text-slate-700">Batch yang Dicek:</label>
                <select id="res-batch-select" onchange="onBatchChanged()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white font-semibold"></select>
                <p id="res-no-batch-note" class="hidden text-xs text-amber-700 font-medium">
                    Obat ini belum memiliki data batch (stok sistem 0). Jika disesuaikan, batch opname awal akan dibuat otomatis.
                </p>
            </div>

            <!-- 2 Pilihan Keputusan: Cocok vs Perlu Penyesuaian -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <button type="button" id="btn-match-real" onclick="submitScanOpname('match')" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                    &#10003; Stok Cocok dengan Real
                </button>
                <button type="button" onclick="openAdjustForm()" class="w-full py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold shadow-sm transition">
                    &#9998; Perlu Penyesuaian Stok
                </button>
            </div>

            <!-- Form Penyesuaian (Terbuka saat klik Perlu Penyesuaian) -->
            <div id="adjust-panel" class="hidden p-4 rounded-xl bg-white border border-amber-300 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Opname *</label>
                        <input type="date" id="adj-date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-amber-800 mb-1">Jumlah Stok Fisik Real *</label>
                        <input type="number" id="adj-actual-qty" min="0" oninput="updateDiffPreview()" placeholder="Masukkan jumlah fisik" class="w-full rounded-lg border-2 border-amber-400 px-3 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Selisih (Real - Sistem)</label>
                        <div id="adj-diff-preview" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-700">0</div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Alasan Penyesuaian</label>
                    <input type="text" id="adj-notes" placeholder="Contoh: Barang rusak, kadaluarsa, atau selisih hitung rak" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('adjust-panel').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">Batal</button>
                    <button type="button" id="btn-save-adjust" onclick="submitScanOpname('adjust')" class="btn-primary px-5 py-2 rounded-lg text-xs font-bold shadow-sm">
                        Simpan Penyesuaian Stok
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Input Manual Lama (Tersembunyi secara default, bisa dibuka kapan saja) -->
    <div id="manual-opname-box" class="hidden bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-3">Input Stock Opname Manual</h3>
        <form action="{{ route('opnames.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @csrf
            <input type="hidden" name="mode" value="adjust">
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Obat &amp; Batch *</label>
                <select name="drug_batch_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                    <option value="">-- Pilih Batch Obat --</option>
                    <?php foreach ($batches as $b): ?>
                        <option value="{{ $b->id }}">
                            {{ $b->drug->name ?? '-' }} | Batch: {{ $b->batch_number }} | Stok: {{ $b->stock_qty }} {{ $b->drug->unit ?? '' }}
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal *</label>
                <input type="date" name="opname_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Stok Fisik Real *</label>
                <input type="number" name="actual_qty" min="0" required placeholder="Qty fisik" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <button type="submit" class="btn-primary px-4 py-2 rounded-lg text-xs font-bold">Simpan Opname</button>
            <div class="sm:col-span-2 lg:col-span-5">
                <input type="text" name="notes" placeholder="Catatan penyesuaian (opsional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
        </form>
    </div>

    <!-- Riwayat Stock Opname Terbaru -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800">Riwayat Stock Opname Terbaru (50 Terakhir)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 border-b">
                    <tr>
                        <th class="px-3 py-2.5">Tanggal</th>
                        <th class="px-3 py-2.5">Obat &amp; Batch</th>
                        <th class="px-3 py-2.5 text-right">Stok Sistem</th>
                        <th class="px-3 py-2.5 text-right">Stok Real</th>
                        <th class="px-3 py-2.5 text-right">Selisih</th>
                        <th class="px-3 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="opname-history-body" class="divide-y">
                    <?php foreach ($opnames as $op): ?>
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap">{{ \Carbon\Carbon::parse($op->opname_date)->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">
                            <div class="font-bold text-slate-800">{{ $op->batch->drug->name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500 font-mono">Batch: {{ $op->batch->batch_number ?? '-' }}</div>
                        </td>
                        <td class="px-3 py-2 text-right">{{ $op->system_qty }}</td>
                        <td class="px-3 py-2 text-right font-bold">{{ $op->actual_qty }}</td>
                        <td class="px-3 py-2 text-right font-bold {{ $op->difference_qty == 0 ? 'text-emerald-600' : ($op->difference_qty > 0 ? 'text-sky-600' : 'text-rose-600') }}">
                            {{ $op->difference_qty > 0 ? '+' . $op->difference_qty : $op->difference_qty }}
                        </td>
                        <td class="px-3 py-2 text-slate-600">{{ $op->notes ?? '-' }}</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if ($opnames->isEmpty()): ?>
                    <tr id="empty-history-row"><td colspan="6" class="px-3 py-6 text-center text-slate-400">Belum ada riwayat Stock Opname.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const lookupUrl = "{{ route('opnames.lookup') }}";
const storeUrl = "{{ route('opnames.store') }}";
const csrfToken = "{{ csrf_token() }}";

let qrScanner = null;
let scannerActive = false;
let currentDrug = null;
let currentBatchSystemQty = 0;

function showToast(message, isError = false) {
    const el = document.getElementById('opname-toast');
    el.textContent = message;
    el.className = isError
        ? 'p-3.5 rounded-xl text-sm font-semibold border bg-rose-50 text-rose-800 border-rose-200'
        : 'p-3.5 rounded-xl text-sm font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200';
    el.classList.remove('hidden');
}

async function startBarcodeScanner() {
    if (scannerActive) return;
    if (typeof Html5Qrcode === 'undefined') {
        showToast('Library scanner gagal dimuat. Pastikan koneksi internet aktif.', true);
        return;
    }

    document.getElementById('scanner-container').classList.remove('hidden');
    document.getElementById('btn-start-scan').classList.add('hidden');
    document.getElementById('btn-stop-scan').classList.remove('hidden');

    qrScanner = new Html5Qrcode('barcode-reader');
    try {
        await qrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 150 } },
            (decodedText) => {
                if (navigator.vibrate) navigator.vibrate(100);
                document.getElementById('barcode-input').value = decodedText;
                stopBarcodeScanner();
                fetchDrugByCode(decodedText);
            },
            () => {}
        );
        scannerActive = true;
    } catch (err) {
        stopBarcodeScanner();
        showToast('Kamera tidak dapat diakses: ' + err, true);
    }
}

async function stopBarcodeScanner() {
    if (qrScanner && scannerActive) {
        try { await qrScanner.stop(); } catch (e) {}
        try { await qrScanner.clear(); } catch (e) {}
    }
    scannerActive = false;
    document.getElementById('scanner-container').classList.add('hidden');
    document.getElementById('btn-start-scan').classList.remove('hidden');
    document.getElementById('btn-stop-scan').classList.add('hidden');
}

function lookupCode(e) {
    e.preventDefault();
    const code = document.getElementById('barcode-input').value.trim();
    if (!code) return;
    fetchDrugByCode(code);
}

async function fetchDrugByCode(code) {
    document.getElementById('match-list').classList.add('hidden');
    document.getElementById('scan-result-card').classList.add('hidden');
    document.getElementById('adjust-panel').classList.add('hidden');

    try {
        const res = await fetch(lookupUrl + '?code=' + encodeURIComponent(code), {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();

        if (!data.found) {
            showToast(data.message || 'Obat tidak ditemukan.', true);
            return;
        }

        if (data.exact && data.drug) {
            renderDrugCard(data.drug);
            return;
        }

        // Tampilkan daftar pilihan jika ada beberapa obat cocok
        const listEl = document.getElementById('match-list');
        listEl.innerHTML = '<p class="text-xs font-bold text-slate-600 mb-1">Ditemukan beberapa obat, pilih salah satu:</p>';
        data.matches.forEach(d => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left p-2.5 rounded-lg bg-slate-50 hover:bg-emerald-50 border border-slate-200 text-xs flex justify-between items-center';
            btn.innerHTML = `<span><strong>${d.name}</strong> <span class="text-slate-500 font-mono">(${d.barcode})</span></span><span class="font-bold text-primary">Stok: ${d.total_stock} ${d.unit}</span>`;
            btn.onclick = () => {
                listEl.classList.add('hidden');
                renderDrugCard(d);
            };
            listEl.appendChild(btn);
        });
        listEl.classList.remove('hidden');
    } catch (err) {
        showToast('Gagal mengambil data obat dari server.', true);
    }
}

function renderDrugCard(drug) {
    currentDrug = drug;
    document.getElementById('res-channel').textContent = drug.stock_channel;
    document.getElementById('res-barcode').textContent = drug.barcode;
    document.getElementById('res-category').textContent = drug.category;
    document.getElementById('res-name').textContent = drug.name;
    document.getElementById('res-total-stock').textContent = drug.total_stock;
    document.getElementById('res-unit').textContent = drug.unit;

    const sel = document.getElementById('res-batch-select');
    const noBatchNote = document.getElementById('res-no-batch-note');
    sel.innerHTML = '';

    if (drug.batches && drug.batches.length > 0) {
        sel.classList.remove('hidden');
        noBatchNote.classList.add('hidden');
        drug.batches.forEach(b => {
            const opt = document.createElement('option');
            opt.value = b.id;
            opt.dataset.stock = b.stock_qty;
            opt.textContent = `Batch: ${b.batch_number} | ED: ${b.expired_date} | Stok Batch: ${b.stock_qty} ${drug.unit}`;
            sel.appendChild(opt);
        });
        currentBatchSystemQty = parseInt(drug.batches[0].stock_qty, 10) || 0;
    } else {
        sel.classList.add('hidden');
        noBatchNote.classList.remove('hidden');
        currentBatchSystemQty = 0;
    }

    document.getElementById('adjust-panel').classList.add('hidden');
    document.getElementById('adj-notes').value = '';
    document.getElementById('scan-result-card').classList.remove('hidden');
}

function onBatchChanged() {
    const sel = document.getElementById('res-batch-select');
    const selected = sel.options[sel.selectedIndex];
    currentBatchSystemQty = selected ? (parseInt(selected.dataset.stock, 10) || 0) : 0;
    updateDiffPreview();
}

function openAdjustForm() {
    document.getElementById('adj-actual-qty').value = currentBatchSystemQty;
    updateDiffPreview();
    document.getElementById('adjust-panel').classList.remove('hidden');
    document.getElementById('adj-actual-qty').focus();
}

function updateDiffPreview() {
    const val = parseInt(document.getElementById('adj-actual-qty').value, 10);
    const preview = document.getElementById('adj-diff-preview');
    if (isNaN(val)) {
        preview.textContent = '-';
        return;
    }
    const diff = val - currentBatchSystemQty;
    preview.textContent = (diff > 0 ? '+' : '') + diff + ' ' + (currentDrug?.unit || '');
    preview.className = 'rounded-lg border px-3 py-2 text-sm font-bold ' + (
        diff === 0
            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
            : (diff > 0 ? 'border-sky-200 bg-sky-50 text-sky-700' : 'border-rose-200 bg-rose-50 text-rose-700')
    );
}

async function submitScanOpname(mode) {
    if (!currentDrug) return;

    const sel = document.getElementById('res-batch-select');
    const batchId = (currentDrug.batches && currentDrug.batches.length > 0) ? sel.value : null;
    const actualQty = mode === 'match'
        ? currentBatchSystemQty
        : parseInt(document.getElementById('adj-actual-qty').value, 10);

    if (isNaN(actualQty) || actualQty < 0) {
        showToast('Masukkan jumlah stok fisik real yang valid (minimal 0).', true);
        return;
    }

    const payload = {
        drug_batch_id: batchId,
        drug_id: currentDrug.id,
        opname_date: document.getElementById('adj-date').value || "{{ now()->toDateString() }}",
        actual_qty: actualQty,
        mode: mode,
        notes: mode === 'match' ? '' : document.getElementById('adj-notes').value.trim(),
    };

    try {
        const res = await fetch(storeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();

        if (!res.ok || !data.success) {
            showToast(data.message || 'Gagal menyimpan Stock Opname.', true);
            return;
        }

        showToast(data.message, false);
        prependHistoryRow(data.opname);

        // Reset kartu agar siap scan item berikutnya
        document.getElementById('scan-result-card').classList.add('hidden');
        document.getElementById('adjust-panel').classList.add('hidden');
        document.getElementById('barcode-input').value = '';
        currentDrug = null;
    } catch (err) {
        showToast('Terjadi kesalahan jaringan saat menyimpan.', true);
    }
}

function prependHistoryRow(op) {
    const emptyRow = document.getElementById('empty-history-row');
    if (emptyRow) emptyRow.remove();

    const tbody = document.getElementById('opname-history-body');
    const diffClass = op.difference_qty === 0 ? 'text-emerald-600' : (op.difference_qty > 0 ? 'text-sky-600' : 'text-rose-600');
    const diffText = (op.difference_qty > 0 ? '+' : '') + op.difference_qty;

    const tr = document.createElement('tr');
    tr.className = 'bg-emerald-50/50';
    tr.innerHTML = `
        <td class="px-3 py-2 whitespace-nowrap">${op.date}</td>
        <td class="px-3 py-2">
            <div class="font-bold text-slate-800">${op.drug_name}</div>
            <div class="text-[11px] text-slate-500 font-mono">Batch: ${op.batch_number}</div>
        </td>
        <td class="px-3 py-2 text-right">${op.system_qty}</td>
        <td class="px-3 py-2 text-right font-bold">${op.actual_qty}</td>
        <td class="px-3 py-2 text-right font-bold ${diffClass}">${diffText}</td>
        <td class="px-3 py-2 text-slate-600">${op.notes}</td>
    `;
    tbody.prepend(tr);
}
</script>
@endsection
