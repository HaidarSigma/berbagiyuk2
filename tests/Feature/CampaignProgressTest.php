<?php

namespace Tests\Feature;

use App\Http\Controllers\KebutuhanController;
use App\Models\Barang;
use App\Models\KebutuhanMendesak;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CampaignProgressTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('kebutuhan_mendesaks', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('keterangan')->nullable();
            $table->string('lokasi')->nullable();
            $table->string('foto')->nullable();
            $table->string('status')->default('mendukung');
            $table->timestamps();
        });

        Schema::create('kebutuhan_mendesak_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kebutuhan_mendesak_id');
            $table->string('nama');
            $table->decimal('jumlah_target', 10, 2);
            $table->string('satuan');
            $table->timestamps();
        });

        Schema::create('barangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kebutuhan_mendesak_item_id')->nullable();
            $table->string('token')->nullable();
            $table->decimal('jumlah', 10, 2);
            $table->string('verifikasi');
            $table->string('status');
            $table->timestamps();
        });
    }

    public function test_campaign_is_completed_only_after_all_approved_item_targets_are_met_and_reopens_if_withdrawn(): void
    {
        $campaign = KebutuhanMendesak::create([
            'judul' => 'Bantuan banjir',
            'lokasi' => 'Boyolali',
            'status' => 'mendukung',
        ]);
        $beras = $campaign->items()->create(['nama' => 'Beras', 'jumlah_target' => 10, 'satuan' => 'kg']);
        $selimut = $campaign->items()->create(['nama' => 'Selimut', 'jumlah_target' => 2, 'satuan' => 'buah']);

        $beras->barangs()->create(['jumlah' => 8, 'verifikasi' => 'disetujui', 'status' => 'menunggu_ambil']);
        $beras->barangs()->create(['jumlah' => 10, 'verifikasi' => 'menunggu', 'status' => 'menunggu_ambil']);
        $selimutTerkumpul = $selimut->barangs()->create([
            'jumlah' => 2,
            'verifikasi' => 'disetujui',
            'status' => 'menunggu_ambil',
        ]);

        $this->assertSame(8.0, $beras->jumlahTerkumpul());
        $this->assertSame(18.0, $beras->jumlahMasuk());
        $campaign->load('items.barangMasuk');
        $progress = view('partials.kebutuhan-progres', ['k' => $campaign])->render();
        $this->assertStringContainsString('8 / 10 kg', $progress);
        $this->assertStringContainsString('aria-valuenow="80"', $progress);
        $this->assertStringContainsString('10 kg menunggu verifikasi (belum dihitung).', $progress);

        $campaign->perbaruiStatusProgres();
        $this->assertSame('mendukung', $campaign->fresh()->status);

        $berasTerkumpul = $beras->barangs()->create([
            'jumlah' => 2,
            'verifikasi' => 'disetujui',
            'status' => 'menunggu_ambil',
        ]);
        $campaign->perbaruiStatusProgres();
        $this->assertSame('selesai', $campaign->fresh()->status);

        $berasTerkumpul->update(['status' => 'ditarik']);
        $campaign->perbaruiStatusProgres();
        $this->assertSame('mendukung', $campaign->fresh()->status);

        $selimutTerkumpul->update(['status' => 'ditarik']);
        $campaign->perbaruiStatusProgres();
        $this->assertSame('mendukung', $campaign->fresh()->status);
    }

    public function test_public_needs_page_hides_campaigns_without_admin_entered_items(): void
    {
        KebutuhanMendesak::create([
            'judul' => 'Belum ada barang',
            'lokasi' => 'Boyolali',
            'status' => 'mendukung',
        ]);
        KebutuhanMendesak::create([
            'judul' => 'Selesai tanpa barang',
            'lokasi' => 'Boyolali',
            'status' => 'selesai',
        ]);
        $aktif = KebutuhanMendesak::create([
            'judul' => 'Butuh selimut',
            'lokasi' => 'Boyolali',
            'status' => 'mendukung',
        ]);
        $aktif->items()->create(['nama' => 'Selimut', 'jumlah_target' => 10, 'satuan' => 'buah']);

        $data = app(KebutuhanController::class)->index()->getData();

        $this->assertSame([$aktif->id], $data['terbuka']->pluck('id')->all());
        $this->assertCount(0, $data['selesai']);
    }
}
