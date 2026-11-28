<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DrugBatch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expired_date' => 'date',
    ];

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }
}
