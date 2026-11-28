<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugPriceHistory extends Model
{
    protected $guarded = [];

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
