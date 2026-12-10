<?php

namespace App\Http\Controllers;

use App\Models\ConsumableItem;
use App\Models\Item;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'all'); // all | peminjaman | pengembalian | nonqr | semua_barang

        $items = Item::withCount('transactions')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $peminjamanList = Transaction::with('item')
            ->where('type', 'peminjaman')
            ->orderByDesc('tx_date')
            ->orderByDesc('tx_time')
            ->orderByDesc('id')
            ->get();

        $pengembalianList = Transaction::with('item')
            ->where('type', 'pengembalian')
            ->orderByDesc('tx_date')
            ->orderByDesc('tx_time')
            ->orderByDesc('id')
            ->get();

        $allTransactions = Transaction::with('item')
            ->orderByDesc('tx_date')
            ->orderByDesc('tx_time')
            ->orderByDesc('id')
            ->get();

        $consumableItems = ConsumableItem::with([
            'entries' => function ($q) {
                $q->orderByDesc('entry_date')->orderByDesc('id');
            },
        ])->orderBy('name')->get();

        // Gabungan semua barang (QR + Non-QR) untuk tabel di slide "Data Semua Barang"
        $combinedItems = collect();

        foreach ($items as $item) {
            $combinedItems->push([
                'name'     => $item->name,
                'category' => 'Barang QR',
                'code'     => $item->code,
                'quantity' => (int) $item->stock,
                'unit'     => $item->unit,
            ]);
        }

        foreach ($consumableItems as $cItem) {
            $combinedItems->push([
                'name'     => $cItem->name,
                'category' => 'Barang Non-QR',
                'code'     => '-',
                'quantity' => (int) $cItem->current_stock,
                'unit'     => $cItem->unit,
            ]);
        }

        // Rekap total per nama barang (misal: PDU = 4, Kamera = 1)
        $summaryByName = $combinedItems
            ->groupBy(fn ($row) => mb_strtolower(trim($row['name'])))
            ->map(function ($group) {
                $first = $group->first();
                return [
                    'name'     => $first['name'],
                    'quantity' => $group->sum('quantity'),
                    'unit'     => $first['unit'],
                ];
            })
            ->values();

        $totalQrItemsCount = $items->count();
        $totalQrStock = $items->sum('stock');
        $totalNonQrStock = $consumableItems->sum('current_stock');
        $grandTotalAllStock = $totalQrStock + $totalNonQrStock;
        $totalPdu = ConsumableItem::whereRaw('LOWER(name) LIKE ?', ['%pdu%'])->sum('current_stock');

        return view('inventory.index', compact(
            'tab',
            'items',
            'peminjamanList',
            'pengembalianList',
            'allTransactions',
            'consumableItems',
            'combinedItems',
            'summaryByName',
            'totalQrItemsCount',
            'totalQrStock',
            'totalNonQrStock',
            'grandTotalAllStock',
            'totalPdu'
        ));
    }

    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'code'  => 'required|string|max:100|unique:items,code',
            'name'  => 'required|string|max:255',
            'stock' => 'required|integer|min:0',
            'unit'  => 'required|string|max:50',
        ]);

        Item::create([
            'code'  => strtoupper(trim($validated['code'])),
            'name'  => trim($validated['name']),
            'stock' => (int) $validated['stock'],
            'unit'  => trim($validated['unit']),
        ]);

        return redirect()->route('inventory.index', ['tab' => 'all'])->with('success', 'Barang QR berhasil ditambahkan.');
    }

    public function destroyItem(Item $item)
    {
        DB::transaction(function () use ($item) {
            foreach ($item->transactions as $trx) {
                if ($trx->photo_path && Storage::disk('public')->exists($trx->photo_path)) {
                    Storage::disk('public')->delete($trx->photo_path);
                }
            }
            $item->delete();
        });

        return redirect()->route('inventory.index', ['tab' => 'all'])->with('success', 'Barang dan riwayat terkait berhasil dihapus.');
    }

    public function destroyTransaction(Transaction $transaction)
    {
        DB::transaction(function () use ($transaction) {
            $trx = Transaction::lockForUpdate()->findOrFail($transaction->id);
            $item = Item::lockForUpdate()->find($trx->item_id);

            if ($item) {
                if ($trx->type === 'peminjaman') {
                    $item->increment('stock', (int) $trx->quantity);
                } elseif ($trx->type === 'pengembalian' || $trx->type === 'penerimaan') {
                    $newStock = max(0, (int) $item->stock - (int) $trx->quantity);
                    $item->update(['stock' => $newStock]);
                }
            }

            if ($trx->photo_path && Storage::disk('public')->exists($trx->photo_path)) {
                Storage::disk('public')->delete($trx->photo_path);
            }

            $trx->delete();
        });

        return back()->with('success', 'Riwayat transaksi berhasil dihapus.');
    }

    public function exportCsv(Request $request)
    {
        $type = $request->query('type', 'items');
        $filename = 'laporan-' . $type . '-' . now()->format('Y-m-d') . '.csv';
        $delimiter = ';';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($type, $delimiter) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fwrite($out, "sep=" . $delimiter . "\r\n");

            if ($type === 'peminjaman' || $type === 'pengembalian' || $type === 'all_trx') {
                fputcsv($out, ['Tanggal', 'Jam', 'Jenis', 'Kode Barang', 'Nama Barang', 'Jumlah', 'Satuan', 'Nama / Ke Siapa', 'Tujuan', 'Kondisi', 'Catatan'], $delimiter);

                $query = Transaction::with('item')
                    ->orderByDesc('tx_date')
                    ->orderByDesc('tx_time')
                    ->orderByDesc('id');

                if ($type === 'peminjaman') {
                    $query->where('type', 'peminjaman');
                } elseif ($type === 'pengembalian') {
                    $query->where('type', 'pengembalian');
                }

                $rows = $query->get();
                foreach ($rows as $trx) {
                    fputcsv($out, [
                        $trx->tx_date ?? $trx->created_at->toDateString(),
                        $trx->tx_time ? substr($trx->tx_time, 0, 5) : $trx->created_at->format('H:i'),
                        strtoupper($trx->type),
                        $trx->item->code ?? '-',
                        $trx->item->name ?? '-',
                        $trx->quantity,
                        $trx->item->unit ?? '',
                        $trx->actor_name,
                        $trx->purpose ?? '-',
                        $trx->condition_status ?? '-',
                        $trx->notes ?? '',
                    ], $delimiter);
                }
                fputcsv($out, ['', '', '', '', 'TOTAL JUMLAH', $rows->sum('quantity'), '', '', '', '', ''], $delimiter);
            } elseif ($type === 'semua_barang') {
                fputcsv($out, ['Nama Barang', 'Kategori', 'Kode', 'Jumlah', 'Satuan'], $delimiter);
                $total = 0;
                foreach (Item::orderBy('name')->get() as $item) {
                    $total += (int) $item->stock;
                    fputcsv($out, [$item->name, 'Barang QR', $item->code, $item->stock, $item->unit], $delimiter);
                }
                foreach (ConsumableItem::orderBy('name')->get() as $c) {
                    $total += (int) $c->current_stock;
                    fputcsv($out, [$c->name, 'Barang Non-QR', '-', $c->current_stock, $c->unit], $delimiter);
                }
                fputcsv($out, ['TOTAL SEMUA BARANG', '', '', $total, ''], $delimiter);
            } elseif ($type === 'nonqr') {
                fputcsv($out, ['Nama Barang Non-QR', 'Jumlah Saat Ini', 'Satuan'], $delimiter);
                $nonQr = ConsumableItem::orderBy('name')->get();
                foreach ($nonQr as $c) {
                    fputcsv($out, [$c->name, $c->current_stock, $c->unit], $delimiter);
                }
                fputcsv($out, ['TOTAL SEMUA NON-QR', $nonQr->sum('current_stock'), ''], $delimiter);
            } else {
                fputcsv($out, ['Kode Barang', 'Nama Barang', 'Jumlah Saat Ini', 'Satuan'], $delimiter);
                $items = Item::orderByDesc('created_at')->get();
                foreach ($items as $item) {
                    fputcsv($out, [$item->code, $item->name, $item->stock, $item->unit], $delimiter);
                }
                fputcsv($out, ['', 'TOTAL SEMUA BARANG QR', $items->sum('stock'), ''], $delimiter);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function scanPage(Request $request, ?string $code = null)
    {
        $rawCode = $code ?? $request->query('code');
        $resolvedCode = null;
        $item = null;

        if ($rawCode !== null && trim($rawCode) !== '') {
            $resolvedCode = trim($rawCode);
            $item = Item::with([
                'transactions' => function ($q) {
                    $q->orderByDesc('tx_date')->orderByDesc('tx_time')->orderByDesc('id');
                },
            ])->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($resolvedCode)])->first();
        }

        return view('inventory.scan', [
            'item' => $item,
            'code' => $resolvedCode,
        ]);
    }

    public function findByCode(string $code)
    {
        $clean = trim($code);
        $item = Item::whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($clean)])->first();

        if (!$item) {
            return response()->json(['message' => 'Barang tidak ditemukan'], 404);
        }

        return response()->json([
            'id'    => $item->id,
            'code'  => $item->code,
            'name'  => $item->name,
            'stock' => $item->stock,
            'unit'  => $item->unit,
            'url'   => route('inventory.scan', ['code' => $item->code]),
        ]);
    }

    public function storeTransaction(Request $request)
    {
        $validated = $request->validate([
            'item_id'          => 'required|exists:items,id',
            'type'             => 'required|in:peminjaman,pengembalian,penerimaan',
            'tx_date'          => 'required|date',
            'tx_time'          => 'required',
            'quantity'         => 'required|integer|min:1',
            'actor_name'       => 'required|string|max:255',
            'purpose'          => 'required|string|max:255',
            'condition_status' => 'required|string|max:255',
            'notes'            => 'nullable|string|max:500',
            'photo'            => 'required|image|max:5120',
        ]);

        $photoPath = $request->file('photo')->store('bukti-transaksi', 'public');

        try {
            DB::transaction(function () use ($validated, $photoPath) {
                $item = Item::lockForUpdate()->findOrFail($validated['item_id']);
                $qty = (int) $validated['quantity'];

                if ($validated['type'] === 'peminjaman') {
                    if ($item->stock < $qty) {
                        throw new \RuntimeException("Stok tidak cukup. Tersedia: {$item->stock} {$item->unit}.");
                    }
                    $item->decrement('stock', $qty);
                } else {
                    $item->increment('stock', $qty);
                }

                Transaction::create([
                    'item_id'          => $item->id,
                    'type'             => $validated['type'],
                    'tx_date'          => $validated['tx_date'],
                    'tx_time'          => $validated['tx_time'],
                    'quantity'         => $qty,
                    'actor_name'       => trim($validated['actor_name']),
                    'purpose'          => trim($validated['purpose']),
                    'condition_status' => trim($validated['condition_status']),
                    'notes'            => !empty($validated['notes']) ? trim($validated['notes']) : null,
                    'photo_path'       => $photoPath,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $item = Item::find($validated['item_id']);

        return redirect()
            ->route('inventory.scan', ['code' => $item->code])
            ->with('success', 'Data tersimpan! Nama barang: ' . $item->name . ' • Stok sekarang: ' . $item->stock . ' ' . $item->unit . '.');
    }
}