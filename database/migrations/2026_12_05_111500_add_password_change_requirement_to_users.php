<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'wajib_ganti_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('wajib_ganti_password')->default(false);
            });
        }

        DB::table('users')->whereIn('role', ['admin', 'petugas'])
            ->update(['wajib_ganti_password' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'wajib_ganti_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('wajib_ganti_password');
            });
        }
    }
};
