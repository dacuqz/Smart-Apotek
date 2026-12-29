<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pesanan - {{ $spNumber }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .sheet {
            display: flex;
            gap: 6mm;
            width: 100%;
        }
        .copy {
            flex: 1 1 50%;
            border: 1px solid #000;
            padding: 6mm 7mm;
            min-height: 190mm;
            display: flex;
            flex-direction: column;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 3px double #000;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .kop-logo {
            width: 55px;
            height: 55px;
            border: 1px solid #000;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 9px;
            text-align: center;
            flex-shrink: 0;
        }
        .kop-text { flex: 1; text-align: center; }
        .kop-text .nama {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
            line-height: 1.1;
        }
        .kop-text .alamat {
            font-size: 9.5px;
            line-height: 1.3;
        }
        .kop-text .sia {
            font-size: 9.5px;
            font-weight: bold;
        }
        .judul {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 1px;
            margin: 6px 0 2px;
        }
        .nomor {
            text-align: center;
            font-size: 11px;
            margin-bottom: 10px;
        }
        .meta {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 8px;
        }
        .meta .kepada { line-height: 1.4; }
        .meta .tanggal { text-align: right; white-space: nowrap; }
        table.items {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        table.items th,
        table.items td {
            border: 1px solid #000;
            padding: 3px 6px;
            vertical-align: top;
        }
        table.items th {
            background: #e5e5e5;
            text-align: center;
            font-weight: bold;
        }
        table.items td.no { text-align: center; width: 32px; }
        table.items td.qty { text-align: center; width: 60px; }
        table.items td.satuan { text-align: center; width: 70px; }
        .footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-top: 10px;
            font-size: 10.5px;
        }
        .footer .npwp { font-weight: bold; }
        .ttd {
            text-align: center;
            font-size: 11px;
            line-height: 1.35;
            min-width: 220px;
        }
        .ttd .space { height: 55px; }
        .ttd .nama-apt {
            font-weight: bold;
            text-decoration: underline;
        }
        .label-copy {
            text-align: center;
            font-size: 9px;
            font-style: italic;
            margin-top: 4px;
            color: #333;
        }
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
        .toolbar {
            text-align: center;
            padding: 10px;
            background: #f1f5f9;
            margin-bottom: 10px;
        }
        .toolbar button {
            padding: 8px 20px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            border: 1px solid #334155;
            background: #1e293b;
            color: #fff;
            border-radius: 6px;
        }
    </style>
</head>
<body>

<div class="toolbar no-print">
    <button onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
</div>

@php
    $items = $purchase->items ?? collect();
    $minRows = 10;
    $emptyRows = max(0, $minRows - $items->count());
    $supplierName = $purchase->supplier->name ?? '-';
    $supplierAddress = $purchase->supplier->address ?? '';
@endphp

<div class="sheet">
    @for ($copy = 0; $copy < 2; $copy++)
        <div class="copy">
            {{-- KOP SURAT --}}
            <div class="kop">
                <div class="kop-logo">APOTEK<br>MARANATHA</div>
                <div class="kop-text">
                    <div class="nama">APOTEK MARANATHA</div>
                    <div class="alamat">
                        Jalan Rendelembah No. 19, Desa Tinggede, Kec. Marawola,<br>
                        Kabupaten Sigi, Sulawesi Tengah 94364<br>
                        Telp: (0451) 8204142
                    </div>
                    <div class="sia">No. SIA: 06/DPMPTSP.SG/SIA/IV/2022</div>
                </div>
            </div>

            {{-- JUDUL --}}
            <div class="judul">SURAT PESANAN</div>
            <div class="nomor">No. SP: {{ $spNumber }}</div>

            {{-- META --}}
            <div class="meta">
                <div class="kepada">
                    Kepada Yth:<br>
                    <strong>{{ $supplierName }}</strong><br>
                    @if($supplierAddress)
                        {{ $supplierAddress }}
                    @endif
                </div>
                <div class="tanggal">
                    {{ $orderDate->format('d/m/Y') }}
                </div>
            </div>

            {{-- TABEL ITEM --}}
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
                    @forelse($items as $idx => $item)
                        <tr>
                            <td class="no">{{ $idx + 1 }}</td>
                            <td>{{ $item->drug->name ?? '-' }}</td>
                            <td class="qty">{{ $item->qty_ordered }}</td>
                            <td class="satuan">{{ $item->order_unit ?: ($item->drug->unit ?? '-') }}@if(($item->conversion_factor ?? 1) > 1) (isi {{ $item->conversion_factor }} {{ $item->drug->unit ?? '' }})@endif</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="no">1</td>
                            <td>&nbsp;</td>
                            <td class="qty">&nbsp;</td>
                            <td class="satuan">&nbsp;</td>
                        </tr>
                    @endforelse
                    @for ($i = 0; $i < $emptyRows; $i++)
                        <tr>
                            <td class="no">&nbsp;</td>
                            <td>&nbsp;</td>
                            <td class="qty">&nbsp;</td>
                            <td class="satuan">&nbsp;</td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            {{-- FOOTER --}}
            <div class="footer">
                <div class="npwp">NPWP: 70.478.315.8-831.000</div>
                <div class="ttd">
                    Hormat Kami,<br>
                    Apoteker Penanggungjawab Apotek
                    <div class="space"></div>
                    <div class="nama-apt">Apt. SILVIA, S. Farm.</div>
                    SIPA: 85051702/SIPA_72.10/2022/2 005
                </div>
            </div>

            <div class="label-copy">
                {{ $copy === 0 ? 'Asli - Untuk Distributor' : 'Arsip - Apotek' }}
            </div>
        </div>
    @endfor
</div>

</body>
</html>
