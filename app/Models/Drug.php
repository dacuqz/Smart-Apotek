<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    protected $guarded = [];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function batches()
    {
        return $this->hasMany(DrugBatch::class);
    }

    public function priceHistories()
    {
        return $this->hasMany(DrugPriceHistory::class)->latest();
    }

    public function priceTiers()
    {
        return $this->hasMany(DrugPriceTier::class)->orderBy('min_qty', 'asc');
    }

    public function resolveSellPrice(int $qty): float
    {
        $tiers =$this->relationLoaded('priceTiers')
            ? $this->priceTiers
            : $this->priceTiers()->get();

        $matched =$tiers
            ->where('min_qty', '<=', $qty)
            ->sortByDesc('min_qty')
            ->first();

        return $matched ? (float) $matched->price : (float)$this->sell_price;
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->batches->sum('stock_qty');
    }
}
