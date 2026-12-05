<?php

namespace App\Http\Controllers;

use App\Models\DemoNik;
use App\Models\LogAktivitas;
use App\Support\TanggalLahirNIK;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReadException;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DemoNikController extends Controller
{
    private const CSV_HEADERS = ['nik', 'nama', 'tanggal_lahir', 'alamat', 'kecamatan', 'desa_kelurahan'];
    private const MAX_CSV_ROWS = 2000;
    private const NIK_REGEX = '/\A[0-9]{16}\z/';

    public function index()
    {
        return view('admin.nik-demo', [
            'daftar' => DemoNik::latest()->paginate(20),
            'jumlahData' => DemoNik::count(),
            'pratinjau' => session('csv_preview'),
            'jumlahPratinjau' => session('csv_preview_count', 0),
            'tokenPratinjau' => session('nik_demo_import_token'),
        ]);
    }

    public function template(Request $request)
    {
        if ($request->query('format') === 'xlsx') {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data NIK');
            $sheet->fromArray([self::CSV_HEADERS], null, 'A1');
            $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $sheet->getStyle('C:C')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $sheet->getStyle('A1:F1')->getFont()->setBold(true);
            $sheet->getColumnDimension('A')->setWidth(22);
            $sheet->getColumnDimension('B')->setWidth(28);
            $sheet->getColumnDimension('C')->setWidth(16);
            $sheet->getColumnDimension('D')->setWidth(40);
            $sheet->getColumnDimension('E')->setWidth(18);
            $sheet->getColumnDimension('F')->setWidth(24);
            $sheet->freezePane('A2');

            return response()->streamDownload(function () use ($spreadsheet) {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, 'template-nik.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        return response()->streamDownload(function () {
            $keluaran = fopen('php://output', 'wb');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, self::CSV_HEADERS, ';', '"', '\\');
            fclose($keluaran);
        }, 'template-nik-demo.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function verifikasi(Request $request)
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'regex:'.self::NIK_REGEX],
        ], [
            'nik.regex' => 'NIK harus terdiri dari 16 digit.',
        ]);

        $identitas = DemoNik::where('nik', $data['nik'])->first();
        if (! $identitas) {
            $request->session()->forget('nik_demo_terverifikasi');
            return response()->json(['message' => 'NIK demo tidak ditemukan.'], 404);
        }

        $request->session()->put('nik_demo_terverifikasi', $data['nik']);

        return response()->json([
            'nama' => $identitas->nama,
            'tanggal_lahir' => $identitas->tanggal_lahir?->format('Y-m-d'),
            'alamat' => $identitas->alamat,
            'kecamatan' => $identitas->kecamatan,
            'desa_kelurahan' => $identitas->desa_kelurahan,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturanData($request), [
            'nik.regex' => 'NIK harus terdiri dari 16 digit.',
        ]);
        $this->pastikanTanggalLahirSesuaiNik($data);
        DemoNik::create($data);
        LogAktivitas::catat('nik_demo_ditambah', 'Satu data NIK demo ditambahkan.');

        return back()->with('status', 'Data NIK demo berhasil ditambahkan.');
    }

    public function update(Request $request, DemoNik $demoNik)
    {
        $data = $request->validate($this->aturanData($request, $demoNik), [
            'nik.regex' => 'NIK harus terdiri dari 16 digit.',
        ]);
        $this->pastikanTanggalLahirSesuaiNik($data);
        $demoNik->update($data);
        LogAktivitas::catat('nik_demo_diubah', 'Satu data NIK demo diperbarui.');

        return back()->with('status', 'Data NIK demo berhasil diperbarui.');
    }

    public function destroy(DemoNik $demoNik)
    {
        $demoNik->delete();
        LogAktivitas::catat('nik_demo_dihapus', 'Satu data NIK demo dihapus.');

        return back()->with('status', 'Data NIK demo berhasil dihapus.');
    }

    public function pratinjau(Request $request)
    {
        $data = $request->validate(['csv' => 'required|file|max:5120']);
        $file = $data['csv'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages(['csv' => 'Unggah file dengan format CSV atau XLSX.']);
        }

        $baris = $this->bacaFile($file->getRealPath(), $extension);
        $this->pastikanNikBaru($baris);
        $this->hapusPratinjauTersimpan();

        $token = (string) Str::uuid();
        $path = $file->storeAs('nik-demo-imports', $token.'.'.$extension, 'local');
        if (! $path) {
            throw new \RuntimeException('File pratinjau tidak berhasil disimpan.');
        }

        session([
            'nik_demo_import_token' => $token,
            'nik_demo_import_extension' => $extension,
            'csv_preview' => array_slice($baris, 0, 20),
            'csv_preview_count' => count($baris),
        ]);

        return redirect('/admin/nik-demo');
    }

    public function impor(Request $request)
    {
        $data = $request->validate(['token' => 'required|uuid']);
        $tokenSesi = session('nik_demo_import_token');
        abort_unless(is_string($tokenSesi) && hash_equals($tokenSesi, $data['token']), 403);

        $extension = session('nik_demo_import_extension', 'csv');
        abort_unless(in_array($extension, ['csv', 'xlsx'], true), 403);
        $path = 'nik-demo-imports/'.$tokenSesi.'.'.$extension;
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $this->hapusPratinjauTersimpan();
            throw ValidationException::withMessages(['csv' => 'File pratinjau sudah kedaluwarsa. Unggah file kembali.']);
        }

        $baris = $this->bacaFile($disk->path($path), $extension);
        $this->pastikanNikBaru($baris);
        $waktu = now();
        $rekaman = array_map(fn ($item) => [
            'nik' => $item['nik'],
            'nama' => $item['nama'],
            'tanggal_lahir' => $item['tanggal_lahir'],
            'alamat' => $item['alamat'],
            'kecamatan' => $item['kecamatan'],
            'desa_kelurahan' => $item['desa_kelurahan'],
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ], $baris);

        DB::transaction(fn () => DemoNik::insert($rekaman));
        $jumlah = count($rekaman);
        $this->hapusPratinjauTersimpan();
        LogAktivitas::catat('nik_demo_diimpor', "{$jumlah} data NIK demo diimpor.");

        return redirect('/admin/nik-demo')->with('status', "{$jumlah} data NIK demo berhasil diimpor.");
    }

    public function batalPratinjau()
    {
        $this->hapusPratinjauTersimpan();

        return redirect('/admin/nik-demo')->with('status', 'Pratinjau impor dibatalkan.');
    }

    private function aturanData(Request $request, ?DemoNik $demoNik = null): array
    {
        $aturanNik = ['required', 'string', 'regex:'.self::NIK_REGEX];
        $unik = Rule::unique('demo_niks', 'nik');
        if ($demoNik) {
            $unik->ignore($demoNik->id);
        }
        $aturanNik[] = $unik;

        return [
            'nik' => $aturanNik,
            'nama' => 'required|string|max:100',
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'alamat' => 'required|string|max:255',
            'kecamatan' => ['required', Rule::in(config('wilayah.kecamatan', []))],
            'desa_kelurahan' => [
                'required',
                Rule::in(config('wilayah.desa_kelurahan.'.$request->input('kecamatan'), [])),
            ],
        ];
    }

    private function pastikanTanggalLahirSesuaiNik(array $data): void
    {
        if (! TanggalLahirNIK::cocokDengan($data['nik'], $data['tanggal_lahir'])) {
            throw ValidationException::withMessages([
                'tanggal_lahir' => 'Tanggal lahir harus sesuai dengan tanggal pada NIK.',
            ]);
        }
    }

    private function bacaCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['csv' => 'File CSV tidak dapat dibaca.']);
        }

        try {
            $headerLine = fgets($handle);
            if ($headerLine === false) {
                throw ValidationException::withMessages(['csv' => 'File CSV kosong.']);
            }
            $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine);
            $delimiter = ',';
            $header = str_getcsv($headerLine, $delimiter, '"', '\\');
            if (array_map(fn ($kolom) => trim((string) $kolom), $header) !== self::CSV_HEADERS) {
                $delimiter = ';';
                $header = str_getcsv($headerLine, $delimiter, '"', '\\');
            }
            $header = array_map(fn ($kolom) => trim((string) $kolom), $header);
            if ($header !== self::CSV_HEADERS) {
                throw ValidationException::withMessages([
                    'csv' => 'Kolom harus berurutan seperti template: '.implode('; ', self::CSV_HEADERS).'.',
                ]);
            }

            $baris = (function () use ($handle, $delimiter) {
                while (($nilai = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                    yield $nilai;
                }
            })();

            return $this->validasiBaris($header, $baris);
        } finally {
            fclose($handle);
        }
    }

    private function bacaXlsx(string $path): array
    {
        $spreadsheet = null;
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setReadFilter(new class(self::MAX_CSV_ROWS + 2, count(self::CSV_HEADERS)) implements IReadFilter
            {
                public function __construct(private int $maxRow, private int $maxColumn) {}

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->maxRow
                        && Coordinate::columnIndexFromString($columnAddress) <= $this->maxColumn;
                }
            });
            $spreadsheet = $reader->load($path);
            $worksheet = $spreadsheet->getActiveSheet();
            if ($worksheet->getHighestDataRow() > self::MAX_CSV_ROWS + 1) {
                throw ValidationException::withMessages([
                    'csv' => 'File maksimal berisi '.self::MAX_CSV_ROWS.' data.',
                ]);
            }
            $rows = $worksheet->toArray(null, false, false, false, 'A1:F'.(self::MAX_CSV_ROWS + 2));
        } catch (SpreadsheetReadException $exception) {
            throw ValidationException::withMessages(['csv' => 'File XLSX tidak dapat dibaca. Pastikan file tidak rusak atau terkunci.']);
        } finally {
            if ($spreadsheet) {
                $spreadsheet->disconnectWorksheets();
            }
        }

        if (! $rows) {
            throw ValidationException::withMessages(['csv' => 'File XLSX kosong.']);
        }

        $header = array_shift($rows);

        return $this->validasiBaris($header, $rows);
    }

    private function bacaFile(string $path, string $extension): array
    {
        return $extension === 'xlsx'
            ? $this->bacaXlsx($path)
            : $this->bacaCsv($path);
    }

    private function validasiBaris(array $header, iterable $rows): array
    {
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($header[0] ?? ''));
        $header = array_map(fn ($kolom) => trim((string) $kolom), $header);
        if ($header !== self::CSV_HEADERS) {
            throw ValidationException::withMessages([
                'csv' => 'Kolom harus berurutan seperti template: '.implode('; ', self::CSV_HEADERS).'.',
            ]);
        }

        $baris = [];
        $kesalahan = [];
        $nomorBaris = 1;
        $nikTerlihat = [];
        foreach ($rows as $nilai) {
            $nomorBaris++;
            while ($nilai && trim((string) end($nilai)) === '') {
                array_pop($nilai);
            }
            if (count(array_filter($nilai, fn ($isi) => trim((string) $isi) !== '')) === 0) {
                continue;
            }
            if (count($nilai) !== count(self::CSV_HEADERS)) {
                $kesalahan[] = "Baris {$nomorBaris}: jumlah kolom harus ".count(self::CSV_HEADERS).'.';

                continue;
            }
            if (count($baris) >= self::MAX_CSV_ROWS) {
                $kesalahan[] = 'File maksimal berisi '.self::MAX_CSV_ROWS.' data.';
                break;
            }

            $data = array_combine(self::CSV_HEADERS, array_map(fn ($isi) => trim((string) $isi), $nilai));
            $validator = Validator::make($data, [
                'nik' => ['required', 'string', 'regex:'.self::NIK_REGEX],
                'nama' => 'required|string|max:100',
                'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'alamat' => 'required|string|max:255',
                'kecamatan' => ['required', Rule::in(config('wilayah.kecamatan', []))],
                'desa_kelurahan' => [
                    'required',
                    Rule::in(config('wilayah.desa_kelurahan.'.$data['kecamatan'], [])),
                ],
            ], [
                'nik.regex' => 'NIK harus terdiri dari 16 digit.',
            ]);

            if ($validator->fails()) {
                $kesalahan[] = "Baris {$nomorBaris}: ".$validator->errors()->first();

                continue;
            }
            if (! TanggalLahirNIK::cocokDengan($data['nik'], $data['tanggal_lahir'])) {
                $kesalahan[] = "Baris {$nomorBaris}: tanggal_lahir harus sesuai dengan tanggal pada NIK.";

                continue;
            }
            if (isset($nikTerlihat[$data['nik']])) {
                $kesalahan[] = "Baris {$nomorBaris}: NIK duplikat dalam file.";

                continue;
            }

            $nikTerlihat[$data['nik']] = true;
            $baris[] = ['baris' => $nomorBaris, ...$validator->validated()];
        }

        if ($kesalahan) {
            throw ValidationException::withMessages(['csv' => array_slice($kesalahan, 0, 20)]);
        }

        if (! $baris) {
            throw ValidationException::withMessages(['csv' => 'File belum berisi data.']);
        }

        return $baris;
    }

    private function pastikanNikBaru(array $baris): void
    {
        $nikYangAda = DemoNik::whereIn('nik', array_column($baris, 'nik'))->pluck('nik')->all();
        if (! $nikYangAda) {
            return;
        }

        $kesalahan = [];
        foreach ($baris as $item) {
            if (in_array($item['nik'], $nikYangAda, true)) {
                $kesalahan[] = "Baris {$item['baris']}: NIK demo sudah terdaftar.";
            }
        }

        throw ValidationException::withMessages(['csv' => array_slice($kesalahan, 0, 20)]);
    }

    private function hapusPratinjauTersimpan(): void
    {
        $token = session('nik_demo_import_token');
        if (is_string($token) && Str::isUuid($token)) {
            Storage::disk('local')->delete([
                'nik-demo-imports/'.$token.'.csv',
                'nik-demo-imports/'.$token.'.xlsx',
            ]);
        }
        session()->forget([
            'nik_demo_import_token',
            'nik_demo_import_extension',
            'csv_preview',
            'csv_preview_count',
        ]);
    }
}
