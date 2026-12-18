<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Database Obat — Maranatha POS</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px 16px; }
        .card { max-width: 680px; margin: 16px auto; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 6px 24px rgba(15,23,42,.08); }
        .badge { display: inline-block; background: #fee2e2; color: #b91c1c; font-weight: 700; font-size: 12px; padding: 4px 12px; border-radius: 999px; text-transform: uppercase; }
        h1 { margin: 12px 0 6px; font-size: 22px; color: #991b1b; }
        .alert-ok { background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 12px 14px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; }
        .alert-err { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 14px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; }
        .alert-warn { background: #fffbeb; border-left: 4px solid #d97706; color: #92400e; padding: 12px 14px; border-radius: 6px; margin: 16px 0; font-size: 13px; line-height: 1.5; }
        .mode-box { border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; margin-bottom: 12px; cursor: pointer; display: block; }
        .mode-box:hover { border-color: #ef4444; background: #fffafa; }
        .mode-title { font-weight: 700; font-size: 14px; color: #0f172a; }
        .mode-desc { font-size: 12.5px; color: #475569; margin: 4px 0 8px; }
        .chips { display: flex; flex-wrap: wrap; gap: 6px; }
        .chip { background: #f1f5f9; color: #334155; font-size: 12px; padding: 3px 9px; border-radius: 6px; font-family: monospace; }
        label.field { display: block; font-size: 13px; font-weight: 600; margin: 14px 0 6px; color: #334155; }
        input[type="text"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; }
        .btn-danger { margin-top: 20px; width: 100%; background: #dc2626; color: #fff; border: none; padding: 13px; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .btn-danger:hover { background: #b91c1c; }
        .back { display: inline-block; margin-top: 18px; color: #0f766e; text-decoration: none; font-size: 14px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Zona Berbahaya &bull; Khusus Admin</span>
        <h1>Reset Database Obat</h1>
        <p style="margin:0 0 14px;color:#475569;font-size:14px;">Mengosongkan data master obat dan stok agar siap diisi ulang atau diimpor dari template Excel.</p>

        @if(session('status'))
            <div class="alert-ok">{{ session('status') }}</div>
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

        <div class="alert-warn">
            <strong>Penting sebelum melanjutkan:</strong> Tindakan ini tidak dapat dibatalkan. Sangat disarankan menjalankan backup database terlebih dahulu di server (<code>/usr/local/bin/backup-apotek.sh</code>). Akun pengguna, pengaturan apotek, data pasien, dan distributor <strong>tidak</strong> akan dihapus.
            @if($hasTransactions)
                <br><br><strong>Catatan:</strong> Terdeteksi masih ada riwayat transaksi POS/PO. Jika ingin data benar-benar bersih tanpa referensi obat kosong pada laporan lama, pilih <em>Reset Obat + Riwayat Transaksi</em>.
            @endif
        </div>

        <form method="POST" action="{{ route('drugs.reset.execute') }}" onsubmit="return confirm('YAKIN ingin mengosongkan tabel yang dipilih? Data yang terhapus tidak bisa dikembalikan.');">
            @csrf

            <label class="mode-box">
                <input type="radio" name="mode" value="drugs_only" {{ old('mode', 'drugs_only') === 'drugs_only' ? 'checked' : '' }}>
                <span class="mode-title">1. Reset Data Obat, Batch, &amp; Stok Saja</span>
                <div class="mode-desc">Mengosongkan master obat, batch, harga bertingkat, opname, dan kartu stok.</div>
                <div class="chips">
                    @foreach($drugOnlyTables as $t)
                        <span class="chip">{{ $t['table'] }} ({{ number_format($t['count']) }})</span>
                    @endforeach
                </div>
            </label>

            <label class="mode-box">
                <input type="radio" name="mode" value="drugs_and_transactions" {{ old('mode') === 'drugs_and_transactions' ? 'checked' : '' }}>
                <span class="mode-title">2. Reset Total (Obat + Riwayat Transaksi POS, PO, &amp; Arus Kas)</span>
                <div class="mode-desc">Mengosongkan seluruh data obat beserta transaksi terkait agar apotek mulai dari nol.</div>
                <div class="chips">
                    @foreach($allTables as $t)
                        <span class="chip">{{ $t['table'] }} ({{ number_format($t['count']) }})</span>
                    @endforeach
                </div>
            </label>

            <label class="field" for="confirm_text">Ketik <code>RESET OBAT</code> untuk konfirmasi:</label>
            <input type="text" id="confirm_text" name="confirm_text" value="{{ old('confirm_text') }}" placeholder="RESET OBAT" autocomplete="off" required>

            <label class="field" for="password">Password Akun Admin ({{ auth()->user()->username ?? auth()->user()->email }}):</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password login Anda" required>

            <button type="submit" class="btn-danger">Kosongkan Database Obat Sekarang</button>
        </form>

        <a href="{{ url('/') }}" class="back">&larr; Kembali ke Dashboard Apotek</a>
    </div>
</body>
</html>
