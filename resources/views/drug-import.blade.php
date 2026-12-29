<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Database Obat — Maranatha POS</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px 16px; }
        .card { max-width: 720px; margin: 16px auto; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 6px 24px rgba(15,23,42,.08); }
        .badge { display: inline-block; background: #ccfbf1; color: #0f766e; font-weight: 700; font-size: 12px; padding: 4px 12px; border-radius: 999px; text-transform: uppercase; }
        h1 { margin: 12px 0 6px; font-size: 22px; color: #0f172a; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 18px 0; }
        .stat { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; text-align: center; }
        .stat span { display: block; font-size: 11px; color: #64748b; }
        .stat strong { font-size: 18px; color: #0f766e; }
        .alert-ok { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .alert-err { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13.5px; }
        .upload-box { border: 2px dashed #94a3b8; border-radius: 12px; padding: 20px; background: #f8fafc; margin: 14px 0; }
        label.field { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 6px; color: #334155; }
        .radio-row { display: flex; flex-direction: column; gap: 8px; margin: 10px 0 18px; font-size: 13.5px; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
        .btn-primary { flex: 1; background: #0f766e; color: #fff; border: none; padding: 13px 18px; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .btn-primary:hover { background: #115e59; }
        .btn-outline { background: #fff; color: #0f766e; border: 1px solid #0f766e; padding: 12px 16px; border-radius: 10px; font-size: 14px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; }
        .btn-outline:hover { background: #f0fdfa; }
        .cols { background: #f8fafc; border-radius: 10px; padding: 14px; margin-top: 20px; font-size: 12.5px; color: #475569; line-height: 1.6; }
        code { background: #e2e8f0; padding: 2px 5px; border-radius: 4px; font-size: 12px; color: #0f172a; }
        .footer-links { display: flex; justify-content: space-between; margin-top: 20px; font-size: 14px; }
        .footer-links a { color: #0f766e; text-decoration: none; font-weight: 600; }
        @media (max-width: 600px) { .stats { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Khusus Admin &bull; Excel / CSV</span>
        <h1>Import Database Obat</h1>
        <p style="margin:0;color:#475569;font-size:14px;">Unggah file <strong>.xlsx</strong> (dari Template Database Obat (.xlsx)) atau <strong>.csv</strong> untuk memasukkan master obat &amp; stok awal secara massal.</p>

        <div class="stats">
            <div class="stat"><span>Total Obat</span><strong>{{ number_format($stats['total_all']) }}</strong></div>
            <div class="stat"><span>Jalur Umum</span><strong>{{ number_format($stats['total_general']) }}</strong></div>
            <div class="stat"><span>Jalur PRB</span><strong>{{ number_format($stats['total_prb']) }}</strong></div>
            <div class="stat"><span>Total Unit Stok</span><strong>{{ number_format($stats['total_stock']) }}</strong></div>
        </div>

        @if(session('status'))
            <div class="alert-ok">{{ session('status') }}</div>
        @endif

        @if(session('row_errors') && count(session('row_errors')) > 0)
            <div class="alert-err">
                <strong>Beberapa baris dilewati karena error ({{ count(session('row_errors')) }}):</strong>
                <ul style="margin:6px 0 0;padding-left:18px;max-height:180px;overflow:auto;">
                    @foreach(session('row_errors') as $re)
                        <li>{{ $re }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($errors->any())
            <div class="alert-err">
                <ul style="margin:0;padding-left:18px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('drugs.import.process') }}" enctype="multipart/form-data">
            @csrf

            <div class="upload-box">
                <label class="field" style="margin-top:0;" for="file">Pilih File Excel (.xlsx) atau CSV (.csv):</label>
                <input type="file" id="file" name="file" accept=".xlsx,.csv,.txt" required>
                <div style="font-size:12px;color:#64748b;margin-top:6px;">Maksimal ukuran file 10 MB. Data dibaca dari sheet pertama (<code>Data Obat</code>).</div>
            </div>

            <label class="field">Jika obat sudah ada di database:</label>
            <div class="radio-row">
                <label><input type="radio" name="duplicate_mode" value="update" checked> <strong>Perbarui data obat</strong> (cocokkan via barcode atau nama + jalur stok) &amp; tambahkan batch baru bila <code>stock_qty &gt; 0</code></label>
                <label><input type="radio" name="duplicate_mode" value="skip"> <strong>Lewati duplikat</strong> (hanya tambahkan obat yang belum ada)</label>
            </div>

            <div class="actions">
                <button type="submit" class="btn-primary">Mulai Import Database Obat</button>
                <a href="{{ route('drugs.import.template') }}" class="btn-outline">Download Template Excel (.xlsx)</a>
            </div>
        </form>

        <div class="cols">
            <strong>Format Template Database (Baris 1 — Sheet <code>Data Obat</code>):</strong><br>
            <code>Nama</code> (wajib), <code>Sediaan</code>, <code>Golongan</code>, <code>Maker</code>, <code>Kategori</code>, <code>Satuan</code>, <code>HargaBeli</code>, <code>HargaJual</code>, <code>SuplierNama</code>, <code>Jalur</code> (<code>Umum</code> / <code>PRB</code>).<br>
            <span style="color:#0e7490;">Obat dengan nama &amp; dosis sama namun <code>Maker</code> berbeda otomatis disimpan sebagai item terpisah, dan nama <code>Maker</code> otomatis masuk ke <strong>Daftar Maker</strong>.</span>
        </div>

        <div class="footer-links">
            <a href="{{ url('/') }}">&larr; Kembali ke Dashboard</a>
            <a href="{{ route('drugs.reset.index') }}" style="color:#dc2626;">Buka Reset Database Obat &rarr;</a>
        </div>
    </div>
</body>
</html>
