<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('purpose')->nullable()->after('actor_name');$table->string('condition_status')->nullable()->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {$table->dropColumn(['purpose', 'condition_status']);
        });
    }
};