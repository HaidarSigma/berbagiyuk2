<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kebutuhan_mendesak_items')) {
            Schema::create('kebutuhan_mendesak_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kebutuhan_mendesak_id')->constrained('kebutuhan_mendesaks')->cascadeOnDelete();
                $table->string('nama', 150);
                $table->decimal('jumlah_target', 10, 2);
                $table->string('satuan', 30);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('barangs', 'kebutuhan_mendesak_item_id')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->foreignId('kebutuhan_mendesak_item_id')
                    ->nullable()
                    ->constrained('kebutuhan_mendesak_items')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('barangs', 'kebutuhan_mendesak_item_id')) {
            Schema::table('barangs', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kebutuhan_mendesak_item_id');
            });
        }

        Schema::dropIfExists('kebutuhan_mendesak_items');
    }
};
