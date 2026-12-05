<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const EMAIL_LAMA = 'admin@berbagiyuk.test';
    private const EMAIL_BARU = '19251167@bsi.ac.id';

    public function up(): void
    {
        $adminLama = DB::table('users')->where('email', self::EMAIL_LAMA)->where('role', 'admin')->first();
        $emailBaruDipakai = DB::table('users')->where('email', self::EMAIL_BARU)->first();

        if ($adminLama && $emailBaruDipakai && (int) $emailBaruDipakai->id !== (int) $adminLama->id) {
            throw new \RuntimeException('Email admin demo sudah dipakai akun lain. Selesaikan konflik email sebelum migrasi.');
        }

        if ($adminLama) {
            DB::table('users')->where('id', $adminLama->id)->update([
                'email' => self::EMAIL_BARU,
                'email_verified_at' => null,
                'sesi_versi' => DB::raw('COALESCE(sesi_versi, 0) + 1'),
            ]);
            if (DB::getSchemaBuilder()->hasTable('reset_kode')) {
                DB::table('reset_kode')->where('email', self::EMAIL_LAMA)->delete();
            }
        }
    }

    public function down(): void
    {
        $adminBaru = DB::table('users')->where('email', self::EMAIL_BARU)->where('role', 'admin')->first();
        $emailLamaDipakai = DB::table('users')->where('email', self::EMAIL_LAMA)->first();

        if ($adminBaru && ! $emailLamaDipakai) {
            DB::table('users')->where('id', $adminBaru->id)->update([
                'email' => self::EMAIL_LAMA,
                'email_verified_at' => null,
                'sesi_versi' => DB::raw('COALESCE(sesi_versi, 0) + 1'),
            ]);
            if (DB::getSchemaBuilder()->hasTable('reset_kode')) {
                DB::table('reset_kode')->where('email', self::EMAIL_BARU)->delete();
            }
        }
    }
};
