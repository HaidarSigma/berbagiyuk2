<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donasis', function (Blueprint $table) {
            $table->timestamp('pernyataan_kepemilikan_at')->nullable();
        });

        Schema::table('pengambilans', function (Blueprint $table) {
            $table->boolean('perlu_pemeriksaan')->default(false);
            $table->text('alasan_pemeriksaan')->nullable();
            $table->timestamp('dilaporkan_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengambilans', function (Blueprint $table) {
            $table->dropColumn(['perlu_pemeriksaan', 'alasan_pemeriksaan', 'dilaporkan_at']);
        });

        Schema::table('donasis', function (Blueprint $table) {
            $table->dropColumn('pernyataan_kepemilikan_at');
        });
    }
};
