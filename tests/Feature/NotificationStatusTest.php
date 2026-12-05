<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');

        Schema::create('notifications', function ($table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_notification_status_includes_whether_each_item_is_unread(): void
    {
        $user = (new User)->forceFill(['id' => 1]);
        $terbaru = now();

        DB::table('notifications')->insert([
            [
                'id' => (string) Str::uuid(),
                'type' => 'status',
                'notifiable_type' => User::class,
                'notifiable_id' => 1,
                'data' => json_encode(['judul' => 'Belum dibaca']),
                'read_at' => null,
                'created_at' => $terbaru,
                'updated_at' => $terbaru,
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'status',
                'notifiable_type' => User::class,
                'notifiable_id' => 1,
                'data' => json_encode(['judul' => 'Sudah dibaca']),
                'read_at' => $terbaru,
                'created_at' => $terbaru->copy()->subMinute(),
                'updated_at' => $terbaru,
            ],
        ]);

        $this->actingAs($user)
            ->withoutMiddleware()
            ->getJson('/notifikasi/status')
            ->assertOk()
            ->assertJsonPath('notifikasi.0.belum_dibaca', true)
            ->assertJsonPath('notifikasi.1.belum_dibaca', false);
    }
}
