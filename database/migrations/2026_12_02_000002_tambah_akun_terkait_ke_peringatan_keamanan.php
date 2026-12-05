<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peringatan_keamanan', function (Blueprint $table) {
            $table->json('akun_terkait')->nullable()->after('jumlah');
        });

        if (! Schema::hasTable('log_aktivitas') || ! Schema::hasTable('users')) {
            return;
        }

        $kolomIp = collect(['ip', 'ip_address', 'alamat_ip'])
            ->first(fn ($kolom) => Schema::hasColumn('log_aktivitas', $kolom));

        foreach (DB::table('peringatan_keamanan')->whereIn('jenis', ['lonjakan_gagal', 'banyak_terkunci', 'satu_ip'])->get() as $peringatan) {
            $logs = DB::table('log_aktivitas')
                ->where('created_at', '>=', Carbon::parse($peringatan->created_at)->subMinutes($peringatan->jenis === 'banyak_terkunci' ? 60 : 10))
                ->where('created_at', '<=', $peringatan->created_at);

            if ($peringatan->jenis === 'banyak_terkunci') {
                $logs->where('aksi', 'pin_terkunci');
            } else {
                $logs->where(function ($query) {
                    $query->where('aksi', 'like', '%gagal%')
                        ->orWhere('aksi', 'like', '%salah%')
                        ->orWhere('aksi', 'like', '%terkunci%');
                });
            }

            if ($peringatan->jenis === 'satu_ip') {
                if (! $kolomIp || ! preg_match('/\(([^)]+)\)/', $peringatan->pesan, $cocok)) {
                    continue;
                }

                $logs->where($kolomIp, $cocok[1]);
            }

            $userIds = [];
            $emails = [];
            foreach ($logs->get(['user_id', 'keterangan']) as $log) {
                if ($log->user_id) {
                    $userIds[] = (int) $log->user_id;
                }

                if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', (string) $log->keterangan, $matches)) {
                    $emails = array_merge($emails, array_map(fn ($email) => mb_strtolower($email), $matches[0]));
                }
            }

            $userIds = array_values(array_unique($userIds));
            $emails = array_values(array_unique($emails));
            if (! $userIds && ! $emails) {
                continue;
            }

            $users = DB::table('users')->where(function ($query) use ($userIds, $emails) {
                if ($userIds) {
                    $query->whereIn('id', $userIds);
                }

                if ($emails) {
                    $placeholders = implode(', ', array_fill(0, count($emails), '?'));
                    $condition = "LOWER(email) IN ({$placeholders})";

                    if ($userIds) {
                        $query->orWhereRaw($condition, $emails);
                    } else {
                        $query->whereRaw($condition, $emails);
                    }
                }
            })->orderBy('name')->orderBy('email')->get(['name', 'email']);

            if ($users->isNotEmpty()) {
                $accounts = $users->map(fn ($user) => ['name' => $user->name, 'email' => $user->email])->all();
                DB::table('peringatan_keamanan')
                    ->where('id', $peringatan->id)
                    ->update(['akun_terkait' => json_encode($accounts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('peringatan_keamanan', function (Blueprint $table) {
            $table->dropColumn('akun_terkait');
        });
    }
};
