<?php
// create_consumable_items_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('consumable_items', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Contoh: Baju PDU
            $table->string('unit')->default('pcs');
            $table->integer('current_stock')->default(0); // Bisa bertambah/berkurang manual oleh user
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumable_items');
    }
};