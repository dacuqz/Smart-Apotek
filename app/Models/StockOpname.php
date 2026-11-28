<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    protected $guarded = [];

    protected $casts = [
        'opname_date' => 'date',
    ];

    public function batch()
    {
        return $this->belongsTo(DrugBatch::class, 'drug_batch_id');
    }
}
