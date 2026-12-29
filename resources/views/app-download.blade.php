<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download APK — Maranatha POS</title>
    @if(\Illuminate\Support\Facades\Storage::disk('public')->exists('branding/logo.png'))
        <link rel="icon" type="image/png" href="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}">
        <link rel="apple-touch-icon" href="{{ asset('storage/branding/logo.png') }}?v={{ filemtime(storage_path('app/public/branding/logo.png')) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230891B2'/%3E%3Cpath d='M32 16v32M16 32h32' stroke='%23ffffff' stroke-width='8' stroke-linecap='round'/%3E%3C/svg%3E">
    @endif
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px 16px; }
        .card { max-width: 540px; margin: 24px auto; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 6px 24px rgba(15,23,42,.08); }
        .badge { display: inline-block; background: #ccfbf1; color: #0f766e; font-weight: 700; font-size: 13px; padding: 4px 12px; border-radius: 999px; }
        h1 { margin: 12px 0 6px; font-size: 24px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 20px 0; background: #f8fafc; padding: 14px; border-radius: 10px; font-size: 14px; }
        .meta div span { display: block; color: #64748b; font-size: 12px; }
        .notes { background: #f0fdfa; border-left: 4px solid #0f766e; padding: 12px 14px; border-radius: 6px; font-size: 14px; margin-bottom: 22px; }
        .btn { display: block; text-align: center; background: #0f766e; color: #fff; text-decoration: none; font-weight: 700; padding: 14px; border-radius: 10px; font-size: 16px; }
        .btn:hover { background: #115e59; }
        .btn.disabled { background: #94a3b8; pointer-events: none; }
        .back { display: inline-block; margin-top: 18px; color: #0f766e; text-decoration: none; font-size: 14px; }
        ol { padding-left: 18px; font-size: 13px; color: #475569; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Android / Tablet</span>
        <h1>Maranatha POS</h1>
        <p style="margin:0;color:#475569;font-size:14px;">Aplikasi kasir, stock opname barcode, cetak struk thermal, dan manajemen obat.</p>

        <div class="meta">
            <div><span>Versi Terbaru</span><strong>v{{ $meta['version_name'] }} (Build {{ $meta['version_code'] }})</strong></div>
            <div><span>Ukuran File</span><strong>{{ $meta['file_size_mb'] }} MB</strong></div>
            <div><span>Terakhir Diperbarui</span><strong>{{ $meta['updated_at'] }}</strong></div>
            <div><span>Status File</span><strong>{{ $meta['file_exists'] ? 'Siap Diunduh' : 'Belum Tersedia' }}</strong></div>
        </div>

        <div class="notes">
            <strong>Catatan Pembaruan:</strong><br>
            {{ $meta['release_notes'] }}
        </div>

        @if($meta['file_exists'])
            <a href="{{ url('/downloads/maranatha-pos/file') }}" class="btn">Download APK (v{{ $meta['version_name'] }})</a>
        @else
            <span class="btn disabled">File APK Belum Tersedia</span>
        @endif

        <h3 style="font-size:14px;margin:22px 0 8px;">Cara Instal / Update di Android:</h3>
        <ol>
            <li>Ketuk tombol <strong>Download APK</strong> di atas.</li>
            <li>Buka file APK yang selesai diunduh, lalu pilih <strong>Instal / Update</strong>.</li>
            <li>Jika diminta izin <em>Sumber Tidak Dikenal (Unknown Sources)</em>, aktifkan untuk browser Anda.</li>
        </ol>

        <a href="{{ url('/') }}" class="back">&larr; Kembali ke Dashboard Apotek</a>
    </div>
</body>
</html>
