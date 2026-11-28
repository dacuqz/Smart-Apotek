<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashFlow extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'flow_date'      => 'date',
            'is_operational' => 'boolean',
        ];
    }
}
