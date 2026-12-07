<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotifikasiSistem extends Model
{
    protected $table = 'notifikasi_sistem';

    protected $fillable = [
        'user_id',
        'judul',
        'ket',
        'level',
        'ikon',
        'url',
        'dibaca_pada',
    ];

    protected $casts = [
        'dibaca_pada' => 'datetime',
    ];
}
