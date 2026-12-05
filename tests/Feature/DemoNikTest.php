<?php

namespace Tests\Feature;

use App\Models\DemoNik;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DemoNikTest extends TestCase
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

        Schema::create('demo_niks', function (Blueprint $table) {
            $table->id();
            $table->char('nik', 16)->unique();
            $table->string('nama', 100);
            $table->date('tanggal_lahir')->nullable();
            $table->string('alamat', 255);
            $table->string('kecamatan', 100);
            $table->string('desa_kelurahan', 100);
            $table->timestamps();
        });
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('aksi');
            $table->string('keterangan')->nullable();
            $table->string('ip')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Storage::fake('local');
    }

    public function test_demo_nik_lookup_returns_only_the_matching_demo_identity(): void
    {
        DemoNik::create($this->identitas());

        $this->getJson('/daftar/verifikasi-nik-demo?nik=1234561205903456')
            ->assertOk()
            ->assertExactJson([
                'nama' => 'Contoh Penerima',
                'tanggal_lahir' => '1990-05-12',
                'alamat' => 'Jalan Contoh RT 01/RW 02',
                'kecamatan' => 'Teras',
                'desa_kelurahan' => 'Kopen',
            ]);

        $this->getJson('/daftar/verifikasi-nik-demo?nik=123456789012345')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nik');
    }

    public function test_demo_nik_lookup_rejects_unknown_numbers(): void
    {
        $this->getJson('/daftar/verifikasi-nik-demo?nik=0000999999999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'NIK demo tidak ditemukan.']);
    }

    public function test_only_admins_can_open_demo_nik_management(): void
    {
        $this->get('/admin/nik-demo')->assertRedirect('/masuk');

        $this->actingAs($this->user('donatur'))
            ->withSession($this->sesiAdmin())
            ->get('/admin/nik-demo')
            ->assertForbidden();
    }

    public function test_admin_can_download_template_and_preview_then_import_valid_csv(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());

        $template = $this->get('/admin/nik-demo/template')
            ->assertOk()
            ->assertDownload('template-nik-demo.csv');
        $this->assertStringContainsString(
            'nik;nama;tanggal_lahir;alamat;kecamatan;desa_kelurahan',
            $template->streamedContent()
        );

        $csv = "nik;nama;tanggal_lahir;alamat;kecamatan;desa_kelurahan\n"
            ."1234561205903456;Contoh Penerima;1990-05-12;Jalan Contoh RT 01/RW 02;Teras;Kopen\n";
        $this->post('/admin/nik-demo/pratinjau', [
            'csv' => UploadedFile::fake()->createWithContent('data-demo.csv', $csv),
        ])->assertRedirect('/admin/nik-demo');

        $token = session('nik_demo_import_token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('demo_niks', 0);

        $this->post('/admin/nik-demo/impor', ['token' => $token])
            ->assertRedirect('/admin/nik-demo')
            ->assertSessionHas('status', '1 data NIK demo berhasil diimpor.');
        $identitas = DemoNik::where('nik', '1234561205903456')->firstOrFail();
        $this->assertSame('1990-05-12', $identitas->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('Contoh Penerima', $identitas->nama);
        $this->assertSame('Teras', $identitas->kecamatan);
        $this->assertSame('Kopen', $identitas->desa_kelurahan);
    }

    public function test_admin_can_download_an_excel_template_with_nik_as_text(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());
        $response = $this->get('/admin/nik-demo/template?format=xlsx')
            ->assertOk()
            ->assertDownload('template-nik.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'nik-template-').'.xlsx';
        try {
            file_put_contents($path, $response->streamedContent());
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('nik', $sheet->getCell('A1')->getValue());
            $this->assertSame('tanggal_lahir', $sheet->getCell('C1')->getValue());
            $this->assertSame(
                NumberFormat::FORMAT_TEXT,
                $sheet->getStyle('A:A')->getNumberFormat()->getFormatCode()
            );
            $this->assertSame(
                NumberFormat::FORMAT_TEXT,
                $sheet->getStyle('C:C')->getNumberFormat()->getFormatCode()
            );
        } finally {
            if (isset($spreadsheet)) {
                $spreadsheet->disconnectWorksheets();
            }

            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_admin_can_add_demo_nik_with_matching_date_of_birth(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());

        $this->from('/admin/nik-demo')->post('/admin/nik-demo', [
            'nik' => '1234561205903456',
            'nama' => 'Contoh Penerima',
            'tanggal_lahir' => '1990-05-12',
            'alamat' => 'Jalan Contoh',
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
        ])->assertRedirect('/admin/nik-demo')->assertSessionHasNoErrors();

        $this->assertSame(
            '1990-05-12',
            DemoNik::where('nik', '1234561205903456')->firstOrFail()->tanggal_lahir->format('Y-m-d')
        );
    }

    public function test_admin_can_preview_and_import_an_excel_file(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());

        $this->post('/admin/nik-demo/pratinjau', [
            'csv' => $this->xlsxUpload([
                ['nik', 'nama', 'tanggal_lahir', 'alamat', 'kecamatan', 'desa_kelurahan'],
                ['1234561205903456', 'Contoh Penerima', '1990-05-12', 'Jalan Contoh', 'Teras', 'Kopen'],
            ]),
        ])->assertRedirect('/admin/nik-demo');

        $this->assertSame(1, session('csv_preview_count'));
        $token = session('nik_demo_import_token');
        $this->post('/admin/nik-demo/impor', ['token' => $token])
            ->assertRedirect('/admin/nik-demo')
            ->assertSessionHas('status', '1 data NIK demo berhasil diimpor.');

        $identitas = DemoNik::where('nik', '1234561205903456')->firstOrFail();
        $this->assertSame('1990-05-12', $identitas->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('Contoh Penerima', $identitas->nama);
        $this->assertSame('Teras', $identitas->kecamatan);
        $this->assertSame('Kopen', $identitas->desa_kelurahan);
    }

    public function test_invalid_excel_file_returns_a_validation_error(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());

        $this->from('/admin/nik-demo')->post('/admin/nik-demo/pratinjau', [
            'csv' => UploadedFile::fake()->createWithContent('rusak.xlsx', 'bukan file Excel'),
        ])->assertRedirect('/admin/nik-demo')
            ->assertSessionHasErrors('csv');
    }

    public function test_excel_preview_explains_the_required_nik_format(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());

        $this->from('/admin/nik-demo')->post('/admin/nik-demo/pratinjau', [
            'csv' => $this->xlsxUpload([
                ['nik', 'nama', 'tanggal_lahir', 'alamat', 'kecamatan', 'desa_kelurahan'],
                ['123456120590345', 'Contoh Penerima', '1990-05-12', 'Jalan Contoh', 'Teras', 'Kopen'],
            ]),
        ])->assertRedirect('/admin/nik-demo')
            ->assertSessionHasErrors([
                'csv' => 'Baris 2: NIK harus terdiri dari 16 digit.',
            ]);
    }

    public function test_csv_preview_rejects_invalid_village_and_does_not_import_data(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());
        $csv = "nik,nama,tanggal_lahir,alamat,kecamatan,desa_kelurahan\n"
            ."1234561205903456,Contoh Penerima,1990-05-12,Jalan Contoh,Selo,Kopen\n";

        $this->from('/admin/nik-demo')->post('/admin/nik-demo/pratinjau', [
            'csv' => UploadedFile::fake()->createWithContent('data-demo.csv', $csv),
        ])->assertRedirect('/admin/nik-demo')
            ->assertSessionHasErrors('csv');

        $this->assertDatabaseCount('demo_niks', 0);
    }

    public function test_csv_preview_still_accepts_comma_delimited_files(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());
        $csv = "nik,nama,tanggal_lahir,alamat,kecamatan,desa_kelurahan\n"
            ."1234561205903456,Contoh Penerima,1990-05-12,Jalan Contoh,Teras,Kopen\n";

        $this->post('/admin/nik-demo/pratinjau', [
            'csv' => UploadedFile::fake()->createWithContent('data-demo.csv', $csv),
        ])->assertRedirect('/admin/nik-demo');

        $this->assertNotEmpty(session('nik_demo_import_token'));
        $this->assertSame(1, session('csv_preview_count'));
    }

    public function test_csv_preview_rejects_a_date_that_does_not_match_nik(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->sesiAdmin());
        $csv = "nik,nama,tanggal_lahir,alamat,kecamatan,desa_kelurahan\n"
            ."1234561205903456,Contoh Penerima,1990-05-13,Jalan Contoh,Teras,Kopen\n";

        $this->from('/admin/nik-demo')->post('/admin/nik-demo/pratinjau', [
            'csv' => UploadedFile::fake()->createWithContent('data-demo.csv', $csv),
        ])->assertRedirect('/admin/nik-demo')
            ->assertSessionHasErrors([
                'csv' => 'Baris 2: tanggal_lahir harus sesuai dengan tanggal pada NIK.',
            ]);

        $this->assertDatabaseCount('demo_niks', 0);
    }

    private function identitas(): array
    {
        return [
            'nik' => '1234561205903456',
            'nama' => 'Contoh Penerima',
            'tanggal_lahir' => '1990-05-12',
            'alamat' => 'Jalan Contoh RT 01/RW 02',
            'kecamatan' => 'Teras',
            'desa_kelurahan' => 'Kopen',
        ];
    }

    private function xlsxUpload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows, null, 'A1');
        $sheet->getStyle('A2:A'.count($rows))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'nik-upload-');
        $temporaryPath = $temporaryFile.'.xlsx';
        unlink($temporaryFile);
        try {
            (new Xlsx($spreadsheet))->save($temporaryPath);
            $contents = file_get_contents($temporaryPath);
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        return UploadedFile::fake()->createWithContent('data-nik.xlsx', $contents);
    }

    private function user(string $role): User
    {
        $user = new User;
        $user->forceFill([
            'id' => 1,
            'name' => 'Admin Demo',
            'email' => 'admin@example.test',
            'email_verified_at' => now(),
            'password' => 'hashed-password',
            'password_changed_at' => now(),
            'aktif' => true,
            'pin' => '123456',
            'role' => $role,
            'sesi_versi' => 0,
            'status_penerima' => null,
        ]);

        return $user;
    }

    private function sesiAdmin(): array
    {
        return ['pin_ok' => true, 'sesi_versi' => 0, 'totp_ok' => true];
    }
}
