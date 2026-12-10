<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Barang</title>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 620px; margin: 0 auto; padding: 16px; background: #f8fafc; color: #0f172a; }
        .card { background: #fff; border-radius: 12px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        label { display: block; font-size: 14px; font-weight: 600; margin-top: 10px; margin-bottom: 4px; }
        input, select, textarea, button { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 15px; box-sizing: border-box; }
        button { background: #0f172a; color: #fff; font-weight: 600; border: none; margin-top: 14px; cursor: pointer; }
        .manual-row { display: flex; gap: 8px; margin-top: 12px; }
        .manual-row input { flex: 1; }
        .manual-row button { width: auto; margin-top: 0; padding: 10px 16px; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 12px; }
        .alert-err { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 12px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .item-banner { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 12px; margin-bottom: 10px; }
        .item-name { font-size: 21px; font-weight: 700; color: #0f172a; margin: 2px 0; }
        .preview-box { margin-top: 8px; }
        .preview-box img { max-width: 180px; max-height: 180px; border-radius: 8px; border: 1px solid #cbd5e1; object-fit: cover; }
    </style>
</head>
<body>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h2 style="margin:0;">Scan QR Barang</h2>
        <a href="{{ route('login') }}">Akun Utama</a>
    </div>

    @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-err">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div id="reader" style="width:100%;"></div>
        <div id="scan-status" style="margin-top:8px; font-size:13px; color:#475569;">Arahkan kamera ke QR Code barang...</div>

        <form action="{{ route('inventory.scan') }}" method="GET" class="manual-row">
            <input type="text" name="code" placeholder="Atau ketik kode barang (misal: BRG-001)" value="{{ $code ?? '' }}">
            <button type="submit">Cari</button>
        </form>
    </div>

    @if($item)
        <div class="card">
            <div class="item-banner">
                <div style="font-size:12px; color:#1d4ed8; font-weight:600;">NAMA BARANG TERDETEKSI</div>
                <div class="item-name">{{ $item->name }}</div>
                <div style="font-size:13px; color:#334155;">
                    Kode: <strong>{{ $item->code }}</strong> • Stok saat ini: <strong>{{ $item->stock }} {{ $item->unit }}</strong>
                </div>
            </div>

            <form action="{{ route('transactions.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="item_id" value="{{ $item->id }}">

                <label for="type">Jenis Transaksi</label>
                <select name="type" id="type" required onchange="updateFormLabels()">
                    <option value="peminjaman" {{ old('type', 'peminjaman') === 'peminjaman' ? 'selected' : '' }}>Peminjaman Barang</option>
                    <option value="pengembalian" {{ old('type') === 'pengembalian' ? 'selected' : '' }}>Pengembalian Barang</option>
                </select>

                <div class="row-2">
                    <div>
                        <label for="tx_date" id="date-label">Tanggal Peminjaman</label>
                        <input type="date" name="tx_date" id="tx_date" value="{{ old('tx_date', now()->toDateString()) }}" required>
                    </div>
                    <div>
                        <label for="tx_time">Jam</label>
                        <input type="time" name="tx_time" id="tx_time" value="{{ old('tx_time', now()->format('H:i')) }}" required>
                    </div>
                </div>

                <label for="quantity">Jumlah ({{ $item->unit }})</label>
                <input type="number" name="quantity" id="quantity" min="1" value="{{ old('quantity', 1) }}" required>

                <label for="actor_name" id="actor-label">Nama Peminjam / Ke Siapa</label>
                <input type="text" name="actor_name" id="actor_name" value="{{ old('actor_name') }}" placeholder="Contoh: Andi / Lab Komputer" required>

                <label for="purpose" id="purpose-label">Tujuan Peminjaman</label>
                <input type="text" name="purpose" id="purpose" value="{{ old('purpose') }}" placeholder="Contoh: Kegiatan rapat / praktik lapangan" required>

                <label for="condition_status" id="condition-label">Kondisi Barang Saat Dipinjam</label>
                <select name="condition_status" id="condition_status" required>
                    <option value="Baik" {{ old('condition_status') === 'Baik' ? 'selected' : '' }}>Baik</option>
                    <option value="Cukup Baik / Ada Lecet Ringan" {{ old('condition_status') === 'Cukup Baik / Ada Lecet Ringan' ? 'selected' : '' }}>Cukup Baik / Ada Lecet Ringan</option>
                    <option value="Perlu Perbaikan / Rusak" {{ old('condition_status') === 'Perlu Perbaikan / Rusak' ? 'selected' : '' }}>Perlu Perbaikan / Rusak</option>
                </select>

                <label for="photo" id="photo-label">Bukti Foto Peminjaman</label>
                <input type="file" name="photo" id="photo" accept="image/*" capture="environment" required onchange="previewPhoto(event)">
                <div class="preview-box" id="photo-preview"></div>

                <label for="notes">Catatan Tambahan (Opsional)</label>
                <textarea name="notes" id="notes" rows="2" placeholder="Keterangan tambahan...">{{ old('notes') }}</textarea>

                <button type="submit">Simpan Data</button>
            </form>
        </div>
    @elseif($code)
        <div class="card alert-err">Barang dengan kode <strong>{{ $code }}</strong> tidak ditemukan.</div>
    @endif

    <script>
        function updateFormLabels() {
            const type = document.getElementById('type')?.value;
            const isReturn = type === 'pengembalian';

            const dateLabel = document.getElementById('date-label');
            const actorLabel = document.getElementById('actor-label');
            const purposeLabel = document.getElementById('purpose-label');
            const purposeInput = document.getElementById('purpose');
            const conditionLabel = document.getElementById('condition-label');
            const photoLabel = document.getElementById('photo-label');

            if (dateLabel) dateLabel.textContent = isReturn ? 'Tanggal Pengembalian' : 'Tanggal Peminjaman';
            if (actorLabel) actorLabel.textContent = isReturn ? 'Nama Pengembali / Ke Siapa' : 'Nama Peminjam / Ke Siapa';
            if (purposeLabel) purposeLabel.textContent = isReturn ? 'Tujuan / Keterangan Pengembalian' : 'Tujuan Peminjaman';
            if (purposeInput) {
                purposeInput.placeholder = isReturn
                    ? 'Contoh: Pengembalian setelah kegiatan'
                    : 'Contoh: Kegiatan rapat / praktik lapangan';
            }
            if (conditionLabel) conditionLabel.textContent = isReturn ? 'Kondisi Barang Saat Dikembalikan' : 'Kondisi Barang Saat Dipinjam';
            if (photoLabel) photoLabel.textContent = isReturn ? 'Bukti Foto Pengembalian' : 'Bukti Foto Peminjaman';
        }
        updateFormLabels();

        function previewPhoto(event) {
            const container = document.getElementById('photo-preview');
            container.innerHTML = '';
            const file = event.target.files?.[0];
            if (!file) return;
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            container.appendChild(img);
        }

        let isNavigating = false;
        const scanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: { width: 240, height: 240 } }, false);
        scanner.render((decodedText) => {
            if (isNavigating) return;
            isNavigating = true;
            const cleanCode = decodedText.trim();
            scanner.clear().catch(() => {});
            document.getElementById('scan-status').textContent = "Terdeteksi kode: " + cleanCode + ", memuat nama barang...";

            fetch("{{ url('/api/items/by-code') }}/" + encodeURIComponent(cleanCode))
                .then(res => res.ok ? res.json() : null)
                .then(data => {
                    if (data && data.url) {
                        window.location.href = data.url;
                    } else {
                        window.location.href = "{{ url('/scan') }}/" + encodeURIComponent(cleanCode);
                    }
                })
                .catch(() => {
                    window.location.href = "{{ url('/scan') }}/" + encodeURIComponent(cleanCode);
                });
        });
    </script>
</body>
</html>