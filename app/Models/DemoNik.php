<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoNik extends Model
{
    protected $table = 'demo_niks';

    protected $fillable = [
        'nik',
        'nama',
        'tanggal_lahir',
        'alamat',
        'kecamatan',
        'desa_kelurahan',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];
}
