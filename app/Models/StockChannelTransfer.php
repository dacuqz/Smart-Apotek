<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockChannelTransfer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expired_date'   => 'date',
        'transferred_at' => 'datetime',
    ];

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sourceBatch()
    {
        return $this->belongsTo(DrugBatch::class, 'source_batch_id');
    }

    public function targetBatch()
    {
        return $this->belongsTo(DrugBatch::class, 'target_batch_id');
    }
}
