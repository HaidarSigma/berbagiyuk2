<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('permintaans', 'catatan_pengantaran')) {
            Schema::table('permintaans', fn (Blueprint $table) => $table->string('catatan_pengantaran', 300)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('permintaans', 'catatan_pengantaran')) {
            Schema::table('permintaans', fn (Blueprint $table) => $table->dropColumn('catatan_pengantaran'));
        }
    }
};
