@extends('layouts.app')
@section('title', 'Kartu Stok Obat')

@section('content')
<style>
    .stock-card {
        background: #ffffff !important;
        color: #000000 !important;
        font-family: "Times New Roman", Times, Georgia, serif;
        border: 1px solid #cbd5e1;
        padding: 16px 18px;
        box-sizing: border-box;
    }
    .stock-card-title {
        text-align: center;
        font-size: 18px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-decoration: underline;
        text-underline-offset: 3px;
        margin-bottom: 12px;
    }
    .stock-card-meta {
        width: 100%;
        font-size: 13px;
        margin-bottom: 6px;
        border-collapse: collapse;
    }
    .stock-card-meta td {
        padding: 2px 0;
        vertical-align: top;
    }
    .stock-card-divider {
        border-top: 3px double #000000;
        margin: 6px 0 8px 0;
    }
    .stock-card-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
        table-layout: fixed;
    }
    .stock-card-table th,
    .stock-card-table td {
        border: 1px solid #000000;
        padding: 3px 4px;
        color: #000000 !important;
        overflow: hidden;
        word-wrap: break-word;
    }
    .stock-card-table th {
        text-align: center;
        font-weight: 700;
        background: #ffffff !important;
        padding: 4px 2px;
    }
    .stock-card-table tr.empty-row td {
        height: 22px;
    }

    /* Layout 4 Kartu per Halaman A4 Landscape */
    .cards-sheet-4col {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    .cards-sheet-4col .stock-card {
        padding: 10px 9px;
    }
    .cards-sheet-4col .stock-card-title {
        font-size: 13px;
        margin-bottom: 6px;
    }
    .cards-sheet-4col .stock-card-meta {
        font-size: 10px;
        margin-bottom: 4px;
    }
    .cards-sheet-4col .stock-card-meta td {
        padding: 1px 0;
    }
    .cards-sheet-4col .stock-card-divider {
        margin: 4px 0 6px 0;
    }
    .cards-sheet-4col .stock-card-table {
        font-size: 8.5px;
    }
    .cards-sheet-4col .stock-card-table th,
    .cards-sheet-4col .stock-card-table td {
        padding: 2px 2px;
        line-height: 1.2;
    }
    .cards-sheet-4col .stock-card-table tr.empty-row td {
        height: 17px;
    }

    /* Layout 2 Kartu & 1 Kartu Portrait */
    .cards-grid-2col {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    .cards-grid-1col {
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 148mm;
        margin: 0 auto;
    }

    @media (max-width: 1200px) {
        .cards-sheet-4col { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 768px) {
        .cards-sheet-4col, .cards-grid-2col { grid-template-columns: 1fr; }
    }

    @media print {
        @page {
            size: {{ $layout === '4col' ? 'A4 landscape' : 'A4 portrait' }};
            margin: {{ $layout === '4col' ? '5mm' : '8mm' }};
        }
        body, html, main {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .cards-sheet-4col {
            display: grid !important;
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 3.5mm !important;
            margin-bottom: 0 !important;
            page-break-after: always;
            break-after: page;
        }
        .cards-sheet-4col:last-child {
            page-break-after: auto;
            break-after: auto;
        }
        .cards-sheet-4col .stock-card {
            border: 1px dashed #999999 !important;
            padding: 3.5mm 3mm !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .cards-grid-2col {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 6mm !important;
        }
        .cards-grid-2col .stock-card {
            border: 1px dashed #999999 !important;
            padding: 6mm !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .cards-grid-1col {
            max-width: 148mm !important;
            margin: 0 auto !important;
        }
        .cards-grid-1col .stock-card {
            border: none !important;
            page-break-after: always;
            break-after: page;
        }
        .cards-grid-1col .stock-card:last-child {
            page-break-after: auto;
            break-after: auto;
        }
    }
</style>

<!-- Panel Filter & Pengaturan Cetak (Tidak Ikut Tercetak) -->
<div class="no-print space-y-4 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Kartu Stok Obat (Kumulatif Mingguan)</h2>
            <p class="text-sm text-slate-500">
                Menampilkan <strong>{{ $drugs->count() }}</strong> dari <strong>{{ number_format($drugs->total(), 0, ',', '.') }}</strong> item obat
                (Periode {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}).
            </p>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($drugId): ?>
                <a href="{{ route('stock-cards.index', ['from' => $from, 'to' => $to, 'empty_rows' => $emptyRows, 'layout' => $layout]) }}" class="px-3.5 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold">
                    Tampilkan Semua Obat
                </a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn-primary px-5 py-2 rounded-lg text-xs font-bold shadow-sm">
                Cetak Kartu Stok ({{ $drugs->count() }} Item)
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('stock-cards.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-3">
        <?php if ($drugId): ?>
            <input type="hidden" name="drug_id" value="{{ $drugId }}">
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Dari Tanggal *</label>
                <input type="date" name="from" value="{{ $from }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Sampai Tanggal *</label>
                <input type="date" name="to" value="{{ $to }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Baris Kosong Manual</label>
                <input type="number" name="empty_rows" value="{{ $emptyRows }}" min="0" max="40" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Layout Cetak</label>
                <select name="layout" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
                    <option value="4col" {{ $layout === '4col' ? 'selected' : '' }}>4 Kartu / Halaman (A4 Landscape)</option>
                    <option value="2col" {{ $layout === '2col' ? 'selected' : '' }}>2 Kartu / Halaman (A4 Portrait)</option>
                    <option value="1col" {{ $layout === '1col' ? 'selected' : '' }}>1 Kartu / Halaman (A5/A4)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Item per Batch Cetak</label>
                <select name="per_page" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
                    <option value="1" {{ $perPage === 1 ? 'selected' : '' }}>1 Obat / Batch</option>
                    <option value="2" {{ $perPage === 2 ? 'selected' : '' }}>2 Obat / Batch</option>
                    <option value="3" {{ $perPage === 3 ? 'selected' : '' }}>3 Obat / Batch</option>
                    <option value="4" {{ $perPage === 4 ? 'selected' : '' }}>4 Obat / Batch (1 Lbr A4)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Cari Nama / Kode</label>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari obat..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end pt-1">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Kategori Obat</label>
                <select name="category" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="{{ $cat->name }}" {{ ($categoryFilter ?? '') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Distributor</label>
                <select name="supplier_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                    <option value="">Semua Distributor</option>
                    <option value="none" {{ ($supplierFilter ?? '') === 'none' ? 'selected' : '' }}>-- Belum Ada Distributor --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="{{ $sup->id }}" {{ (string)($supplierFilter ?? '') === (string)$sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Jalur Stok</label>
                <select name="channel" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                    <option value="">Semua Jalur</option>
                    <option value="general" {{ ($channel ?? '') === 'general' ? 'selected' : '' }}>Stok Umum</option>
                    <option value="prb" {{ ($channel ?? '') === 'prb' ? 'selected' : '' }}>Khusus PRB (BPJS)</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pb-1.5">
                <input type="checkbox" name="only_active" value="1" {{ $onlyActive ? 'checked' : '' }} class="rounded border-slate-300">
                <span>Hanya obat berstok / ada mutasi</span>
            </label>
            <div class="flex gap-2 justify-end">
                <a href="{{ route('stock-cards.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold">Reset</a>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Terapkan Filter</button>
            </div>
        </div>
    </form>
</div>

<!-- Area Cetak Kartu Stok -->
<?php if (empty($cards)): ?>
    <div class="bg-white p-8 rounded-xl border border-slate-200 text-center text-sm text-slate-400">
        Tidak ada obat yang sesuai dengan filter yang dipilih.
    </div>
<?php else: ?>
    <?php
        $chunks = $layout === '4col' ? array_chunk($cards, 4) : [$cards];
        $wrapperClass = $layout === '4col' ? 'cards-sheet-4col' : ($layout === '2col' ? 'cards-grid-2col' : 'cards-grid-1col');
    ?>
    <?php foreach ($chunks as $group): ?>
    <div class="{{ $wrapperClass }}">
        <?php foreach ($group as $card): ?>
        <?php $d = $card['drug']; ?>
        <div class="stock-card">
            <div class="stock-card-title">KARTU STOK</div>

            <table class="stock-card-meta">
                <tr>
                    <td style="width: {{ $layout === '4col' ? '64px' : '92px' }}; font-weight: 700;">Nama Barang</td>
                    <td style="width: 8px; font-weight: 700;">:</td>
                    <td style="font-weight: 700;">{{ $d->name }}</td>
                </tr>
                <tr>
                    <td style="font-weight: 700;">Kemasan</td>
                    <td style="font-weight: 700;">:</td>
                    <td>
                        {{ $d->unit }}
                        <?php if ($d->category): ?>
                            <span style="font-size: {{ $layout === '4col' ? '8.5px' : '11px' }};">({{ $d->category }})</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>

            <div class="stock-card-divider"></div>

            <table class="stock-card-table">
                <thead>
                    <tr>
                        <th style="width: 22%;">Tgl</th>
                        <th style="width: 28%;">Keterangan</th>
                        <th style="width: 12%;">Masuk</th>
                        <th style="width: 12%;">Keluar</th>
                        <th style="width: 13%;">Sisa</th>
                        <th style="width: 13%;">Paraf</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="text-align: center;">{{ \Carbon\Carbon::parse($from)->format('d/m/y') }}</td>
                        <td>Saldo Awal</td>
                        <td style="text-align: center;">-</td>
                        <td style="text-align: center;">-</td>
                        <td style="text-align: right; font-weight: 700;">{{ number_format($card['opening_stock'], 0, ',', '.') }}</td>
                        <td></td>
                    </tr>

                    <?php foreach ($card['rows'] as $row): ?>
                    <tr>
                        <td style="text-align: center; white-space: nowrap;">{{ $row['tgl'] }}</td>
                        <td>{{ $layout === '4col' ? str_replace('Rekap ', '', $row['keterangan']) : $row['keterangan'] }}</td>
                        <td style="text-align: right;">{{ $row['masuk'] > 0 ? number_format($row['masuk'], 0, ',', '.') : '-' }}</td>
                        <td style="text-align: right;">{{ $row['keluar'] > 0 ? number_format($row['keluar'], 0, ',', '.') : '-' }}</td>
                        <td style="text-align: right; font-weight: 700;">{{ number_format($row['sisa'], 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <?php endforeach; ?>

                    <?php for ($e = 0; $e < $emptyRows; $e++): ?>
                    <tr class="empty-row">
                        <td>&nbsp;</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="no-print mt-6">
        {{ $drugs->links() }}
    </div>
<?php endif; ?>

    @if(isset($transfers) && $transfers->isNotEmpty())
    <div class="mt-8 bg-white rounded-xl border border-indigo-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-indigo-50/70 border-b border-indigo-200 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-indigo-950">Riwayat Transfer Stok Antar Jalur (Audit Trail)</h3>
                <p class="text-xs text-indigo-700">Catatan mutasi keluar &amp; masuk antara jalur Umum dan PRB pada periode ini.</p>
            </div>
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800">{{ $transfers->count() }} mutasi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 border-b">
                    <tr>
                        <th class="px-3 py-2">Waktu</th>
                        <th class="px-3 py-2">Nama Obat</th>
                        <th class="px-3 py-2">Batch / ED</th>
                        <th class="px-3 py-2">Mutasi Jalur</th>
                        <th class="px-3 py-2 text-right">Qty</th>
                        <th class="px-3 py-2">Alasan</th>
                        <th class="px-3 py-2">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($transfers as $tf)
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap">{{ $tf->transferred_at->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2 font-semibold text-slate-800">{{ $tf->drug->name ?? '-' }}</td>
                        <td class="px-3 py-2 font-mono">{{ $tf->batch_number }} <span class="text-slate-400">({{ $tf->expired_date->format('d/m/Y') }})</span></td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="px-1.5 py-0.5 rounded font-bold {{ $tf->from_channel === 'prb' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">{{ strtoupper($tf->from_channel === 'prb' ? 'PRB' : 'UMUM') }}</span>
                            &rarr;
                            <span class="px-1.5 py-0.5 rounded font-bold {{ $tf->to_channel === 'prb' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">{{ strtoupper($tf->to_channel === 'prb' ? 'PRB' : 'UMUM') }}</span>
                        </td>
                        <td class="px-3 py-2 text-right font-bold text-indigo-900">{{ number_format($tf->qty, 0, ',', '.') }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $tf->reason }}</td>
                        <td class="px-3 py-2 text-slate-500">{{ $tf->user->name ?? 'Sistem' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection
