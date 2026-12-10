<?php
// create_consumable_entries_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('consumable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumable_item_id')->constrained('consumable_items')->cascadeOnDelete();
            $table->enum('mode', ['pembelian', 'penyesuaian_tambah', 'penyesuaian_kurang'])->default('pembelian');
            $table->date('entry_date'); // Tanggal beli / catat
            $table->integer('quantity'); // Jumlah beli / perubahan
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumable_entries');
    }
};