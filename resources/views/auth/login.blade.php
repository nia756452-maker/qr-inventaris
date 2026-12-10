<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Akun Utama</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 420px; margin: 40px auto; padding: 16px; background: #f1f5f9; color: #0f172a; }
        .card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        label { display: block; font-size: 13px; font-weight: 600; margin-top: 12px; margin-bottom: 4px; }
        input { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 15px; box-sizing: border-box; }
        button { width: 100%; margin-top: 16px; padding: 11px; border: none; border-radius: 8px; background: #0f172a; color: #fff; font-weight: 600; font-size: 15px; cursor: pointer; }
        .err { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .hint { font-size: 12px; color: #64748b; margin-top: 12px; }
        .top-link { display: inline-block; margin-top: 14px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin:0 0 6px;">Masuk Akun Utama</h2>
        <div style="font-size:13px; color:#64748b;">Gunakan kode dan kata sandi untuk mengelola data & rekap.</div>

        @if(session('error'))
            <div class="err" style="margin-top:12px;">{{ session('error') }}</div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST">
            @csrf
            <label for="access_code">Kode Akses</label>
            <input type="text" name="access_code" id="access_code" value="{{ old('access_code', 'ADMIN01') }}" required>

            <label for="password">Kata Sandi</label>
            <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" required>

            <button type="submit">Masuk</button>
        </form>

        <div class="hint">Contoh akun uji coba: Kode <strong>ADMIN01</strong> • Sandi <strong>admin123</strong></div>
        <a href="{{ route('inventory.scan') }}" class="top-link">Ke Halaman Scan QR (Pengguna / Peminjam)</a>
    </div>
</body>
</html>