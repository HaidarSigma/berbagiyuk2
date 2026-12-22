<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengambilans', 'rencana_ambil_at')) {
            Schema::table('pengambilans', function (Blueprint $table) {
                $table->timestamp('rencana_ambil_at')->nullable()->after('ditugaskan_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengambilans', 'rencana_ambil_at')) {
            Schema::table('pengambilans', function (Blueprint $table) {
                $table->dropColumn('rencana_ambil_at');
            });
        }
    }
};
