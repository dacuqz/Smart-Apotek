@extends('layouts.app')
@section('title', 'Master Obat, Kategori & Jalur Stok')

@section('content')
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Master Obat, Kategori &amp; Harga</h2>
        <p class="text-sm text-slate-500">Total terdaftar: <strong>{{ number_format($drugs->total(), 0, ',', '.') }}</strong> item obat/barang.</p>
    </div>

    <form method="GET" action="{{ route('drugs.index') }}" class="flex flex-wrap gap-2">
        <select name="category" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white max-w-[180px]">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="{{ $cat->name }}" {{ ($categoryFilter ?? '') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
            <?php endforeach; ?>
        </select>
        <select name="maker" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white max-w-[180px]">
            <option value="">Semua Maker</option>
            <option value="none" {{ ($makerFilter ?? '') === 'none' ? 'selected' : '' }}>-- Tanpa Maker --</option>
            <?php foreach ($makers as $mk): ?>
                <option value="{{ $mk->name }}" {{ ($makerFilter ?? '') === $mk->name ? 'selected' : '' }}>{{ $mk->name }}</option>
            <?php endforeach; ?>
        </select>
        <select name="supplier_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white max-w-[200px]">
            <option value="">Semua Distributor</option>
            <option value="none" {{ ($supplierFilter ?? '') === 'none' ? 'selected' : '' }}>-- Belum Ada Distributor --</option>
            <?php foreach ($suppliers as $sup): ?>
                <option value="{{ $sup->id }}" {{ (string)($supplierFilter ?? '') === (string)$sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
            <?php endforeach; ?>
        </select>
        <select name="channel" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Semua Jalur Stok</option>
            <option value="general" {{ ($channel ?? '') === 'general' ? 'selected' : '' }}>Stok Umum</option>
            <option value="prb" {{ ($channel ?? '') === 'prb' ? 'selected' : '' }}>Khusus PRB (BPJS)</option>
        </select>
        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama / kode / distributor..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Cari</button>
        <?php if (($categoryFilter ?? '') || ($makerFilter ?? '') || ($classFilter ?? '') || ($formFilter ?? '') || ($supplierFilter ?? '') || ($channel ?? '') || ($search ?? '')): ?>
            <a href="{{ route('drugs.index') }}" class="px-3 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-semibold">Reset</a>
        <?php endif; ?>
    </form>
</div>

<?php if (auth()->user()->hasPermission('drugs_manage')): ?>
<!-- Form Tambah Item Obat Baru -->
<div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-700 mb-3">Tambah Item Obat Baru</h3>
    <form action="{{ route('drugs.store') }}" method="POST" class="space-y-3">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            <select name="stock_channel" required class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white font-semibold">
                <option value="general" {{ old('stock_channel') === 'general' ? 'selected' : '' }}>Stok Umum</option>
                <option value="prb" {{ old('stock_channel') === 'prb' ? 'selected' : '' }}>Khusus PRB</option>
            </select>
            <input type="text" name="barcode" value="{{ old('barcode') }}" placeholder="Kode / Barcode (opsional)" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama Obat *" class="lg:col-span-2 rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            <select name="maker" class="rounded-lg border border-cyan-300 px-2.5 py-2 text-xs bg-white font-medium">
                <option value="">-- Pilih Maker / Pabrikan (Opsional) --</option>
                <?php foreach ($makers as $mk): ?>
                    <option value="{{ $mk->name }}" {{ old('maker') === $mk->name ? 'selected' : '' }}>{{ $mk->name }}</option>
                <?php endforeach; ?>
            </select>
            <select name="dosage_form" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                <option value="">-- Pilih Sediaan (Opsional) --</option>
                <?php foreach ($dosageForms as $df): ?>
                    <option value="{{ $df->name }}" {{ old('dosage_form') === $df->name ? 'selected' : '' }}>{{ $df->name }}</option>
                <?php endforeach; ?>
            </select>
            <select name="drug_class" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                <option value="">-- Pilih Golongan Obat (Opsional) --</option>
                <?php foreach ($drugClasses as $dc): ?>
                    <option value="{{ $dc->name }}" {{ old('drug_class') === $dc->name ? 'selected' : '' }}>{{ $dc->name }}</option>
                <?php endforeach; ?>
            </select>
            <select name="category" required class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                <option value="">-- Pilih Kategori Obat * --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="{{ $cat->name }}" {{ old('category') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                <?php endforeach; ?>
            </select>
            <select name="unit" required class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                <option value="">-- Pilih Satuan * --</option>
                <?php foreach ($units as $u): ?>
                    <option value="{{ $u->name }}" {{ old('unit') === $u->name ? 'selected' : '' }}>{{ $u->name }}</option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="buy_price" step="any" min="0" value="{{ old('buy_price') }}" placeholder="Harga Beli (inc. PPN)" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            <input type="number" name="sell_price" step="any" min="0" value="{{ old('sell_price') }}" required placeholder="Harga Eceran *" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            <input type="number" name="prb_sell_price" step="any" min="0" value="{{ old('prb_sell_price') }}" placeholder="Harga PRB (Opsional)" class="rounded-lg border border-teal-300 px-2.5 py-2 text-xs">
            <select name="supplier_id" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                <option value="">-- Distributor (Opsional) --</option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="{{ $sup->id }}" {{ (string) old('supplier_id') === (string) $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="min_buffer_stock" value="{{ old('min_buffer_stock', 10) }}" min="0" required placeholder="Min. Buffer Stok *" class="rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            <button type="submit" class="btn-primary px-4 py-2 rounded-lg text-xs font-bold">+ Simpan Obat</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="space-y-3">
    <?php foreach ($drugs as $drug): ?>
    <?php
        $latestBatch = $drug->batches->sortByDesc('id')->first();
        $latestModal = $latestBatch ? (float) $latestBatch->buy_price : (float) ($drug->buy_price ?? 0);
        $isBelowCost = $latestModal > 0 && (float) $drug->sell_price <= $latestModal;
        $unitExistsInList = $units->contains('name', $drug->unit);
        $catExistsInList = $categories->contains('name', $drug->category);
        $isPrb = $drug->stock_channel === 'prb';
    ?>
    <div class="bg-white rounded-xl border {{ $isPrb ? 'border-indigo-200' : 'border-slate-200' }} shadow-sm p-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="font-bold text-base text-slate-900">{{ $drug->name }}</h3>
                    <span class="text-xs px-2 py-0.5 rounded font-bold {{ $isPrb ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">
                        {{ $isPrb ? 'KHUSUS PRB' : 'UMUM' }}
                    </span>
                    <?php if ($drug->category): ?>
                        <a href="{{ route('drugs.index', ['category' => $drug->category]) }}" title="Tampilkan semua obat kategori {{ $drug->category }}" class="text-xs px-2 py-0.5 rounded font-semibold bg-sky-100 hover:bg-sky-200 text-sky-800 transition">
                            {{ $drug->category }}
                        </a>
                    <?php else: ?>
                        <span class="text-xs px-2 py-0.5 rounded font-semibold bg-slate-100 text-slate-500">Belum Berkategori</span>
                    <?php endif; ?>
                    <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $drug->barcode }}</span>
                    <?php if (!empty($drug->maker)): ?>
                        <a href="{{ route('drugs.index', ['maker' => $drug->maker]) }}" title="Filter obat dari maker {{ $drug->maker }}" class="text-xs px-2 py-0.5 rounded font-bold bg-cyan-50 hover:bg-cyan-100 text-[#0E7490] border border-cyan-200 transition">
                            Maker: {{ $drug->maker }}
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($drug->dosage_form)): ?>
                        <a href="{{ route('drugs.index', ['dosage_form' => $drug->dosage_form]) }}" title="Filter sediaan {{ $drug->dosage_form }}" class="text-xs px-2 py-0.5 rounded font-medium bg-slate-100 hover:bg-slate-200 text-slate-600 transition">{{ $drug->dosage_form }}</a>
                    <?php endif; ?>
                    <?php if (!empty($drug->drug_class)): ?>
                        <a href="{{ route('drugs.index', ['drug_class' => $drug->drug_class]) }}" title="Filter golongan {{ $drug->drug_class }}" class="text-xs px-2 py-0.5 rounded font-medium bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/70 transition">{{ $drug->drug_class }}</a>
                    <?php endif; ?>
                    <span class="text-xs px-2 py-0.5 rounded-full font-bold {{ $drug->total_stock <= 0 ? 'bg-red-100 text-red-700' : ($drug->total_stock <= $drug->min_buffer_stock ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                        Stok: {{ $drug->total_stock }} {{ $drug->unit }}
                    </span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        Umum: {{ $drug->general_stock }}
                    </span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200">
                        PRB: {{ $drug->prb_stock }}
                    </span>
                    <?php if ($isBelowCost): ?>
                        <span class="text-xs px-2 py-0.5 rounded-full font-bold bg-rose-100 text-rose-700">Harga Jual &le; Modal!</span>
                    <?php endif; ?>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Eceran (1+): <strong class="text-primary text-sm">{{ $appSetting->currency_symbol }} {{ number_format($drug->sell_price, 0, ',', '.') }}</strong> / {{ $drug->unit }}
                    <?php if (!empty($drug->prb_sell_price) && (float) $drug->prb_sell_price > 0): ?>
                        &bull; Harga PRB: <strong class="text-teal-700">{{ $appSetting->currency_symbol }} {{ number_format($drug->prb_sell_price, 0, ',', '.') }}</strong>
                    <?php endif; ?>
                    &bull; Harga Beli (inc. PPN): <strong>{{ $appSetting->currency_symbol }} {{ number_format($latestModal, 0, ',', '.') }}</strong>
                    <?php if ($drug->supplier): ?>
                        &bull; Distributor: <a href="{{ route('drugs.index', ['supplier_id' => $drug->supplier->id]) }}" title="Tampilkan semua obat dari {{ $drug->supplier->name }}" class="font-bold text-primary hover:underline">{{ $drug->supplier->name }}</a>
                    <?php endif; ?>
                </p>

                <?php if ($drug->priceTiers->isNotEmpty()): ?>
                <div class="flex flex-wrap gap-1.5 mt-1.5">
                    <?php foreach ($drug->priceTiers as $tier): ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-900 border border-amber-200">
                            {{ $tier->label }} (&ge;{{ $tier->min_qty }} {{ $drug->unit }}):
                            <strong>{{ $appSetting->currency_symbol }} {{ number_format($tier->price, 0, ',', '.') }}</strong>/{{ $drug->unit }}
                        </span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if (auth()->user()->hasPermission('drugs_manage')): ?>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="document.getElementById('tier-box-{{ $drug->id }}').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                    Harga Bertingkat ({{ $drug->priceTiers->count() }})
                </button>
                <a href="{{ route('stock-cards.index', ['drug_id' => $drug->id]) }}" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">Kartu Stok</a>
                <button type="button" class="hidden">
                </button>
                <button type="button" onclick="document.getElementById('price-box-{{ $drug->id }}').classList.toggle('hidden')" class="btn-primary px-3 py-1.5 rounded-lg text-xs font-bold">Edit / Harga</button>
                <button type="button" onclick="document.getElementById('batch-box-{{ $drug->id }}').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-bold">+ Batch</button>
                <button type="button" onclick="document.getElementById('transfer-box-{{ $drug->id }}').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">Transfer Jalur</button>
                <button type="button" onclick="document.getElementById('history-box-{{ $drug->id }}').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold">Riwayat ({{ $drug->priceHistories->count() }})</button>
                <button type="button" onclick="openDeleteDrugModal({{ $drug->id }}, '{{ addslashes($drug->name) }}', {{ (int) $drug->batches->sum('stock_qty') }}, '{{ addslashes($drug->unit) }}')" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Hapus</button>
            </div>
            <?php endif; ?>
        </div>

        <?php if (auth()->user()->hasPermission('drugs_manage')): ?>
        <!-- Panel Atur Harga Jual Bertingkat -->
        <div id="tier-box-{{ $drug->id }}" class="hidden mt-4 pt-4 border-t border-amber-200 bg-amber-50/40 p-3.5 rounded-lg space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                <p class="text-xs font-bold text-amber-900">Pengaturan Harga Jual Bertingkat &mdash; {{ $drug->name }}</p>
                <span class="text-[11px] text-amber-800">Tingkat 1 (Eceran &ge;1): <strong>{{ $appSetting->currency_symbol }} {{ number_format($drug->sell_price, 0, ',', '.') }}</strong>/{{ $drug->unit }}</span>
            </div>

            <form action="{{ route('drugs.tiers.store', $drug) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                @csrf
                <input type="text" name="label" required placeholder="Nama Tingkat (misal: Lusin, Box, Grosir)" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                <input type="number" name="min_qty" min="2" required placeholder="Min. Beli (misal: 12)" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                <input type="number" name="price" step="any" min="0" required placeholder="Harga Jual / {{ $drug->unit }}" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-bold">
                <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white py-1.5 px-3 rounded text-xs font-bold">+ Simpan Tingkat Harga</button>
            </form>

            <?php if ($drug->priceTiers->isNotEmpty()): ?>
            <div class="overflow-x-auto border border-amber-200 rounded-lg bg-white">
                <table class="w-full text-xs text-left">
                    <thead class="bg-amber-50 text-amber-900 border-b border-amber-200">
                        <tr>
                            <th class="px-3 py-1.5">Tingkat / Label</th>
                            <th class="px-3 py-1.5 text-center">Minimal Pembelian</th>
                            <th class="px-3 py-1.5 text-right">Harga / {{ $drug->unit }}</th>
                            <th class="px-3 py-1.5 text-right">Estimasi Total Min.</th>
                            <th class="px-3 py-1.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($drug->priceTiers as $tier): ?>
                        <tr>
                            <td class="px-3 py-1.5 font-bold text-slate-800">{{ $tier->label }}</td>
                            <td class="px-3 py-1.5 text-center">&ge; {{ $tier->min_qty }} {{ $drug->unit }}</td>
                            <td class="px-3 py-1.5 text-right font-bold text-primary">{{ $appSetting->currency_symbol }} {{ number_format($tier->price, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-slate-500">{{ $appSetting->currency_symbol }} {{ number_format($tier->price * $tier->min_qty, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right">
                                <form action="{{ route('drugs.tiers.destroy', $tier) }}" method="POST" onsubmit="return confirm('Hapus tingkat harga {{ $tier->label }}?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-bold">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p class="text-[11px] text-slate-500">Belum ada harga bertingkat. Tambahkan minimal beli (contoh: 12 untuk Lusin) dan harga per satuannya.</p>
            <?php endif; ?>
        </div>

        <form id="price-box-{{ $drug->id }}" action="{{ route('drugs.update', $drug) }}" method="POST" class="hidden mt-4 pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 bg-slate-50 p-3 rounded-lg">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kategori *</label>
                <select name="category" required class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
                    <?php if (!$catExistsInList && $drug->category): ?>
                        <option value="{{ $drug->category }}" selected>{{ $drug->category }}</option>
                    <?php endif; ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="{{ $cat->name }}" {{ $drug->category === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Obat *</label>
                <input type="text" name="name" value="{{ $drug->name }}" required class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Maker / Pabrikan</label>
                <select name="maker" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
                    <option value="">-- Tidak Ada --</option>
                    <?php if ($drug->maker && !$makers->contains('name', $drug->maker)): ?>
                        <option value="{{ $drug->maker }}" selected>{{ $drug->maker }}</option>
                    <?php endif; ?>
                    <?php foreach ($makers as $mk): ?>
                        <option value="{{ $mk->name }}" {{ $drug->maker === $mk->name ? 'selected' : '' }}>{{ $mk->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Sediaan &amp; Golongan</label>
                <div class="flex gap-1">
                    <select name="dosage_form" class="w-1/2 rounded border border-slate-300 px-1.5 py-1.5 text-xs bg-white">
                        <option value="">-- Sediaan --</option>
                        <?php if ($drug->dosage_form && !$dosageForms->contains('name', $drug->dosage_form)): ?>
                            <option value="{{ $drug->dosage_form }}" selected>{{ $drug->dosage_form }}</option>
                        <?php endif; ?>
                        <?php foreach ($dosageForms as $df): ?>
                            <option value="{{ $df->name }}" {{ $drug->dosage_form === $df->name ? 'selected' : '' }}>{{ $df->name }}</option>
                        <?php endforeach; ?>
                    </select>
                    <select name="drug_class" class="w-1/2 rounded border border-slate-300 px-1.5 py-1.5 text-xs bg-white">
                        <option value="">-- Golongan --</option>
                        <?php if ($drug->drug_class && !$drugClasses->contains('name', $drug->drug_class)): ?>
                            <option value="{{ $drug->drug_class }}" selected>{{ $drug->drug_class }}</option>
                        <?php endif; ?>
                        <?php foreach ($drugClasses as $dc): ?>
                            <option value="{{ $dc->name }}" {{ $drug->drug_class === $dc->name ? 'selected' : '' }}>{{ $dc->name }}</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Jalur &amp; Satuan</label>
                <div class="flex gap-1">
                    <select name="stock_channel" required class="w-1/2 rounded border border-slate-300 px-1.5 py-1.5 text-xs bg-white">
                        <option value="general" {{ $drug->stock_channel === 'general' ? 'selected' : '' }}>Umum</option>
                        <option value="prb" {{ $drug->stock_channel === 'prb' ? 'selected' : '' }}>PRB</option>
                    </select>
                    <select name="unit" required class="w-1/2 rounded border border-slate-300 px-1.5 py-1.5 text-xs bg-white">
                        <?php if (!$unitExistsInList && $drug->unit): ?>
                            <option value="{{ $drug->unit }}" selected>{{ $drug->unit }}</option>
                        <?php endif; ?>
                        <?php foreach ($units as $u): ?>
                            <option value="{{ $u->name }}" {{ $drug->unit === $u->name ? 'selected' : '' }}>{{ $u->name }}</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Distributor Utama</label>
                <select name="supplier_id" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
                    <option value="">-- Tidak Ada --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="{{ $sup->id }}" {{ $drug->supplier_id == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kode &amp; Min Buffer</label>
                <div class="flex gap-1">
                    <input type="text" name="barcode" value="{{ $drug->barcode }}" class="w-2/3 rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
                    <input type="number" name="min_buffer_stock" value="{{ $drug->min_buffer_stock }}" required class="w-1/3 rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Harga Beli (inc. PPN)</label>
                <input type="number" name="buy_price" step="any" min="0" value="{{ (float) ($drug->buy_price ?? 0) }}" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-emerald-800 mb-1">Harga Eceran Baru *</label>
                <input type="number" name="sell_price" step="any" min="0" value="{{ (int) $drug->sell_price }}" required class="w-full rounded border border-emerald-400 px-2 py-1.5 text-xs font-bold bg-white">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-teal-800 mb-1">Harga Jual PRB (Opsional)</label>
                <input type="number" name="prb_sell_price" step="any" min="0" value="{{ $drug->prb_sell_price !== null ? (int) $drug->prb_sell_price : '' }}" placeholder="Kosongkan jika khusus Umum" class="w-full rounded border border-teal-400 px-2 py-1.5 text-xs font-bold bg-white">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Alasan Perubahan Harga</label>
                <input type="text" name="price_reason" placeholder="Contoh: Penyesuaian harga PBF" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full btn-primary py-1.5 px-3 rounded text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>

        <form id="batch-box-{{ $drug->id }}" action="{{ route('drugs.batches.store', $drug) }}" method="POST" class="hidden mt-3 pt-3 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-6 gap-2.5 bg-slate-50 p-3 rounded-lg">
            @csrf
            <select name="stock_channel" required class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
                <option value="general" {{ $drug->stock_channel === 'general' ? 'selected' : '' }}>Jalur: Umum</option>
                <option value="prb" {{ $drug->stock_channel === 'prb' ? 'selected' : '' }}>Jalur: PRB (BPJS)</option>
            </select>
            <input type="text" name="batch_number" required placeholder="No. Batch *" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
            <input type="date" name="expired_date" required class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
            <input type="number" name="stock_qty" min="1" required placeholder="Qty Masuk *" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
            <input type="number" name="buy_price" step="any" min="0" value="{{ (float) ($drug->buy_price ?? 0) }}" required placeholder="Harga Modal *" class="rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
            <button type="submit" class="bg-slate-800 text-white py-1.5 px-3 rounded text-xs font-bold">+ Tambah Batch</button>
        </form>

        <div id="transfer-box-{{ $drug->id }}" class="hidden mt-3 pt-3 border-t border-indigo-200 bg-indigo-50/40 p-3.5 rounded-lg space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-bold text-indigo-900">Transfer Stok Antar Jalur (Umum &harr; PRB) &mdash; {{ $drug->name }}</p>
                <span class="text-[11px] text-indigo-700">Mutasi keluar &amp; masuk otomatis tercatat di Kartu Stok</span>
            </div>
            <?php $availableBatches = $drug->batches->where('stock_qty', '>', 0); ?>
            <?php if ($availableBatches->isNotEmpty()): ?>
            <form action="{{ route('drugs.transfer-channel', $drug) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                @csrf
                <select name="source_batch_id" required class="sm:col-span-5 rounded border border-indigo-300 px-2.5 py-1.5 text-xs bg-white font-medium">
                    <option value="">-- Pilih Batch Asal yang Akan Ditransfer --</option>
                    <?php foreach ($availableBatches as $ab): ?>
                        <?php $abLbl = ($ab->stock_channel ?? 'general') === 'prb' ? 'PRB &rarr; Umum' : 'Umum &rarr; PRB'; ?>
                        <option value="{{ $ab->id }}">
                            [{{ ($ab->stock_channel ?? 'general') === 'prb' ? 'PRB -> Umum' : 'Umum -> PRB' }}] Batch {{ $ab->batch_number }} (ED {{ $ab->expired_date->format('d/m/Y') }}) &bull; Sisa: {{ $ab->stock_qty }} {{ $drug->unit }}
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="qty" min="1" required placeholder="Qty Transfer *" class="sm:col-span-2 rounded border border-indigo-300 px-2.5 py-1.5 text-xs bg-white font-bold">
                <input type="text" name="reason" required maxlength="255" placeholder="Alasan transfer * (misal: Stok PRB kosong, pinjam Umum)" class="sm:col-span-3 rounded border border-indigo-300 px-2.5 py-1.5 text-xs bg-white">
                <button type="submit" class="sm:col-span-2 bg-indigo-600 hover:bg-indigo-700 text-white py-1.5 px-3 rounded text-xs font-bold">Transfer Stok</button>
            </form>
            <?php else: ?>
                <p class="text-xs text-slate-500">Belum ada batch dengan stok tersedia (&gt; 0) untuk ditransfer.</p>
            <?php endif; ?>
        </div>

        <div id="history-box-{{ $drug->id }}" class="hidden mt-3 pt-3 border-t border-slate-200">
            <p class="text-xs font-bold text-slate-700 mb-2">Log Penyesuaian Harga:</p>
            <div class="overflow-x-auto border rounded-lg">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b">
                        <tr>
                            <th class="px-3 py-1.5">Waktu</th>
                            <th class="px-3 py-1.5">Harga Jual</th>
                            <th class="px-3 py-1.5">Harga Beli</th>
                            <th class="px-3 py-1.5">Keterangan</th>
                            <th class="px-3 py-1.5">Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($drug->priceHistories as $hist): ?>
                        <tr>
                            <td class="px-3 py-1.5">{{ $hist->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-1.5 font-semibold">{{ number_format($hist->old_sell_price, 0, ',', '.') }} &rarr; <span class="text-primary">{{ number_format($hist->new_sell_price, 0, ',', '.') }}</span></td>
                            <td class="px-3 py-1.5 text-slate-500">{{ number_format($hist->old_buy_price, 0, ',', '.') }} &rarr; {{ number_format($hist->new_buy_price, 0, ',', '.') }}</td>
                            <td class="px-3 py-1.5">{{ $hist->reason ?? '-' }}</td>
                            <td class="px-3 py-1.5">{{ $hist->user->name ?? 'Sistem' }}</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if ($drug->priceHistories->isEmpty()): ?>
                        <tr><td colspan="5" class="px-3 py-2 text-center text-slate-400">Belum ada riwayat perubahan harga.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($drug->batches->isNotEmpty()): ?>
        <div class="mt-3 overflow-x-auto border border-slate-100 rounded-lg">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-3 py-1.5">Jalur</th>
                        <th class="px-3 py-1.5">No. Batch</th>
                        <th class="px-3 py-1.5">Kadaluarsa (ED)</th>
                        <th class="px-3 py-1.5 text-right">Harga Modal Net</th>
                        <th class="px-3 py-1.5 text-right">Sisa Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($drug->batches as $b): ?>
                    <tr>
                        <td class="px-3 py-1.5">
                            <span class="text-[10px] px-2 py-0.5 rounded font-bold {{ ($b->stock_channel ?? 'general') === 'prb' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ ($b->stock_channel ?? 'general') === 'prb' ? 'PRB' : 'UMUM' }}
                            </span>
                        </td>
                        <td class="px-3 py-1.5 font-mono">{{ $b->batch_number }}</td>
                        <td class="px-3 py-1.5">{{ $b->expired_date->format('d/m/Y') }}</td>
                        <td class="px-3 py-1.5 text-right">{{ $appSetting->currency_symbol }} {{ number_format($b->buy_price, 0, ',', '.') }}</td>
                        <td class="px-3 py-1.5 text-right font-bold">{{ $b->stock_qty }} {{ $drug->unit }}</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<div class="mt-5">
    {{ $drugs->links() }}
</div>

<!-- Modal Konfirmasi Ganda Hapus Obat -->
<div id="delete-drug-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-rose-200 shadow-2xl max-w-md w-full p-6 space-y-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-extrabold shrink-0">!</div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Konfirmasi Ganda Hapus Obat</h3>
                <p class="text-xs text-slate-500 mt-0.5">Tindakan ini akan menghapus obat beserta seluruh batch, harga bertingkat, dan riwayat harganya secara permanen.</p>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-900">
            <div>Obat: <strong id="del-drug-name">-</strong></div>
            <div class="mt-0.5">Sisa Stok Saat Ini: <strong id="del-drug-stock">0</strong></div>
        </div>

        <form id="delete-drug-form" method="POST" action="" class="space-y-3">
            @csrf
            @method('DELETE')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    Ketik <span class="font-mono text-rose-700">HAPUS</span> untuk mengaktifkan tombol hapus:
                </label>
                <input type="text" id="del-drug-confirm-input" autocomplete="off" placeholder="Ketik HAPUS di sini"
                       oninput="onDeleteDrugInput()"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeDeleteDrugModal()" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                    Batal
                </button>
                <button type="submit" id="del-drug-submit-btn" disabled
                        class="px-5 py-2 rounded-lg bg-rose-600 disabled:bg-rose-300 disabled:cursor-not-allowed hover:bg-rose-700 text-white text-xs font-bold shadow-sm">
                    Ya, Hapus Permanen
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDeleteDrugModal(id, name, stock, unit) {
    document.getElementById('del-drug-name').textContent = name;
    document.getElementById('del-drug-stock').textContent = stock + ' ' + unit;
    document.getElementById('delete-drug-form').action = '/drugs/' + id;
    const inp = document.getElementById('del-drug-confirm-input');
    inp.value = '';
    document.getElementById('del-drug-submit-btn').disabled = true;
    document.getElementById('delete-drug-modal').classList.remove('hidden');
    setTimeout(() => inp.focus(), 50);
}
function closeDeleteDrugModal() {
    document.getElementById('delete-drug-modal').classList.add('hidden');
}
function onDeleteDrugInput() {
    const val = (document.getElementById('del-drug-confirm-input').value || '').trim().toUpperCase();
    document.getElementById('del-drug-submit-btn').disabled = (val !== 'HAPUS');
}
</script>

@endsection
