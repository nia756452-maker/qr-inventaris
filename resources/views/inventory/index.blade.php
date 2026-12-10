<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Akun Utama - Inventaris</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 1120px; margin: 0 auto; padding: 16px; background: #f8fafc; color: #0f172a; }
        .top-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
        .btn { display: inline-block; padding: 8px 13px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #0f172a; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #0f172a; }
        .btn-danger { background: #fee2e2; color: #991b1b; }
        .btn-export { background: #dcfce7; color: #166534; }
        .slide-nav { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; margin-bottom: 14px; }
        .tab-link { white-space: nowrap; padding: 9px 14px; border-radius: 999px; text-decoration: none; font-size: 13px; font-weight: 600; background: #e2e8f0; color: #334155; }
        .tab-link.active { background: #0f172a; color: #fff; }
        .card { background: #fff; border-radius: 12px; padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .grid-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; }
        label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px; }
        input, select { width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 14px; box-sizing: border-box; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 9px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
        .table-wrap { overflow-x: auto; }
        .qr-box { display: inline-block; padding: 5px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; }
        .proof-img { width: 56px; height: 56px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; }
        .total-box { margin-top: 14px; padding: 12px 14px; border-radius: 10px; background: #eef2ff; color: #1e1b4b; font-size: 15px; font-weight: 700; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; }
        .total-row td { background: #eef2ff; color: #1e1b4b; font-weight: 700; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; }
        .alert-err { background: #fee2e2; color: #991b1b; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .badge-peminjaman { background: #fef3c7; color: #92400e; }
        .badge-pengembalian { background: #dbeafe; color: #1e40af; }
        .badge-penerimaan { background: #dcfce7; color: #166534; }
        .site-footer { margin-top: 20px; padding-top: 12px; text-align: center; font-size: 12px; color: #64748b; }
        @media print {
            @page { margin: 12mm; }
            .no-print { display: none !important; }
            body { background: #fff; max-width: 100%; margin: 0; padding: 0; color: #000; }
            .card { box-shadow: none; border: 1px solid #cbd5e1; border-radius: 0; padding: 12px; margin-bottom: 0; }
            .table-wrap { overflow: visible; }
            table { font-size: 12px; }
            th, td { border-bottom: 1px solid #94a3b8; padding: 6px 8px; }
            .total-row td { background: #f1f5f9 !important; color: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="top-bar no-print">
        <div>
            <h2 style="margin:0;">Akun Utama ({{ session('admin_code') }})</h2>
            <div style="font-size:12px; color:#64748b;">Kelola barang, riwayat terbaru ke bawah, hapus data, & download/cetak PDF</div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <a href="{{ route('inventory.scan') }}" class="btn btn-secondary">Halaman Scan QR</a>
            <button type="button" onclick="window.print()" class="btn btn-primary">Simpan / Print PDF</button>
            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-secondary">Keluar</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert-ok no-print">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-err no-print">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-err no-print">{{ $errors->first() }}</div>
    @endif

    <div class="slide-nav no-print">
        <a href="{{ route('inventory.index', ['tab' => 'all']) }}" class="tab-link {{ $tab === 'all' ? 'active' : '' }}">Semua Data Barang & Riwayat</a>
        <a href="{{ route('inventory.index', ['tab' => 'peminjaman']) }}" class="tab-link {{ $tab === 'peminjaman' ? 'active' : '' }}">Peminjaman ({{ $peminjamanList->count() }})</a>
        <a href="{{ route('inventory.index', ['tab' => 'pengembalian']) }}" class="tab-link {{ $tab === 'pengembalian' ? 'active' : '' }}">Pengembalian ({{ $pengembalianList->count() }})</a>
        <a href="{{ route('inventory.index', ['tab' => 'nonqr']) }}" class="tab-link {{ $tab === 'nonqr' ? 'active' : '' }}">Barang Non-QR</a>
        <a href="{{ route('inventory.index', ['tab' => 'semua_barang']) }}" class="tab-link {{ $tab === 'semua_barang' ? 'active' : '' }}">Data Semua Barang</a>
    </div>

    @if($tab === 'all')
        <div class="card no-print">
            <h3 style="margin-top:0;">Tambah Barang Baru (Buat QR)</h3>
            <form action="{{ route('items.store') }}" method="POST">
                @csrf
                <div class="grid-form">
                    <div>
                        <label for="code">Kode Barang</label>
                        <input type="text" name="code" id="code" value="{{ old('code') }}" placeholder="Contoh: BRG-001" required>
                    </div>
                    <div>
                        <label for="name">Nama Barang</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Contoh: Proyektor / HT" required>
                    </div>
                    <div>
                        <label for="stock">Jumlah / Stok Awal</label>
                        <input type="number" name="stock" id="stock" min="0" value="{{ old('stock', 0) }}" required>
                    </div>
                    <div>
                        <label for="unit">Satuan</label>
                        <input type="text" name="unit" id="unit" value="{{ old('unit', 'unit') }}" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:10px;">Simpan & Buat QR</button>
            </form>
        </div>

        <div class="card">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <h3 style="margin:0;">Semua Data Barang QR</h3>
                <a href="{{ route('inventory.export', ['type' => 'items']) }}" class="btn btn-export no-print">Download Data Barang (Excel/CSV)</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Jumlah Saat Ini</th>
                            <th>QR Code</th>
                            <th class="no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td><strong>{{ $item->code }}</strong></td>
                                <td>{{ $item->name }}</td>
                                <td><strong>{{ $item->stock }}</strong> {{ $item->unit }}</td>
                                <td>
                                    <div class="qr-box">
                                        <div class="qr-target" data-url="{{ route('inventory.scan', ['code' => $item->code]) }}" data-code="{{ $item->code }}"></div>
                                    </div>
                                </td>
                                <td class="no-print" style="white-space:nowrap;">
                                    <a href="{{ route('inventory.scan', ['code' => $item->code]) }}" class="btn btn-secondary">Scan / Form</a>
                                    <form action="{{ route('items.destroy', $item->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus barang {{ $item->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center; color:#64748b;">Belum ada data barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="total-box">
                <span>Total Jenis Barang QR: {{ $totalQrItemsCount }} jenis</span>
                <span>Total Jumlah Semua Barang (QR + Non-QR): {{ $grandTotalAllStock }}</span>
            </div>
        </div>

        <div class="card">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <h3 style="margin:0;">Semua Riwayat Transaksi (Terbaru di Atas)</h3>
                <a href="{{ route('inventory.export', ['type' => 'all_trx']) }}" class="btn btn-export no-print">Download Riwayat (Excel/CSV)</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal & Jam</th>
                            <th>Jenis</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Nama / Ke Siapa</th>
                            <th>Tujuan</th>
                            <th>Kondisi</th>
                            <th>Bukti Foto</th>
                            <th class="no-print">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allTransactions as $trx)
                            <tr>
                                <td>{{ $trx->tx_date ?? $trx->created_at->toDateString() }} {{ $trx->tx_time ? substr($trx->tx_time, 0, 5) : $trx->created_at->format('H:i') }}</td>
                                <td><span class="badge badge-{{ $trx->type }}">{{ strtoupper($trx->type) }}</span></td>
                                <td><strong>{{ $trx->item->name ?? '-' }}</strong> ({{ $trx->item->code ?? '' }})</td>
                                <td><strong>{{ $trx->quantity }}</strong> {{ $trx->item->unit ?? '' }}</td>
                                <td>{{ $trx->actor_name }}</td>
                                <td>{{ $trx->purpose ?? '-' }}</td>
                                <td>{{ $trx->condition_status ?? '-' }}</td>
                                <td>
                                    @if($trx->photo_path)
                                        <a href="{{ asset('storage/' . $trx->photo_path) }}" target="_blank">
                                            <img src="{{ asset('storage/' . $trx->photo_path) }}" class="proof-img" alt="Bukti">
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="no-print">
                                    <form action="{{ route('transactions.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat transaksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" style="text-align:center; color:#64748b;">Belum ada riwayat transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'peminjaman')
        <div class="card">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <h3 style="margin:0;">Riwayat Peminjaman (Terbaru di Atas)</h3>
                <a href="{{ route('inventory.export', ['type' => 'peminjaman']) }}" class="btn btn-export no-print">Download Peminjaman (Excel/CSV)</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal & Jam</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Peminjam / Ke Siapa</th>
                            <th>Tujuan</th>
                            <th>Kondisi Saat Dipinjam</th>
                            <th>Bukti Foto</th>
                            <th class="no-print">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($peminjamanList as $trx)
                            <tr>
                                <td>{{ $trx->tx_date ?? $trx->created_at->toDateString() }} {{ $trx->tx_time ? substr($trx->tx_time, 0, 5) : $trx->created_at->format('H:i') }}</td>
                                <td><strong>{{ $trx->item->name ?? '-' }}</strong> ({{ $trx->item->code ?? '' }})</td>
                                <td><strong>{{ $trx->quantity }}</strong> {{ $trx->item->unit ?? '' }}</td>
                                <td>{{ $trx->actor_name }}</td>
                                <td>{{ $trx->purpose ?? '-' }}</td>
                                <td>{{ $trx->condition_status ?? '-' }}</td>
                                <td>
                                    @if($trx->photo_path)
                                        <a href="{{ asset('storage/' . $trx->photo_path) }}" target="_blank">
                                            <img src="{{ asset('storage/' . $trx->photo_path) }}" class="proof-img" alt="Bukti Peminjaman">
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="no-print">
                                    <form action="{{ route('transactions.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat peminjaman ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="text-align:center; color:#64748b;">Belum ada data peminjaman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="total-box">
                <span>Total Transaksi Peminjaman: {{ $peminjamanList->count() }}</span>
                <span>Total Unit Dipinjam: {{ $peminjamanList->sum('quantity') }}</span>
            </div>
        </div>
    @elseif($tab === 'pengembalian')
        <div class="card">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <h3 style="margin:0;">Riwayat Pengembalian (Terbaru di Atas)</h3>
                <a href="{{ route('inventory.export', ['type' => 'pengembalian']) }}" class="btn btn-export no-print">Download Pengembalian (Excel/CSV)</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal & Jam</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Pengembali / Ke Siapa</th>
                            <th>Tujuan / Keterangan</th>
                            <th>Kondisi Saat Dikembalikan</th>
                            <th>Bukti Foto</th>
                            <th class="no-print">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pengembalianList as $trx)
                            <tr>
                                <td>{{ $trx->tx_date ?? $trx->created_at->toDateString() }} {{ $trx->tx_time ? substr($trx->tx_time, 0, 5) : $trx->created_at->format('H:i') }}</td>
                                <td><strong>{{ $trx->item->name ?? '-' }}</strong> ({{ $trx->item->code ?? '' }})</td>
                                <td><strong>{{ $trx->quantity }}</strong> {{ $trx->item->unit ?? '' }}</td>
                                <td>{{ $trx->actor_name }}</td>
                                <td>{{ $trx->purpose ?? '-' }}</td>
                                <td>{{ $trx->condition_status ?? '-' }}</td>
                                <td>
                                    @if($trx->photo_path)
                                        <a href="{{ asset('storage/' . $trx->photo_path) }}" target="_blank">
                                            <img src="{{ asset('storage/' . $trx->photo_path) }}" class="proof-img" alt="Bukti Pengembalian">
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="no-print">
                                    <form action="{{ route('transactions.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat pengembalian ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="text-align:center; color:#64748b;">Belum ada data pengembalian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="total-box">
                <span>Total Transaksi Pengembalian: {{ $pengembalianList->count() }}</span>
                <span>Total Unit Dikembalikan: {{ $pengembalianList->sum('quantity') }}</span>
            </div>
        </div>
    @elseif($tab === 'nonqr')
        <div class="card no-print">
            <h3 style="margin-top:0;">Tambah Jenis Barang Non-QR (Tanpa QR)</h3>
            <form action="{{ route('consumables.items.store') }}" method="POST">
                @csrf
                <div class="grid-form">
                    <div>
                        <label for="c_name">Nama Barang</label>
                        <input type="text" name="name" id="c_name" placeholder="Contoh: Baju PDU / Kamera" required>
                    </div>
                    <div>
                        <label for="c_unit">Satuan</label>
                        <input type="text" name="unit" id="c_unit" value="pcs" required>
                    </div>
                    <div>
                        <label for="c_stock">Jumlah Awal</label>
                        <input type="number" name="initial_stock" id="c_stock" min="0" value="0">
                    </div>
                    <div>
                        <label for="c_date">Tanggal</label>
                        <input type="date" name="entry_date" id="c_date" value="{{ now()->toDateString() }}">
                    </div>
                    <div>
                        <label for="c_actor">Ditambah Oleh</label>
                        <input type="text" name="actor_name" id="c_actor" placeholder="Nama orang / admin">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:10px;">Tambah Jenis Barang</button>
            </form>
        </div>

        <div class="card no-print">
            <h3 style="margin-top:0;">Catat Pembelian / Penambahan / Pengurangan (Non-QR)</h3>
            <form action="{{ route('consumables.entries.store') }}" method="POST">
                @csrf
                <div class="grid-form">
                    <div>
                        <label for="consumable_item_id">Pilih Barang</label>
                        <select name="consumable_item_id" id="consumable_item_id" required>
                            @foreach($consumableItems as $cItem)
                                <option value="{{ $cItem->id }}">{{ $cItem->name }} (Saat ini: {{ $cItem->current_stock }} {{ $cItem->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="mode">Aksi</label>
                        <select name="mode" id="mode" required>
                            <option value="pembelian">Pembelian (+ Jumlah)</option>
                            <option value="penyesuaian_tambah">Tambah (+ Jumlah)</option>
                            <option value="penyesuaian_kurang">Kurangi (- Jumlah)</option>
                        </select>
                    </div>
                    <div>
                        <label for="entry_date">Tanggal</label>
                        <input type="date" name="entry_date" id="entry_date" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div>
                        <label for="quantity">Jumlah</label>
                        <input type="number" name="quantity" id="quantity" min="1" value="1" required>
                    </div>
                    <div>
                        <label for="actor_name">Nama Orang / Pencatat</label>
                        <input type="text" name="actor_name" id="actor_name" placeholder="Siapa yang menambah/mencatat">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:10px;">Simpan Catatan</button>
            </form>
        </div>

        <div class="card">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <h3 style="margin:0;">Daftar Barang Non-QR & Rekap Jumlah</h3>
                <a href="{{ route('inventory.export', ['type' => 'nonqr']) }}" class="btn btn-export no-print">Download Excel (CSV)</a>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
                @foreach($consumableItems as $cItem)
                    <span class="tab-link active" style="background:#f1f5f9; color:#0f172a; border:1px solid #cbd5e1;">
                        {{ $cItem->name }}: {{ $cItem->current_stock }} {{ $cItem->unit }}
                    </span>
                @endforeach
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Jumlah Saat Ini</th>
                            <th class="no-print">Edit Langsung Jumlah</th>
                            <th class="no-print">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($consumableItems as $cItem)
                            <tr>
                                <td><strong>{{ $cItem->name }}</strong></td>
                                <td><strong>{{ $cItem->current_stock }}</strong> {{ $cItem->unit }}</td>
                                <td class="no-print">
                                    <form action="{{ route('consumables.items.stock', $cItem->id) }}" method="POST" style="display:flex; gap:6px; align-items:center;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="current_stock" min="0" value="{{ $cItem->current_stock }}" style="width:90px;">
                                        <button type="submit" class="btn btn-secondary">Update</button>
                                    </form>
                                </td>
                                <td class="no-print">
                                    <form action="{{ route('consumables.items.destroy', $cItem->id) }}" method="POST" onsubmit="return confirm('Hapus {{ $cItem->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center; color:#64748b;">Belum ada barang non-QR.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h4 style="margin-top:18px;">Riwayat Penambahan / Perubahan Non-QR (Terbaru di Atas)</h4>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Keterangan & Orang</th>
                            <th>Jumlah</th>
                            <th class="no-print">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $hasNonQrHistory = false; @endphp
                        @foreach($consumableItems as $cItem)
                            @foreach($cItem->entries as $entry)
                                @php $hasNonQrHistory = true; @endphp
                                <tr>
                                    <td>{{ $entry->entry_date }}</td>
                                    <td><strong>{{ $cItem->name }}</strong></td>
                                    <td>{{ str_replace('_', ' ', ucfirst($entry->mode)) }} {{ $entry->notes ? '— ' . $entry->notes : '' }}</td>
                                    <td><strong>{{ $entry->quantity }}</strong> {{ $cItem->unit }}</td>
                                    <td class="no-print">
                                        <form action="{{ route('consumables.entries.destroy', $entry->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                        @if(!$hasNonQrHistory)
                            <tr><td colspan="5" style="text-align:center; color:#64748b;">Belum ada riwayat.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <div class="total-box">
                <span>Total Baju PDU: {{ $totalPdu }} pcs</span>
                <span>Total Semua Barang Non-QR: {{ $totalNonQrStock }}</span>
            </div>
        </div>
    @elseif($tab === 'semua_barang')
        <div class="card">
            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                <h3 style="margin:0;">Data Semua Barang</h3>
                <div class="no-print" style="display:flex; flex-wrap:wrap; gap:8px;">
                    <button type="button" onclick="window.print()" class="btn btn-secondary">Simpan / Print PDF</button>
                    <a href="{{ route('inventory.export', ['type' => 'semua_barang']) }}" class="btn btn-export">Download Excel (CSV)</a>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Jenis</th>
                            <th>Kode</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($combinedItems as $row)
                            <tr>
                                <td><strong>{{ $row['name'] }}</strong></td>
                                <td>{{ $row['category'] }}</td>
                                <td>{{ $row['code'] }}</td>
                                <td><strong>{{ $row['quantity'] }}</strong></td>
                                <td>{{ $row['unit'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center; color:#64748b;">Belum ada data barang.</td></tr>
                        @endforelse
                        <tr class="total-row">
                            <td colspan="3">TOTAL SEMUA BARANG</td>
                            <td>{{ $grandTotalAllStock }}</td>
                            <td>item/unit</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="site-footer">
        &copy; {{ date('Y') }} Hak Cipta Dilindungi &bull; by {{ env('APP_COPYRIGHT_BY', 'Nia') }}
    </div>

    <script>
        document.querySelectorAll('.qr-target').forEach((el) => {
            const qrPayload = el.getAttribute('data-url') || el.getAttribute('data-code');
            new QRCode(el, {
                text: qrPayload,
                width: 76,
                height: 76
            });
        });
    </script>
</body>
</html>