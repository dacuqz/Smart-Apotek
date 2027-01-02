<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DosageForm;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\DrugCategory;
use App\Models\DrugClass;
use App\Models\DrugMaker;
use App\Models\DrugPriceHistory;
use App\Models\DrugPriceTier;
use App\Models\DrugUnit;
use App\Models\StockChannelTransfer;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiDrugController extends Controller
{
    public function meta()
    {
        return response()->json([
            'success'      => true,
            'categories'   => DrugCategory::orderBy('name')->pluck('name')->values(),
            'units'        => DrugUnit::orderBy('name')->pluck('name')->values(),
            'makers'       => DrugMaker::orderBy('name')->pluck('name')->values(),
            'dosage_forms' => DosageForm::orderBy('name')->pluck('name')->values(),
            'drug_classes' => DrugClass::orderBy('name')->pluck('name')->values(),
            'suppliers'    => Supplier::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function index(Request $request)
    {
        $search = trim((string)$request->query('search', ''));
        $channel =$request->query('channel', '');
        $category =$request->query('category', '');
        $supplierId =$request->query('supplier_id', '');

        $drugs = Drug::with([
            'supplier',
            'priceTiers',
            'batches' => fn($q) =>$q->orderBy('expired_date', 'asc'),
        ])
            ->when($channel !== '', fn($q) => $q->where('stock_channel',$channel))
            ->when($category !== '', fn($q) => $q->where('category',$category))
            ->when($supplierId !== '', function ($q) use ($supplierId) {
                if ($supplierId === 'none') {$q->whereNull('supplier_id');
                } else {
                    $q->where('supplier_id',$supplierId);
                }
            })
            ->when($search !== '', function ($q) use ($search) {$q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "\%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('maker', 'like', "%{$search}%")
                        ->orWhere('dosage_form', 'like', "%{$search}%")
                        ->orWhere('drug_class', 'like', "%{$search}%");
                });
            })
            ->orderBy('name', 'asc');

        $perPage = (int) $request->query('per_page', 0);
        if ($perPage > 0) {
            $perPage = max(10, min($perPage, 200));
            $paginator = $drugs->paginate($perPage);
            $items = collect($paginator->items())->map(fn($d) => $this->formatDrug($d))->values();

            return response()->json([
                'success' => true,
                'summary' => [
                    'total_all'     => Drug::count(),
                    'total_general' => Drug::where('stock_channel', 'general')->count(),
                    'total_prb'     => Drug::where('stock_channel', 'prb')->count(),
                    'shown'         => $paginator->total(),
                ],
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page'    => $paginator->lastPage(),
                    'per_page'     => $paginator->perPage(),
                    'total'        => $paginator->total(),
                    'has_more'     => $paginator->hasMorePages(),
                ],
                'data' => $items,
            ]);
        }

        $drugs = $drugs->get()
            ->map(fn($d) => $this->formatDrug($d))
            ->values();

        return response()->json([
            'success' => true,
            'summary' => [
                'total_all'     => Drug::count(),
                'total_general' => Drug::where('stock_channel', 'general')->count(),
                'total_prb'     => Drug::where('stock_channel', 'prb')->count(),
                'shown'         => $drugs->count(),
            ],
            'data'    => $drugs,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category'         => 'required|string|max:80',
            'stock_channel'    => 'required|in:general,prb',
            'barcode'          => 'nullable|string|max:100|unique:drugs,barcode',
            'name'             => 'required|string|max:255',
            'maker'            => 'nullable|string|max:120',
            'dosage_form'      => 'nullable|string|max:100',
            'drug_class'       => 'nullable|string|max:100',
            'unit'             => 'required|string|max:50',
            'min_buffer_stock' => 'nullable|integer|min:0',
            'buy_price'        => 'nullable|numeric|min:0',
            'sell_price'       => 'required|numeric|min:0',
            'supplier_id'      => 'nullable|exists:suppliers,id',
        ]);

        $cat = trim($validated['category']);
        $unit = trim($validated['unit']);
        $maker = trim((string) ($validated['maker'] ?? ''));
        $dosageForm = trim((string) ($validated['dosage_form'] ?? ''));
        $drugClass = trim((string) ($validated['drug_class'] ?? ''));
        DB::table('drug_categories')->insertOrIgnore(['name' => $cat, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('drug_units')->insertOrIgnore(['name' => $unit, 'created_at' => now(), 'updated_at' => now()]);
        if ($maker !== '') DB::table('drug_makers')->insertOrIgnore(['name' => $maker, 'created_at' => now(), 'updated_at' => now()]);
        if ($dosageForm !== '') DB::table('dosage_forms')->insertOrIgnore(['name' => $dosageForm, 'created_at' => now(), 'updated_at' => now()]);
        if ($drugClass !== '') DB::table('drug_classes')->insertOrIgnore(['name' => $drugClass, 'created_at' => now(), 'updated_at' => now()]);

        $prefix = $validated['stock_channel'] === 'prb' ? 'PRB-' : 'OBT-';
        $drug = Drug::create([
            'category'         => $cat,
            'stock_channel'    => $validated['stock_channel'],
            'barcode'          => !empty($validated['barcode']) ? trim($validated['barcode']) : $prefix . strtoupper(Str::random(6)),
            'name'             => trim($validated['name']),
            'maker'            => $maker !== '' ? $maker : null,
            'dosage_form'      => $dosageForm !== '' ? $dosageForm : null,
            'drug_class'       => $drugClass !== '' ? $drugClass : null,
            'unit'             => $unit,
            'min_buffer_stock' => (int) ($validated['min_buffer_stock'] ?? 10),
            'buy_price'        => (float) ($validated['buy_price'] ?? 0),
            'sell_price'       => (float) $validated['sell_price'],
            'supplier_id'      => $validated['supplier_id'] ?? null,
        ]);

        DrugPriceHistory::create([
            'drug_id'        => $drug->id,
            'user_id'        => $request->user()?->id,
            'old_buy_price'  => 0,
            'new_buy_price'  => $drug->buy_price,
            'old_sell_price' => 0,
            'new_sell_price' => $drug->sell_price,
            'reason'         => 'Input awal (Android)',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Obat {$drug->name} berhasil ditambahkan.",
            'drug'    => $this->formatDrug($drug->load(['supplier', 'priceTiers', 'batches'])),
        ]);
    }

    public function update(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'category'      => 'required|string|max:80',
            'unit'          => 'required|string|max:50',
            'maker'         => 'nullable|string|max:120',
            'dosage_form'   => 'nullable|string|max:100',
            'drug_class'    => 'nullable|string|max:100',
            'stock_channel' => 'nullable|in:general,prb',
            'buy_price'     => 'nullable|numeric|min:0',
            'sell_price'    => 'required|numeric|min:0',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'price_reason'  => 'nullable|string|max:255',
        ]);

        $oldSell = (float) $drug->sell_price;
        $oldBuy = (float) $drug->buy_price;
        $newSell = (float) $validated['sell_price'];
        $newBuy = isset($validated['buy_price']) ? (float) $validated['buy_price'] : $oldBuy;
        $maker = trim((string) ($validated['maker'] ?? ''));
        $dosageForm = trim((string) ($validated['dosage_form'] ?? ''));
        $drugClass = trim((string) ($validated['drug_class'] ?? ''));

        $drug->update([
            'name'          => trim($validated['name']),
            'category'      => trim($validated['category']),
            'unit'          => trim($validated['unit']),
            'maker'         => $maker !== '' ? $maker : null,
            'dosage_form'   => $dosageForm !== '' ? $dosageForm : null,
            'drug_class'    => $drugClass !== '' ? $drugClass : null,
            'stock_channel' => $validated['stock_channel'] ?? $drug->stock_channel,
            'buy_price'     => $newBuy,
            'sell_price'    => $newSell,
            'supplier_id'   => $validated['supplier_id'] ?? null,
        ]);

        if ($oldSell !=$newSell || $oldBuy !=$newBuy) {
            DrugPriceHistory::create([
                'drug_id'        => $drug->id,
                'user_id'        => $request->user()?->id,
                'old_buy_price'  => $oldBuy,
                'new_buy_price'  => $newBuy,
                'old_sell_price' => $oldSell,
                'new_sell_price' => $newSell,
                'reason'         => $validated['price_reason'] ?: 'Penyesuaian harga (Android)',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Data {$drug->name} berhasil diperbarui.",
            'drug'    => $this->formatDrug($drug->load(['supplier', 'priceTiers', 'batches'])),
        ]);
    }

    public function storeBatch(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'stock_channel' => 'nullable|in:general,prb',
            'batch_number'  => 'required|string|max:100',
            'expired_date'  => 'required|date',
            'stock_qty'     => 'required|integer|min:1',
            'buy_price'     => 'required|numeric|min:0',
        ]);

        DrugBatch::create([
            'drug_id'       => $drug->id,
            'stock_channel' => $validated['stock_channel'] ?? ($drug->stock_channel === 'prb' ? 'prb' : 'general'),
            'batch_number'  => trim($validated['batch_number']),
            'expired_date'  => $validated['expired_date'],
            'stock_qty'     => (int) $validated['stock_qty'],
            'buy_price'     => (float) $validated['buy_price'],
        ]);

        $drug->update(['buy_price' => (float) $validated['buy_price']]);

        return response()->json([
            'success' => true,
            'message' => "Batch baru untuk {$drug->name} berhasil ditambahkan.",
        ]);
    }

    public function transferChannel(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'source_batch_id' => 'required|integer',
            'qty'             => 'required|integer|min:1',
            'reason'          => 'nullable|string|max:255',
        ]);

        $qty = (int) $validated['qty'];
        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Transfer antar jalur (Android)';

        try {
            $msg = DB::transaction(function () use ($request, $drug, $validated, $qty, $reason) {
                $source = DrugBatch::where('id', $validated['source_batch_id'])
                    ->where('drug_id', $drug->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($source->stock_qty < $qty) {
                    throw new \RuntimeException("Stok batch {$source->batch_number} tidak cukup (tersedia {$source->stock_qty}).");
                }

                $fromCh = $source->stock_channel === 'prb' ? 'prb' : 'general';
                $toCh = $fromCh === 'prb' ? 'general' : 'prb';

                $source->decrement('stock_qty', $qty);

                $target = DrugBatch::where('drug_id', $drug->id)
                    ->where('stock_channel', $toCh)
                    ->where('batch_number', $source->batch_number)
                    ->whereDate('expired_date', $source->expired_date)
                    ->lockForUpdate()
                    ->first();

                if ($target) {
                    $target->increment('stock_qty', $qty);
                } else {
                    $target = DrugBatch::create([
                        'drug_id'       => $drug->id,
                        'stock_channel' => $toCh,
                        'batch_number'  => $source->batch_number,
                        'expired_date'  => $source->expired_date,
                        'buy_price'     => $source->buy_price,
                        'stock_qty'     => $qty,
                    ]);
                }

                StockChannelTransfer::create([
                    'drug_id'         => $drug->id,
                    'source_batch_id' => $source->id,
                    'target_batch_id' => $target->id,
                    'batch_number'    => $source->batch_number,
                    'expired_date'    => $source->expired_date,
                    'from_channel'    => $fromCh,
                    'to_channel'      => $toCh,
                    'qty'             => $qty,
                    'reason'          => $reason,
                    'user_id'         => $request->user()?->id,
                    'transferred_at'  => now(),
                ]);

                $fromLbl = $fromCh === 'prb' ? 'PRB' : 'Umum';
                $toLbl = $toCh === 'prb' ? 'PRB' : 'Umum';
                return "Transfer {$qty} {$drug->unit} dari {$fromLbl} ke {$toLbl} berhasil.";
            });

            return response()->json(['success' => true, 'message' => $msg]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroy(Drug $drug)
    {
        $drugName = $drug->name;
        try {
            DB::transaction(function () use ($drug) {
                if (DB::table('sale_items')->where('drug_id', $drug->id)->exists()) {
                    throw new \RuntimeException("Obat \"{$drug->name}\" sudah memiliki riwayat penjualan sehingga tidak dapat dihapus.");
                }
                if (DB::table('purchase_order_items')->where('drug_id', $drug->id)->exists()) {
                    throw new \RuntimeException("Obat \"{$drug->name}\" masih tercatat pada dokumen PO / Faktur.");
                }
                DB::table('stock_channel_transfers')->where('drug_id', $drug->id)->delete();
                DB::table('stock_opnames')->where('drug_id', $drug->id)->delete();
                $drug->priceTiers()->delete();
                $drug->priceHistories()->delete();
                $drug->batches()->delete();
                $drug->delete();
            });

            return response()->json(['success' => true, 'message' => "Obat \"{$drugName}\" berhasil dihapus."]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeTier(Request $request, Drug$drug)
    {
        $validated =$request->validate([
            'label'   => 'required|string|max:60',
            'min_qty' => 'required|integer|min:2',
            'price'   => 'required|numeric|min:0',
        ]);

        DrugPriceTier::updateOrCreate(
            ['drug_id' => $drug->id, 'min_qty' => (int)$validated['min_qty']],
            ['label' => trim($validated['label']), 'price' => (float)$validated['price']]
        );

        return response()->json([
            'success' => true,
            'message' => "Tingkat harga {$validated['label']} tersimpan.",
        ]);
    }

    public function destroyTier(DrugPriceTier $drugPriceTier)
    {
        $drugPriceTier->delete();
        return response()->json(['success' => true, 'message' => 'Tingkat harga dihapus.']);
    }

    private function formatDrug(Drug $d): array
    {
        return [
            'id'               => $d->id,
            'barcode'          => $d->barcode,
            'name'             => $d->name,
            'maker'            => $d->maker ?: '',
            'dosage_form'      => $d->dosage_form ?: '',
            'drug_class'       => $d->drug_class ?: '',
            'category'         => $d->category ?: '-',
            'unit'             => $d->unit,
            'stock_channel'    => $d->stock_channel,
            'buy_price'        => (float) ($d->buy_price ?? 0),
            'sell_price'       => (float) $d->sell_price,
            'min_buffer_stock' => (int) $d->min_buffer_stock,
            'supplier_id'      => $d->supplier_id,
            'supplier_name'    => $d->supplier->name ?? '',
            'total_stock'      => (int) $d->batches->sum('stock_qty'),
            'general_stock'    => (int) $d->batches->where('stock_channel', 'general')->sum('stock_qty'),
            'prb_stock'        => (int) $d->batches->where('stock_channel', 'prb')->sum('stock_qty'),
            'price_tiers'      => $d->priceTiers->map(fn($t) => [
                'id'      => $t->id,
                'label'   => $t->label,
                'min_qty' => (int) $t->min_qty,
                'price'   => (float) $t->price,
            ])->values()->all(),
            'batches' => $d->batches->map(fn($b) => [
                'id'            => $b->id,
                'stock_channel' => $b->stock_channel ?: 'general',
                'batch_number'  => $b->batch_number,
                'expired_date' => $b->expired_date ? $b->expired_date->format('d/m/Y') : '-',
                'stock_qty'    => (int) $b->stock_qty,
                'buy_price'    => (float) $b->buy_price,
            ])->values()->all(),
        ];
    }
}
