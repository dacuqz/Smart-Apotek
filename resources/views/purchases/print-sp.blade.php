<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pesanan - {{ $spNumber }}</title>
    <style>
        @page {
            size: 16.5cm 21.5cm;
            margin: 0.9cm 1cm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Segoe UI", "Calibri", Arial, sans-serif;
            font-size: 10.5pt;
            color: #111;
            margin: 0;
            padding: 0;
            background: #e2e8f0;
        }
        .toolbar {
            text-align: center;
            padding: 10px;
            background: #0f172a;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .toolbar span {
            font-size: 12px;
            color: #cbd5e1;
        }
        .toolbar button {
            padding: 7px 18px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            background: #0891b2;
            color: #fff;
            border-radius: 6px;
        }
        .paper {
            width: 16.5cm;
            min-height: 21.5cm;
            margin: 14px auto;
            padding: 0.9cm 1cm;
            background: #fff;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.16);
            display: flex;
            flex-direction: column;
        }
        /* KOP HEADER - sesuai lampiran PDF */
        .kop {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
        }
        .kop-info {
            text-align: right;
            font-size: 8.5pt;
            line-height: 1.38;
            color: #222;
        }
        .kop-logo img {
            max-height: 54px;
            max-width: 195px;
            object-fit: contain;
            display: block;
        }
        .kop-logo-fallback {
            text-align: center;
            line-height: 1;
        }
        .kop-logo-fallback .brand-main {
            font-size: 20pt;
            font-weight: 800;
            color: #0284c7;
            letter-spacing: -0.5px;
        }
        .kop-logo-fallback .brand-sub {
            font-size: 9pt;
            font-weight: 700;
            color: #dc2626;
            letter-spacing: 3px;
            margin-top: 2px;
        }

        /* BARIS NO SP & TANGGAL */
        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            font-size: 10pt;
            margin-bottom: 12px;
        }
        .meta-row strong {
            font-weight: 600;
        }

        /* KEPADA YTH (3 garis titik-titik seperti lampiran) */
        .kepada {
            font-size: 10pt;
            margin-bottom: 14px;
            width: 62%;
        }
        .kepada-title {
            margin-bottom: 4px;
        }
        .dotted-line {
            border-bottom: 1px dotted #333;
            min-height: 17px;
            padding: 1px 2px;
            font-weight: 600;
            font-size: 9.8pt;
        }

        /* JUDUL SURAT PESANAN */
        .judul {
            text-align: center;
            font-size: 13pt;
            font-weight: 500;
            letter-spacing: 0.6px;
            margin: 6px 0 8px;
        }

        /* TABEL 4 KOLOM (13 baris minimum seperti lampiran) */
        table.items {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.8pt;
        }
        table.items th,
        table.items td {
            border: 1px solid #222;
            padding: 4px 7px;
            vertical-align: middle;
        }
        table.items th {
            text-align: center;
            font-weight: 500;
            font-size: 10.5pt;
            padding: 6px 6px;
        }
        table.items td {
            height: 24px;
        }
        table.items td.no {
            text-align: center;
            width: 10%;
        }
        table.items td.nama {
            width: 50%;
        }
        table.items td.qty {
            text-align: center;
            width: 20%;
        }
        table.items td.satuan {
            text-align: center;
            width: 20%;
        }

        /* FOOTER NPWP & TANDA TANGAN APOTEKER */
        .footer {
            margin-top: auto;
            padding-top: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 9.5pt;
        }
        .npwp {
            font-size: 9.5pt;
            color: #222;
            padding-bottom: 2px;
        }
        .ttd {
            text-align: center;
            min-width: 215px;
            line-height: 1.38;
        }
        .ttd .jabatan {
            font-weight: 700;
        }
        .ttd .space {
            height: 54px;
        }
        .ttd .nama-apt {
            font-weight: 700;
            text-decoration: underline;
        }
        .ttd .sipa {
            font-size: 9pt;
        }

        @media print {
            body {
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print { display: none !important; }
            .paper {
                width: 100%;
                min-height: 19.7cm;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="toolbar no-print">
    <span>Ukuran Kertas: <strong>16,5 cm &times; 21,5 cm</strong> &bull; No. SP: <strong>{{ $spNumber }}</strong></span>
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

@php
    $items = $purchase->items ?? collect();
    $minRows = 13;
    $emptyRows = max(0, $minRows - $items->count());
    $supplierName = $purchase->supplier->name ?? '';
    $supplierAddress = $purchase->supplier->address ?? '';
    $supplierContact = trim(($purchase->supplier->sales_name ? 'Up: ' . $purchase->supplier->sales_name : '') . ($purchase->supplier->phone ? ' (' . $purchase->supplier->phone . ')' : ''));
    $hasLogo = \Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png');
    $indoMonths = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tglText = $orderDate->format('d') . ' - ' . ($indoMonths[$orderDate->month] ?? $orderDate->format('m')) . ' - ' . $orderDate->format('Y');
@endphp

<div class="paper">
    <!-- KOP SURAT -->
    <div class="kop">
        <div class="kop-info">
            @if(!empty($appSetting->address))
                {!! nl2br(e($appSetting->address)) !!}<br>
            @else
                Jalan Rendelembah No. 19, Desa<br>
                Tinggede, Kec. Marawola, Kab. Sigi,<br>
                Sulawesi Tengah 94364<br>
            @endif
            Telp. {{ !empty($appSetting->phone) ? $appSetting->phone : '(+62) 82260006383' }}<br>
            No. SIA: NR72102611019432
        </div>
        <div class="kop-logo">
            @if($hasLogo)
                <img src="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}" alt="Logo {{ $appSetting->pharmacy_name ?? 'Apotek' }}">
            @else
                <div class="kop-logo-fallback">
                    <div class="brand-main">{{ $appSetting->pharmacy_name ?? 'Maranatha' }}</div>
                    <div class="brand-sub">APOTEK</div>
                </div>
            @endif
        </div>
    </div>

    <!-- NO SP & TANGGAL -->
    <div class="meta-row">
        <div>No. SP : <strong>{{ $spNumber }}</strong></div>
        <div>Tanggal, <strong>{{ $tglText }}</strong></div>
    </div>

    <!-- KEPADA YTH -->
    <div class="kepada">
        <div class="kepada-title">Kepada Yth :</div>
        <div class="dotted-line">{{ $supplierName }}</div>
        <div class="dotted-line">{{ $supplierAddress }}</div>
        <div class="dotted-line">{{ $supplierContact }}</div>
    </div>

    <!-- JUDUL -->
    <div class="judul">SURAT PESANAN</div>

    <!-- TABEL OBAT -->
    <table class="items">
        <thead>
            <tr>
                <th>No.</th>
                <th>NAMA OBAT</th>
                <th>JUMLAH</th>
                <th>SATUAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
                <tr>
                    <td class="no">{{ $idx + 1 }}</td>
                    <td class="nama">
                        {{ $item->drug->name ?? '-' }}@if(!empty($item->drug->maker)) ({{ $item->drug->maker }})@endif
                    </td>
                    <td class="qty">{{ $item->qty_ordered }}</td>
                    <td class="satuan">
                        {{ $item->order_unit ?: ($item->drug->unit ?? '-') }}
                    </td>
                </tr>
            @endforeach
            @for($i = 0; $i < $emptyRows; $i++)
                <tr>
                    <td class="no">&nbsp;</td>
                    <td class="nama">&nbsp;</td>
                    <td class="qty">&nbsp;</td>
                    <td class="satuan">&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <!-- FOOTER -->
    <div class="footer">
        <div class="npwp">NPWP : 70.478.315.8-831.000</div>
        <div class="ttd">
            <div>Hormat Kami,</div>
            <div class="jabatan">Apoteker Penanggungjawab Apotek</div>
            <div class="space"></div>
            <div class="nama-apt">Apt. SILVIA, S. Farm.</div>
            <div class="sipa">SIPA : NR72102611019432</div>
        </div>
    </div>
</div>

</body>
</html>
