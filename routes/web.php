<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsumableController;
use App\Http\Controllers\InventoryController;
use App\Models\ConsumableEntry;
use App\Models\ConsumableItem;
use App\Models\Item;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman Scan QR untuk umum / orang lain yang scan
Route::get('/scan/{code?}', [InventoryController::class, 'scanPage'])->name('inventory.scan');
Route::get('/api/items/by-code/{code}', [InventoryController::class, 'findByCode'])->name('items.by_code');
Route::post('/transactions', [InventoryController::class, 'storeTransaction'])->name('transactions.store');

// Login & Logout Akun Utama
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Area Akun Utama (wajib login)
$requireAdmin = function (Request $request, \Closure $next) {
    if (!$request->session()->get('is_admin')) {
        return redirect()->route('login')->with('error', 'Silakan masuk dengan kode dan kata sandi akun utama terlebih dahulu.');
    }
    return $next($request);
};

Route::middleware([])->group(function () use ($requireAdmin) {
    Route::get('/', function (Request $request) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(InventoryController::class)->index($req));
    })->name('inventory.index');

    Route::get('/export', function (Request $request) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(InventoryController::class)->exportCsv($req));
    })->name('inventory.export');

    Route::post('/items', function (Request $request) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(InventoryController::class)->storeItem($req));
    })->name('items.store');

    Route::delete('/items/{item}', function (Request $request, Item $item) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(InventoryController::class)->destroyItem($item));
    })->name('items.destroy');

    Route::delete('/transactions/{transaction}', function (Request $request, Transaction $transaction) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(InventoryController::class)->destroyTransaction($transaction));
    })->name('transactions.destroy');

    Route::post('/consumables/items', function (Request $request) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(ConsumableController::class)->storeItem($req));
    })->name('consumables.items.store');

    Route::delete('/consumables/items/{consumableItem}', function (Request $request, ConsumableItem $consumableItem) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(ConsumableController::class)->destroyItem($consumableItem));
    })->name('consumables.items.destroy');

    Route::post('/consumables/entries', function (Request $request) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(ConsumableController::class)->storeEntry($req));
    })->name('consumables.entries.store');

    Route::delete('/consumables/entries/{consumableEntry}', function (Request $request, ConsumableEntry $consumableEntry) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(ConsumableController::class)->destroyEntry($consumableEntry));
    })->name('consumables.entries.destroy');

    Route::patch('/consumables/items/{consumableItem}/stock', function (Request $request, ConsumableItem $consumableItem) use ($requireAdmin) {
        return $requireAdmin($request, fn ($req) => app(ConsumableController::class)->updateStockDirect($req, $consumableItem));
    })->name('consumables.items.stock');
});