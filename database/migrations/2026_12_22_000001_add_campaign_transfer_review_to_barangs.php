<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (! Schema::hasColumn('barangs', 'kebutuhan_mendesak_tujuan_id')) {
                $table->foreignId('kebutuhan_mendesak_tujuan_id')->nullable()->after('kebutuhan_mendesak_item_id')->constrained('kebutuhan_mendesak_items')->nullOnDelete();
            }
            if (! Schema::hasColumn('barangs', 'kebutuhan_mendesak_status')) {
                $table->string('kebutuhan_mendesak_status', 40)->nullable()->after('kebutuhan_mendesak_tujuan_id');
            }
            if (! Schema::hasColumn('barangs', 'kebutuhan_mendesak_diajukan_oleh')) {
                $table->string('kebutuhan_mendesak_diajukan_oleh', 20)->nullable()->after('kebutuhan_mendesak_status');
            }
            if (! Schema::hasColumn('barangs', 'kebutuhan_mendesak_catatan')) {
                $table->text('kebutuhan_mendesak_catatan')->nullable()->after('kebutuhan_mendesak_diajukan_oleh');
            }
            if (! Schema::hasColumn('barangs', 'kebutuhan_mendesak_dikonfirmasi_at')) {
                $table->timestamp('kebutuhan_mendesak_dikonfirmasi_at')->nullable()->after('kebutuhan_mendesak_catatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            foreach (['kebutuhan_mendesak_tujuan_id', 'kebutuhan_mendesak_status', 'kebutuhan_mendesak_diajukan_oleh', 'kebutuhan_mendesak_catatan', 'kebutuhan_mendesak_dikonfirmasi_at'] as $column) {
                if (Schema::hasColumn('barangs', $column)) {
                    if ($column === 'kebutuhan_mendesak_tujuan_id') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });
    }
};
