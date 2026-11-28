<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\StockOpname;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiStockOpnameController extends Controller
{
    public function index()
    {
        $opnames = StockOpname::with('batch.drug')
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn($op) => [
                'id'             => $op->id,
                'date'           => Carbon::parse($op->opname_date)->format('d/m/Y'),
                'drug_name'      => $op->batch->drug->name ?? '-',
                'unit'           => $op->batch->drug->unit ?? '',
                'batch_number'   => $op->batch->batch_number ?? '-',
                'system_qty'     => (int) $op->system_qty,
                'actual_qty'     => (int) $op->actual_qty,
                'difference_qty' => (int) $op->difference_qty,
                'notes'          => $op->notes ?? '-',
            ]);

        return response()->json([
            'success' => true,
            'data'    => $opnames,
        ]);
    }

    public function lookup(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Kode barcode atau nama obat kosong.']);
        }

        $exact = Drug::with(['batches' => fn($q) => $q->orderBy('expired_date', 'asc')])
            ->where('barcode', $code)
            ->first();

        if ($exact) {
            return response()->json([
                'found'   => true,
                'exact'   => true,
                'drug'    => $this->formatDrug($exact),
                'matches' => [],
            ]);
        }

        $matches = Drug::with(['batches' => fn($q) => $q->orderBy('expired_date', 'asc')])
            ->where(function ($q) use ($code) {
                $q->where('barcode', 'like', "%{$code}%")
                  ->orWhere('name', 'like', "%{$code}%");
            })
            ->orderBy('name', 'asc')
            ->limit(15)
            ->get();

        if ($matches->isEmpty()) {
            return response()->json([
                'found'   => false,
                'message' => "Obat \"{$code}\" tidak ditemukan di Master Obat.",
            ]);
        }

        if ($matches->count() === 1) {
            return response()->json([
                'found'   => true,
                'exact'   => true,
                'drug'    => $this->formatDrug($matches->first()),
                'matches' => [],
            ]);
        }

        return response()->json([
            'found'   => true,
            'exact'   => false,
            'drug'    => null,
            'matches' => $matches->map(fn($d) => $this->formatDrug($d))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'drug_batch_id' => 'nullable|exists:drug_batches,id',
            'drug_id'       => 'nullable|exists:drugs,id',
            'opname_date'   => 'required|date',
            'actual_qty'    => 'required|integer|min:0',
            'mode'          => 'required|in:match,adjust',
            'notes'         => 'nullable|string|max:500',
        ]);

        if (empty($validated['drug_batch_id']) && empty($validated['drug_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih atau scan obat terlebih dahulu.',
            ], 422);
        }

        $record = DB::transaction(function () use ($validated) {
            if (!empty($validated['drug_batch_id'])) {
                $batch = DrugBatch::with('drug')->lockForUpdate()->findOrFail($validated['drug_batch_id']);
            } else {
                $drug = Drug::findOrFail($validated['drug_id']);
                $batch = DrugBatch::create([
                    'drug_id'      => $drug->id,
                    'batch_number' => 'OPN-' . now()->format('Ymd'),
                    'expired_date' => now()->addYears(2)->toDateString(),
                    'stock_qty'    => 0,
                    'buy_price'    => (float) ($drug->buy_price ?? 0),
                ]);
                $batch->load('drug');
            }

            $systemQty = (int) $batch->stock_qty;
            $isMatch = $validated['mode'] === 'match';
            $actualQty = $isMatch ? $systemQty : (int) $validated['actual_qty'];
            $diff = $actualQty - $systemQty;

            $notes = trim((string) ($validated['notes'] ?? ''));
            if ($notes === '' && $isMatch) {
                $notes = 'Cocok dengan stok real (Android Scan)';
            }

            $opname = StockOpname::create([
                'drug_batch_id'  => $batch->id,
                'opname_date'    => $validated['opname_date'],
                'system_qty'     => $systemQty,
                'actual_qty'     => $actualQty,
                'difference_qty' => $diff,
                'notes'          => $notes !== '' ? $notes : null,
            ]);

            if (!$isMatch) {
                $batch->update(['stock_qty' => $actualQty]);
            }

            return $opname->load('batch.drug');
        });

        $msg = $validated['mode'] === 'match'
            ? "Stok {$record->batch->drug->name} cocok ({$record->actual_qty} {$record->batch->drug->unit})."
            : "Stok {$record->batch->drug->name} disesuaikan ({$record->system_qty} -> {$record->actual_qty}).";

        return response()->json([
            'success' => true,
            'message' => $msg,
            'opname'  => [
                'id'             => $record->id,
                'date'           => Carbon::parse($record->opname_date)->format('d/m/Y'),
                'drug_name'      => $record->batch->drug->name ?? '-',
                'unit'           => $record->batch->drug->unit ?? '',
                'batch_number'   => $record->batch->batch_number ?? '-',
                'system_qty'     => (int) $record->system_qty,
                'actual_qty'     => (int) $record->actual_qty,
                'difference_qty' => (int) $record->difference_qty,
                'notes'          => $record->notes ?? '-',
            ],
        ]);
    }

    private function formatDrug(Drug $drug): array
    {
        return [
            'id'            => $drug->id,
            'barcode'       => $drug->barcode,
            'name'          => $drug->name,
            'category'      => $drug->category ?: '-',
            'unit'          => $drug->unit,
            'stock_channel' => $drug->stock_channel === 'prb' ? 'Khusus PRB' : 'Stok Umum',
            'total_stock'   => (int) $drug->batches->sum('stock_qty'),
            'batches'       => $drug->batches->map(fn($b) => [
                'id'           => $b->id,
                'batch_number' => $b->batch_number,
                'expired_date' => $b->expired_date ? $b->expired_date->format('d/m/Y') : '-',
                'stock_qty'    => (int) $b->stock_qty,
            ])->values()->all(),
        ];
    }
}
