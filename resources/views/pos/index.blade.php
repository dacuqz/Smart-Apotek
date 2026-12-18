@extends('layouts.app')
@section('title', 'Point of Sales')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Point of Sales</h2>
            <p class="text-sm text-slate-500">Pilih jenis pasien terlebih dahulu agar jalur stok (Umum vs PRB BPJS) dan metode tagihan otomatis menyesuaikan.</p>
        </div>

        <form action="{{ route('pos.store') }}" method="POST" enctype="multipart/form-data" class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-5">
            @csrf

            <!-- Langkah 1: Identitas & Jenis Pasien -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <h3 class="font-bold text-sm text-slate-800">1. Data &amp; Kategori Pasien</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Pasien Terdaftar</label>
                        <select name="patient_id" id="patient_id" onchange="onExistingPatientChange()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="" data-type="Pasien Umum">-- Pasien Baru / Input Manual --</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="{{ $p->id }}" data-type="{{ $p->patient_type ?? 'Pasien Umum' }}">
                                    {{ $p->name }} [{{ $p->patient_type ?? 'Pasien Umum' }}] {{ $p->phone_wa ? '• ' . $p->phone_wa : '' }}
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="new-patient-type-box">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Pasien Baru *</label>
                        <select name="new_patient_type" id="new_patient_type" onchange="syncPatientMode()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-bold">
                            <option value="Pasien Umum">1. Pasien Umum</option>
                            <option value="Pasien PRB">2. Pasien PRB (BPJS Kesehatan)</option>
                            <option value="Pasien Klinik">3. Pasien Klinik</option>
                        </select>
                    </div>
                </div>

                <div id="new-patient-fields" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" name="new_patient_name" placeholder="Nama Pasien (Kosongkan jika umum)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <input type="text" name="new_patient_phone" placeholder="No. HP / WhatsApp" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <input type="text" name="new_patient_address" placeholder="Alamat Pasien" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>

                <!-- Pilihan Jenis Resep Khusus Pasien Klinik -->
                <div id="clinic-rx-box" class="hidden p-3 rounded-lg bg-teal-50 border border-teal-200">
                    <label class="block text-xs font-bold text-teal-900 mb-1.5">Jenis Resep Pasien Klinik *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                        <label class="flex items-center gap-2 p-2 rounded bg-white border border-teal-200 cursor-pointer font-semibold">
                            <input type="radio" name="clinic_prescription_type" value="umum" checked onchange="syncPatientMode()">
                            <span>Resep Umum Klinik (Bayar Langsung)</span>
                        </label>
                        <label class="flex items-center gap-2 p-2 rounded bg-white border border-teal-200 cursor-pointer font-semibold">
                            <input type="radio" name="clinic_prescription_type" value="jkn" onchange="syncPatientMode()">
                            <span>Resep JKN Klinik (Tagihan Akhir Bulan Klinik)</span>
                        </label>
                    </div>
                </div>

                <!-- Info Jalur Stok & Pembayaran Aktif -->
                <div id="mode-banner" class="p-2.5 rounded-lg text-xs font-semibold bg-slate-200/70 text-slate-800">
                    Jalur Stok: STOK UMUM &bull; Pembayaran: TUNAI LANGSUNG
                </div>
            </div>

            <!-- Langkah 2: Daftar Obat / Barang -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-sm text-slate-800">2. Item Obat / Barang</h3>
                    <button type="button" onclick="addSaleRow()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold">
                        + Tambah Item
                    </button>
                </div>

                <div id="sale-items-container" class="space-y-2.5">
                    <div class="grid grid-cols-12 gap-2 items-center sale-row">
                        <div class="col-span-7">
                            <select name="items[0][drug_id]" required onchange="recalcPos()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white pos-drug-select">
                                <option value="" data-price="0">-- Pilih Obat (Stok Umum) --</option>
                                <?php foreach ($drugs->where('stock_channel', 'general') as $drug): ?>
                                    <option value="{{ $drug->id }}" data-price="{{ $drug->sell_price }}" {{ $drug->total_stock <= 0 ? 'disabled' : '' }}>
                                        {{ $drug->name }} (Stok: {{ $drug->total_stock }} {{ $drug->unit }}) - Rp {{ number_format($drug->sell_price, 0, ',', '.') }}
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <input type="number" name="items[0][qty]" value="1" min="1" required oninput="recalcPos()" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm pos-qty-input">
                        </div>
                        <div class="col-span-2 text-right font-bold text-sm pos-row-sub">0</div>
                        <div class="col-span-1 text-right">
                            <button type="button" onclick="this.closest('.sale-row').remove(); recalcPos();" class="text-rose-600 font-bold text-sm px-2">X</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Langkah 3: Resep & Pembayaran -->
            <div class="border-t pt-4 grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Upload Foto / PDF Resep Dokter</label>
                        <input type="file" name="prescription" accept="image/*,.pdf" class="w-full text-xs text-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Aturan Pakai (Opsional)</label>
                        <input type="text" name="notes" placeholder="Contoh: 3x1 sesudah makan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-bold text-slate-700">Total Nilai Obat:</span>
                        <span id="pos-grand-total" class="text-xl font-bold text-primary">Rp 0</span>
                    </div>

                    <div id="cash-payment-box" class="space-y-2 pt-2 border-t">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Uang Dibayar Tunai ({{ $appSetting->currency_symbol }}) *</label>
                            <input type="number" name="paid_amount" id="paid_amount" step="any" min="0" oninput="recalcPos()" placeholder="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base font-bold bg-white">
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-slate-600">Kembalian:</span>
                            <span id="pos-change" class="font-bold text-emerald-700">Rp 0</span>
                        </div>
                    </div>

                    <div id="monthly-billing-box" class="hidden p-3 rounded-lg bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 font-semibold">
                        Transaksi ini tidak dibayar tunai oleh pasien. Nilai tagihan otomatis masuk ke rekap penagihan bulanan.
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-primary px-6 py-3 rounded-xl text-sm font-bold shadow-sm">
                    Simpan Transaksi &amp; Cetak Nota
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Transaksi Terakhir -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm h-fit">
        <h3 class="font-bold text-slate-800 mb-3 text-sm">15 Transaksi Terakhir</h3>
        <div class="space-y-2.5">
            <?php foreach ($recentSales as $s): ?>
            <a href="{{ route('pos.receipt', $s) }}" class="block p-3 rounded-lg border border-slate-100 hover:bg-slate-50">
                <div class="flex justify-between items-center">
                    <span class="font-mono text-xs font-bold text-slate-800">{{ $s->invoice_number }}</span>
                    <span class="text-xs font-bold text-primary">{{ $appSetting->currency_symbol }} {{ number_format($s->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="text-xs text-slate-600 mt-0.5">{{ $s->patient->name ?? 'Pasien Umum' }}</div>
                <div class="mt-1 flex items-center justify-between text-[11px]">
                    <span class="font-semibold text-slate-500">
                        {{ $s->patient_type }}
                        <?= $s->patient_type === 'Pasien Klinik' ? '(' . strtoupper($s->clinic_prescription_type ?? 'umum') . ')' : '' ?>
                    </span>
                    <?php if ($s->billing_target === 'bpjs_prb'): ?>
                        <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold">Tagihan BPJS</span>
                    <?php elseif ($s->billing_target === 'klinik_jkn'): ?>
                        <span class="px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 font-bold">Tagihan Klinik</span>
                    <?php else: ?>
                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Tunai</span>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
let saleRowIndex = 1;
let activeChannel = 'general';

const generalDrugOptions = `
    <option value="" data-price="0">-- Pilih Obat (Stok Umum) --</option>
    <?php foreach ($drugs->where('stock_channel', 'general') as $drug): ?>
        <option value="{{ $drug->id }}" data-price="{{ $drug->sell_price }}" {{ $drug->total_stock <= 0 ? 'disabled' : '' }}>
            {{ addslashes($drug->name) }} (Stok: {{ $drug->total_stock }} {{ addslashes($drug->unit) }}) - Rp {{ number_format($drug->sell_price, 0, ',', '.') }}
        </option>
    <?php endforeach; ?>
`;

const prbDrugOptions = `
    <option value="" data-price="0">-- Pilih Obat Khusus PRB (BPJS) --</option>
    <?php foreach ($drugs->filter(fn($d) => $d->stock_channel === 'prb' || ($d->stock_channel === 'general' && $d->prb_sell_price !== null && (float) $d->prb_sell_price > 0)) as $drug): ?>
        <?php $prbPrice = ($drug->prb_sell_price !== null && (float) $drug->prb_sell_price > 0) ? (float) $drug->prb_sell_price : (float) $drug->sell_price; ?>
        <option value="{{ $drug->id }}" data-price="{{ $prbPrice }}" {{ $drug->total_stock <= 0 ? 'disabled' : '' }}>
            {{ addslashes($drug->name) }} ({{ $drug->stock_channel === 'prb' ? 'Stok PRB' : 'Stok Umum/PRB' }}: {{ $drug->total_stock }} {{ addslashes($drug->unit) }}) - Rp {{ number_format($prbPrice, 0, ',', '.') }}
        </option>
    <?php endforeach; ?>
`;

function onExistingPatientChange() {
    const sel = document.getElementById('patient_id');
    const newTypeBox = document.getElementById('new-patient-type-box');
    const newFields = document.getElementById('new-patient-fields');
    if (sel.value) {
        newTypeBox.classList.add('hidden');
        newFields.classList.add('hidden');
    } else {
        newTypeBox.classList.remove('hidden');
        newFields.classList.remove('hidden');
    }
    syncPatientMode();
}

function getEffectivePatientType() {
    const sel = document.getElementById('patient_id');
    if (sel.value) {
        return sel.options[sel.selectedIndex].getAttribute('data-type') || 'Pasien Umum';
    }
    return document.getElementById('new_patient_type').value;
}

function syncPatientMode() {
    const pType = getEffectivePatientType();
    const clinicBox = document.getElementById('clinic-rx-box');
    const banner = document.getElementById('mode-banner');
    const cashBox = document.getElementById('cash-payment-box');
    const monthlyBox = document.getElementById('monthly-billing-box');
    const paidInput = document.getElementById('paid_amount');

    let newChannel = 'general';
    let isCash = true;

    if (pType === 'Pasien PRB') {
        clinicBox.classList.add('hidden');
        newChannel = 'prb';
        isCash = false;
        banner.className = 'p-2.5 rounded-lg text-xs font-bold bg-indigo-100 text-indigo-900';
        banner.innerText = 'Jalur Stok: KHUSUS PRB (BPJS) • Pembayaran: DITAGIHKAN KE BPJS KESEHATAN SETIAP BULAN';
    } else if (pType === 'Pasien Klinik') {
        clinicBox.classList.remove('hidden');
        const rxType = document.querySelector('input[name="clinic_prescription_type"]:checked')?.value || 'umum';
        newChannel = 'general';
        if (rxType === 'jkn') {
            isCash = false;
            banner.className = 'p-2.5 rounded-lg text-xs font-bold bg-teal-100 text-teal-900';
            banner.innerText = 'Jalur Stok: STOK UMUM • Resep JKN Klinik: DITAGIHKAN KE KLINIK AKHIR BULAN BERJALAN';
        } else {
            isCash = true;
            banner.className = 'p-2.5 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-900';
            banner.innerText = 'Jalur Stok: STOK UMUM • Resep Umum Klinik: BAYAR TUNAI LANGSUNG DI KASIR';
        }
    } else {
        clinicBox.classList.add('hidden');
        newChannel = 'general';
        isCash = true;
        banner.className = 'p-2.5 rounded-lg text-xs font-bold bg-slate-200/80 text-slate-800';
        banner.innerText = 'Jalur Stok: STOK UMUM • Pembayaran: TUNAI LANGSUNG DI KASIR';
    }

    if (isCash) {
        cashBox.classList.remove('hidden');
        monthlyBox.classList.add('hidden');
        paidInput.required = true;
    } else {
        cashBox.classList.add('hidden');
        monthlyBox.classList.remove('hidden');
        paidInput.required = false;
        paidInput.value = '0';
    }

    if (newChannel !== activeChannel) {
        activeChannel = newChannel;
        const opts = activeChannel === 'prb' ? prbDrugOptions : generalDrugOptions;
        document.querySelectorAll('.pos-drug-select').forEach(s => {
            s.innerHTML = opts;
        });
        recalcPos();
    }
}

function addSaleRow() {
    const container = document.getElementById('sale-items-container');
    const opts = activeChannel === 'prb' ? prbDrugOptions : generalDrugOptions;
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 items-center sale-row';
    div.innerHTML = `
        <div class="col-span-7">
            <select name="items[${saleRowIndex}][drug_id]" required onchange="recalcPos()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white pos-drug-select">
                ${opts}
            </select>
        </div>
        <div class="col-span-2">
            <input type="number" name="items[${saleRowIndex}][qty]" value="1" min="1" required oninput="recalcPos()" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm pos-qty-input">
        </div>
        <div class="col-span-2 text-right font-bold text-sm pos-row-sub">0</div>
        <div class="col-span-1 text-right">
            <button type="button" onclick="this.closest('.sale-row').remove(); recalcPos();" class="text-rose-600 font-bold text-sm px-2">X</button>
        </div>
    `;
    container.appendChild(div);
    saleRowIndex++;
}

function recalcPos() {
    let grand = 0;
    document.querySelectorAll('.sale-row').forEach(row => {
        const sel = row.querySelector('.pos-drug-select');
        const price = parseFloat(sel.options[sel.selectedIndex]?.getAttribute('data-price')) || 0;
        const qty = parseInt(row.querySelector('.pos-qty-input').value) || 0;
        const sub = price * qty;
        grand += sub;
        row.querySelector('.pos-row-sub').innerText = sub.toLocaleString('id-ID');
    });

    document.getElementById('pos-grand-total').innerText = 'Rp ' + grand.toLocaleString('id-ID');
    const paid = parseFloat(document.getElementById('paid_amount').value) || 0;
    const change = Math.max(0, paid - grand);
    document.getElementById('pos-change').innerText = 'Rp ' + change.toLocaleString('id-ID');
}

syncPatientMode();
</script>
@endsection
