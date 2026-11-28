<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockOpnameController extends Controller
{
    public function index()
    {
        $batches = DrugBatch::with('drug')
            ->join('drugs', 'drug_batches.drug_id', '=', 'drugs.id')
            ->select('drug_batches.*')
            ->orderBy('drugs.name', 'asc')
            ->orderBy('drug_batches.expired_date', 'asc')
            ->get();

        $opnames = StockOpname::with('batch.drug')
            ->latest()
            ->limit(50)
            ->get();

        return view('opnames.index', compact('batches', 'opnames'));
    }

    public function lookup(Request $request)
    {
        $code = trim((string)$request->query('code', ''));
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Kode barcode atau nama obat kosong.']);
        }

        // 1. Prioritas cocok persis dengan barcode
        $exact = Drug::with(['batches' => fn($q) =>$q->orderBy('expired_date', 'asc')])
            ->where('barcode', $code)
            ->first();

        if ($exact) {
            return response()->json([
                'found'   => true,
                'exact'   => true,
                'drug'    => $this->formatDrugPayload($exact),
                'matches' => [],
            ]);
        }

        // 2. Jika tidak persis, cari berdasarkan sebagian barcode atau nama obat
        $matches = Drug::with(['batches' => fn($q) =>$q->orderBy('expired_date', 'asc')])
            ->where(function ($q) use ($code) {
                $q->where('barcode', 'like', "\%{$code}%")
                  ->orWhere('name', 'like', "%{$code}%");
            })
            ->orderBy('name', 'asc')
            ->limit(10)
            ->get();

        if ($matches->isEmpty()) {
            return response()->json([
                'found'   => false,
                'message' => "Obat dengan kode/nama \"{$code}\" tidak ditemukan di Master Obat.",
            ]);
        }

        if ($matches->count() === 1) {
            return response()->json([
                'found'   => true,
                'exact'   => true,
                'drug'    => $this->formatDrugPayload($matches->first()),
                'matches' => [],
            ]);
        }

        return response()->json([
            'found'   => true,
            'exact'   => false,
            'drug'    => null,
            'matches' => $matches->map(fn($d) => $this->formatDrugPayload($d))->values(),
        ]);
    }

    private function formatDrugPayload(Drug $drug): array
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

    public function store(Request $request)
    {
        $validated =$request->validate([
            'drug_batch_id' => 'nullable|exists:drug_batches,id',
            'drug_id'       => 'nullable|exists:drugs,id',
            'opname_date'   => 'required|date',
            'actual_qty'    => 'required|integer|min:0',
            'mode'          => 'nullable|in:match,adjust',
            'notes'         => 'nullable|string|max:500',
        ]);

        if (empty($validated['drug_batch_id']) && empty($validated['drug_id'])) {$msg = 'Pilih batch atau scan obat terlebih dahulu.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error',$msg);
        }

        $record = DB::transaction(function () use ($validated) {
            if (!empty($validated['drug_batch_id'])) {
                $batch = DrugBatch::with('drug')->lockForUpdate()->findOrFail($validated['drug_batch_id']);
            } else {
                $drug = Drug::findOrFail($validated['drug_id']);$batch = DrugBatch::create([
                    'drug_id'      => $drug->id,
                    'batch_number' => 'OPN-' . now()->format('Ymd'),
                    'expired_date' => now()->addYears(2)->toDateString(),
                    'stock_qty'    => 0,
                    'buy_price'    => (float) ($drug->buy_price ?? 0),
                ]);
                $batch->load('drug');
            }

            $systemQty = (int)$batch->stock_qty;
            $isMatch = ($validated['mode'] ?? '') === 'match';$actualQty = $isMatch ? $systemQty : (int) $validated['actual_qty'];$diff = $actualQty -$systemQty;

            $notes = trim((string) ($validated['notes'] ?? ''));
            if ($notes === '' && $isMatch) {
                $notes = 'Cocok dengan stok real (Scan Barcode)';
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
                $batch->update(['stock_qty' =>$actualQty]);
            }

            return $opname->load('batch.drug');
        });

        $msg = ($validated['mode'] ?? '') === 'match'
            ? "Verifikasi {$record->batch->drug->name}: Stok cocok ({$record->actual_qty} {$record->batch->drug->unit})."
            : "Penyesuaian {$record->batch->drug->name} tersimpan (Sistem: {$record->system_qty} -> Real: {$record->actual_qty}).";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'opname'  => [
                    'date'           => \Carbon\Carbon::parse($record->opname_date)->format('d/m/Y'),
                    'drug_name'      => $record->batch->drug->name ?? '-',
                    'unit'           => $record->batch->drug->unit ?? '',
                    'batch_number'   => $record->batch->batch_number ?? '-',
                    'system_qty'     => $record->system_qty,
                    'actual_qty'     => $record->actual_qty,
                    'difference_qty' => $record->difference_qty,
                    'notes'          => $record->notes ?? '-',
                ],
            ]);
        }

        return redirect()->route('opnames.index')->with('success', $msg);
    }
}
