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

    public function canBeSoldToChannel(string $channel): bool
    {
        if ($this->stock_channel === $channel) {
            return true;
        }

        // Obat stok Umum boleh dijual ke pasien PRB jika Harga PRB sudah diisi
        if ($channel === 'prb' && $this->stock_channel === 'general') {
            return $this->prb_sell_price !== null && (float) $this->prb_sell_price > 0;
        }

        return false;
    }

    public function resolveSellPrice(int $qty, string $channel = 'general'): float
    {
        if ($channel === 'prb' && $this->prb_sell_price !== null && (float) $this->prb_sell_price > 0) {
            return (float) $this->prb_sell_price;
        }

        $tiers = $this->relationLoaded('priceTiers')
            ? $this->priceTiers
            : $this->priceTiers()->get();

        $matched = $tiers
            ->where('min_qty', '<=', $qty)
            ->sortByDesc('min_qty')
            ->first();

        return $matched ? (float) $matched->price : (float) $this->sell_price;
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->batches->sum('stock_qty');
    }
}
