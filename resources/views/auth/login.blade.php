<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Akun Utama - Inventaris</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 420px; margin: 40px auto; padding: 16px; background: #f8fafc; color: #0f172a; }
        .card { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        input { width: 100%; padding: 9px 11px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 14px; box-sizing: border-box; margin-bottom: 12px; }
        .btn { width: 100%; padding: 10px 14px; border-radius: 8px; border: none; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-block; text-align: center; box-sizing: border-box; }
        .btn-primary { background: #0f172a; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #0f172a; margin-top: 8px; }
        .alert-err { background: #fee2e2; color: #991b1b; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; font-size: 13px; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; font-size: 13px; }
        .footer-note { margin-top: 16px; text-align: center; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="card">
        <h2 style="margin-top:0; margin-bottom:6px;">Masuk Akun Utama</h2>
        <div style="font-size:13px; color:#64748b; margin-bottom:14px;">Masukkan kode akses dan kata sandi akun utama</div>

        @if(session('error'))
            <div class="alert-err">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="alert-ok">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert-err">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST">
            @csrf
            <label for="access_code">Kode Akses</label>
            <input type="text" name="access_code" id="access_code" value="{{ old('access_code') }}" placeholder="Contoh: FAIR" required autofocus>

            <label for="password">Kata Sandi</label>
            <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" required>

            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>

        <a href="{{ route('inventory.scan') }}" class="btn btn-secondary">Buka Halaman Scan QR</a>

        <div class="footer-note">
            &copy; {{ date('Y') }} Hak Cipta Dilindungi &bull; by {{ env('APP_COPYRIGHT_BY', 'Nia') }}
        </div>
    </div>
</body>
</html>