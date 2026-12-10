<?php

namespace App\Http\Controllers;

use App\Models\ConsumableEntry;
use App\Models\ConsumableItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsumableController extends Controller
{
    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'unit'          => 'required|string|max:50',
            'initial_stock' => 'nullable|integer|min:0',
            'entry_date'    => 'nullable|date',
            'actor_name'    => 'nullable|string|max:255',
        ]);

        $initStock = (int) ($validated['initial_stock'] ?? 0);
        $actor = !empty($validated['actor_name']) ? trim($validated['actor_name']) : 'Admin';

        DB::transaction(function () use ($validated, $initStock, $actor) {
            $item = ConsumableItem::create([
                'name'          => trim($validated['name']),
                'unit'          => trim($validated['unit']),
                'current_stock' => $initStock,
            ]);

            if ($initStock > 0) {
                ConsumableEntry::create([
                    'consumable_item_id' => $item->id,
                    'mode'               => 'pembelian',
                    'entry_date'         => $validated['entry_date'] ?? now()->toDateString(),
                    'quantity'           => $initStock,
                    'notes'              => 'Ditambah oleh: ' . $actor,
                ]);
            }
        });

        return redirect()->route('inventory.index', ['tab' => 'nonqr'])->with('success', 'Barang non-QR berhasil ditambahkan.');
    }

    public function destroyItem(ConsumableItem $consumableItem)
    {
        $consumableItem->delete();

        return redirect()->route('inventory.index', ['tab' => 'nonqr'])->with('success', 'Barang non-QR berhasil dihapus.');
    }

    public function storeEntry(Request $request)
    {
        $validated = $request->validate([
            'consumable_item_id' => 'required|exists:consumable_items,id',
            'mode'               => 'required|in:pembelian,penyesuaian_tambah,penyesuaian_kurang',
            'entry_date'         => 'required|date',
            'quantity'           => 'required|integer|min:1',
            'actor_name'         => 'nullable|string|max:255',
            'notes'              => 'nullable|string|max:500',
        ]);

        $actor = !empty($validated['actor_name']) ? trim($validated['actor_name']) : 'Admin';
        $extraNote = !empty($validated['notes']) ? ' — ' . trim($validated['notes']) : '';
        $finalNote = 'Oleh: ' . $actor . $extraNote;

        try {
            DB::transaction(function () use ($validated, $finalNote) {
                $item = ConsumableItem::lockForUpdate()->findOrFail($validated['consumable_item_id']);
                $qty = (int) $validated['quantity'];

                if ($validated['mode'] === 'penyesuaian_kurang') {
                    if ($item->current_stock < $qty) {
                        throw new \RuntimeException("Jumlah tidak mencukupi. Stok saat ini: {$item->current_stock} {$item->unit}.");
                    }
                    $item->decrement('current_stock', $qty);
                } else {
                    $item->increment('current_stock', $qty);
                }

                ConsumableEntry::create([
                    'consumable_item_id' => $item->id,
                    'mode'               => $validated['mode'],
                    'entry_date'         => $validated['entry_date'],
                    'quantity'           => $qty,
                    'notes'              => $finalNote,
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('inventory.index', ['tab' => 'nonqr'])->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.index', ['tab' => 'nonqr'])->with('success', 'Riwayat barang non-QR berhasil disimpan.');
    }

    public function destroyEntry(ConsumableEntry $consumableEntry)
    {
        DB::transaction(function () use ($consumableEntry) {
            $entry = ConsumableEntry::lockForUpdate()->findOrFail($consumableEntry->id);
            $item = ConsumableItem::lockForUpdate()->find($entry->consumable_item_id);

            if ($item) {
                $qty = (int) $entry->quantity;
                if ($entry->mode === 'penyesuaian_kurang') {
                    // Membatalkan pengurangan berarti menambah stok kembali
                    $item->increment('current_stock', $qty);
                } else {
                    // Membatalkan pembelian / penambahan berarti mengurangi stok kembali (minimal 0)
                    $newStock = max(0, (int) $item->current_stock - $qty);
                    $item->update(['current_stock' => $newStock]);
                }
            }

            $entry->delete();
        });

        return redirect()->route('inventory.index', ['tab' => 'nonqr'])->with('success', 'Riwayat penambahan/perubahan non-QR berhasil dihapus.');
    }

    public function updateStockDirect(Request $request, ConsumableItem $consumableItem)
    {
        $validated = $request->validate([
            'current_stock' => 'required|integer|min:0',
            'notes'         => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($consumableItem, $validated) {
            $item = ConsumableItem::lockForUpdate()->findOrFail($consumableItem->id);
            $newStock = (int) $validated['current_stock'];
            $diff = $newStock - $item->current_stock;

            if ($diff !== 0) {
                ConsumableEntry::create([
                    'consumable_item_id' => $item->id,
                    'mode'               => $diff > 0 ? 'penyesuaian_tambah' : 'penyesuaian_kurang',
                    'entry_date'         => now()->toDateString(),
                    'quantity'           => abs($diff),
                    'notes'              => !empty($validated['notes']) ? trim($validated['notes']) : 'Oleh: Admin (Edit langsung)',
                ]);
                $item->update(['current_stock' => $newStock]);
            }
        });

        return redirect()->route('inventory.index', ['tab' => 'nonqr'])->with('success', 'Jumlah barang berhasil diperbarui.');
    }
}