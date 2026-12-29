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

        // Jika obat memiliki alokasi stok batch di jalur tersebut, izinkan penjualan di jalur itu
        $batches = $this->relationLoaded('batches') ? $this->batches : $this->batches()->get();
        if ($batches->where('stock_channel', $channel)->sum('stock_qty') > 0) {
            return true;
        }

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

    public function channelTransfers()
    {
        return $this->hasMany(StockChannelTransfer::class)->latest('transferred_at');
    }

    public function getGeneralStockAttribute(): int
    {
        return (int) $this->batches->where('stock_channel', 'general')->sum('stock_qty');
    }

    public function getPrbStockAttribute(): int
    {
        return (int) $this->batches->where('stock_channel', 'prb')->sum('stock_qty');
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->batches->sum('stock_qty');
    }
}
