<?php

namespace App\Http\Controllers;

use App\Models\KebutuhanMendesak;

class KebutuhanController extends Controller
{
    public function index()
    {
        return view('kebutuhan', [
            'terbuka' => KebutuhanMendesak::with('items.barangMasuk')
                ->where('status', 'mendukung')
                ->whereHas('items')
                ->latest()
                ->get(),
            'selesai' => KebutuhanMendesak::with('items.barangMasuk')
                ->where('status', 'selesai')
                ->whereHas('items')
                ->latest()
                ->take(12)
                ->get(),
        ]);
    }
}