<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LokasiController extends Controller
{
    public function cari(Request $request)
    {
        $data = $request->validate(['lokasi' => 'required|string|min:2|max:100']);
        $query = trim($data['lokasi']);
        $cacheKey = 'lokasi-boyolali:'.sha1(mb_strtolower($query));

        try {
            $hasil = Cache::remember($cacheKey, now()->addDay(), function () use ($query) {
                $batas = config('wilayah.batas');
                $respons = Http::withHeaders(['User-Agent' => 'BerbagiYuk-TugasKuliah/1.0'])
                    ->timeout(6)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $query.', Boyolali, Jawa Tengah, Indonesia',
                        'format' => 'jsonv2',
                        'countrycodes' => 'id',
                        'limit' => 5,
                        'viewbox' => implode(',', [$batas['lng_min'], $batas['lat_max'], $batas['lng_max'], $batas['lat_min']]),
                        'bounded' => 1,
                    ]);

                if (! $respons->successful()) {
                    return null;
                }

                foreach ($respons->json() as $tempat) {
                    $lat = (float) ($tempat['lat'] ?? 0);
                    $lng = (float) ($tempat['lon'] ?? 0);
                    if ($lat >= $batas['lat_min'] && $lat <= $batas['lat_max']
                        && $lng >= $batas['lng_min'] && $lng <= $batas['lng_max']) {
                        return ['latitude' => $lat, 'longitude' => $lng, 'nama' => $tempat['display_name'] ?? $query];
                    }
                }

                return null;
            });
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Pencarian area gagal. Periksa koneksi, atau tentukan titik langsung di peta.'], 503);
        }

        if (! $hasil) {
            return response()->json(['message' => 'Area tidak ditemukan di wilayah Boyolali. Coba tulis nama desa atau kecamatan.'], 404);
        }

        return response()->json($hasil);
    }
}
