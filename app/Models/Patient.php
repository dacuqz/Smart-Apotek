<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $guarded = [];

    public const TYPES = [
        'Pasien Umum',
        'Pasien PRB',
        'Pasien Klinik',
    ];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
