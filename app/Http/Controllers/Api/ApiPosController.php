<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\Patient;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiPosController extends Controller
{
    public function drugs(Request $request)
    {
        $channel = $request->query('channel', 'general');
        $search = trim((string) $request->query('search', ''));
        $barcode = trim((string) $request->query('barcode', ''));

        $query = Drug::with([
            'priceTiers',
            'batches' => fn($q) => $q->where('stock_qty', '>', 0)->orderBy('expired_date', 'asc'),
        ])->when($channel === 'prb', function ($q) {
            $q->where(function ($sub) {
                $sub->where('stock_channel', 'prb')
                    ->orWhere(function ($u) {
                        $u->where('stock_channel', 'general')
                          ->whereNotNull('prb_sell_price')
                          ->where('prb_sell_price', '>', 0);
                    });
            });
        }, fn($q) => $q->where('stock_channel', $channel));

        if ($barcode !== '') {
            $exact = (clone $query)->where('barcode', $barcode)->first();
            if ($exact) {
                return response()->json([
                    'success' => true,
                    'exact'   => true,
                    'data'    => [$this->formatDrug($exact, $channel ?? 'general')],
                ]);
            }
            $search = $barcode;
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        } else {
            // Tampilkan obat yang memiliki stok terlebih dahulu saat belum mencari
            $query->whereHas('batches', fn($b) => $b->where('stock_qty', '>', 0));
        }

        $drugs = $query->orderBy('name', 'asc')->limit(200)->get();

        return response()->json([
            'success' => true,
            'exact'   => false,
            'data'    => $drugs->map(fn($d) => $this->formatDrug($d, $channel ?? 'general'))->values(),
        ]);
    }

    public function patients(Request $request)
    {
        $type = $request->query('patient_type');
        $search = trim((string) $request->query('search', ''));

        $patients = Patient::query()
            ->when($type, fn($q) => $q->where('patient_type', $type))
            ->when($search !== '', fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->limit(50)
            ->get()
            ->map(fn($p) => [
                'id'           => $p->id,
                'name'         => $p->name,
                'patient_type' => $p->patient_type,
                'phone_wa'     => $p->phone_wa ?? '',
            ]);

        return response()->json([
            'success' => true,
            'data'    => $patients,
        ]);
    }

    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'patient_id'               => 'nullable|exists:patients,id',
            'patient_type'             => 'required|in:Pasien Umum,Pasien Klinik,Pasien PRB',
            'clinic_prescription_type' => 'nullable|in:umum,jkn',
            'paid_amount'              => 'nullable|numeric|min:0',
            'notes'                    => 'nullable|string|max:500',
            'prescription'             => 'nullable|image|max:5120',
            'items'                    => 'required|array|min:1',
            'items.*.drug_id'          => 'required|exists:drugs,id',
            'items.*.qty'              => 'required|integer|min:1',
        ]);

        try {
            $prescriptionPath = $request->hasFile('prescription')
                ? $request->file('prescription')->store('documents/prescriptions', 'public')
                : null;

            $sale = DB::transaction(function () use ($validated, $prescriptionPath) {
                if (!empty($validated['patient_id'])) {
                    $patient = Patient::findOrFail($validated['patient_id']);
                    $patientType = $patient->patient_type ?: $validated['patient_type'];
                } else {
                    $patient = Patient::firstOrCreate(
                        ['name' => 'Pasien Umum'],
                        ['patient_type' => 'Pasien Umum']
                    );
                    $patientType = $validated['patient_type'];
                }

                $clinicRxType = null;
                if ($patientType === 'Pasien Klinik') {
                    $clinicRxType = $validated['clinic_prescription_type'] ?? 'umum';
                }

                if ($patientType === 'Pasien PRB') {
                    $requiredChannel = 'prb';
                    $billingTarget = 'bpjs_prb';
                    $billingStatus = 'unbilled';
                } elseif ($patientType === 'Pasien Klinik' && $clinicRxType === 'jkn') {
                    $requiredChannel = 'general';
                    $billingTarget = 'klinik_jkn';
                    $billingStatus = 'unbilled';
                } else {
                    $requiredChannel = 'general';
                    $billingTarget = 'cash';
                    $billingStatus = 'paid';
                }

                // Gabungkan qty jika obat yang sama dikirim lebih dari sekali
                $groupedItems = [];
                foreach ($validated['items'] as $row) {
                    $dId = (int) $row['drug_id'];
                    $groupedItems[$dId] = ($groupedItems[$dId] ?? 0) + (int) $row['qty'];
                }

                // Validasi ketat jalur stok Umum vs PRB
                foreach (array_keys($groupedItems) as $drugId) {
                    $drugCheck = Drug::findOrFail($drugId);
                    if (!$drugCheck->canBeSoldToChannel($requiredChannel)) {
                        if ($requiredChannel === 'prb') {
                            throw new \Exception("Pasien PRB hanya boleh menggunakan obat Jalur Khusus PRB (\"{$drugCheck->name}\" adalah stok umum).");
                        }
                        throw new \Exception("Obat \"{$drugCheck->name}\" adalah stok khusus PRB BPJS dan tidak dapat dijual untuk {$patientType}.");
                    }
                }

                $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(4));
                $paidAmount = $billingTarget === 'cash' ? (float) ($validated['paid_amount'] ?? 0) : 0;

                $saleRecord = Sale::create([
                    'invoice_number'           => $invoiceNumber,
                    'patient_id'               => $patient->id,
                    'patient_type'             => $patientType,
                    'clinic_prescription_type' => $clinicRxType,
                    'billing_target'           => $billingTarget,
                    'billing_status'           => $billingStatus,
                    'billed_month'             => $billingTarget !== 'cash' ? now()->format('Y-m') : null,
                    'sale_date'                => now(),
                    'total_amount'             => 0,
                    'paid_amount'              => $paidAmount,
                    'change_amount'            => 0,
                    'prescription_path'        => $prescriptionPath,
                    'notes'                    => $validated['notes'] ?? null,
                ]);

                $grandTotal = 0;

                foreach ($groupedItems as $drugId => $qtyNeeded) {
                    $drug = Drug::with('priceTiers')->findOrFail($drugId);
                    $unitPrice = $drug->resolveSellPrice($qtyNeeded, $requiredChannel);

                    $batches = DrugBatch::where('drug_id', $drug->id)
                        ->where('stock_channel', $requiredChannel)
                        ->where('stock_qty', '>', 0)
                        ->orderBy('expired_date', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $availChannel = (int) $batches->sum('stock_qty');
                    if ($availChannel < $qtyNeeded) {
                        $otherChannel = $requiredChannel === 'prb' ? 'general' : 'prb';
                        $otherAvail = (int) DrugBatch::where('drug_id', $drug->id)
                            ->where('stock_channel', $otherChannel)
                            ->sum('stock_qty');
                        $chLbl = $requiredChannel === 'prb' ? 'PRB' : 'Umum';
                        $otherLbl = $otherChannel === 'prb' ? 'PRB' : 'Umum';
                        $hint = $otherAvail > 0 ? " (Tersedia {$otherAvail} di jalur {$otherLbl}, gunakan Transfer Stok Antar Jalur)." : '';
                        throw new \Exception("Stok jalur {$chLbl} untuk {$drug->name} tidak mencukupi (tersedia: {$availChannel}).{$hint}");
                    }

                    $remaining = $qtyNeeded;
                    foreach ($batches as $batch) {
                        if ($remaining <= 0) break;
                        $take = min($batch->stock_qty, $remaining);
                        $batch->decrement('stock_qty', $take);

                        $subtotal = $take * $unitPrice;
                        $grandTotal += $subtotal;

                        SaleItem::create([
                            'sale_id'       => $saleRecord->id,
                            'drug_id'       => $drug->id,
                            'drug_batch_id' => $batch->id,
                            'qty'           => $take,
                            'sell_price'    => $unitPrice,
                            'subtotal'      => $subtotal,
                        ]);

                        $remaining -= $take;
                    }
                }

                if ($billingTarget === 'cash') {
                    if ($paidAmount < $grandTotal) {
                        throw new \Exception('Uang bayar tunai kurang dari total tagihan.');
                    }

                    $saleRecord->update([
                        'total_amount'  => $grandTotal,
                        'change_amount' => $paidAmount - $grandTotal,
                    ]);

                    $label = $patientType === 'Pasien Klinik' ? 'Penjualan Resep Klinik (Umum)' : 'Penjualan Obat (Umum)';
                    CashFlow::create([
                        'flow_date'        => now()->toDateString(),
                        'type'             => 'in',
                        'is_operational'   => false,
                        'stock_channel'    => 'general',
                        'category'         => $label,
                        'amount'           => $grandTotal,
                        'description'      => "Nota {$invoiceNumber} - {$patient->name}",
                        'reference_number' => $invoiceNumber,
                    ]);
                } else {
                    $saleRecord->update([
                        'total_amount'  => $grandTotal,
                        'paid_amount'   => 0,
                        'change_amount' => 0,
                    ]);
                }

                return $saleRecord->load(['patient', 'items.drug']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil disimpan.',
                'receipt' => [
                    'id'             => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'sale_date'      => $sale->sale_date->format('d/m/Y H:i'),
                    'patient_name'   => $sale->patient->name ?? 'Pasien Umum',
                    'patient_type'   => $sale->patient_type,
                    'billing_target' => $sale->billing_target,
                    'total_amount'   => (float) $sale->total_amount,
                    'paid_amount'    => (float) $sale->paid_amount,
                    'change_amount'  => (float) $sale->change_amount,
                    'has_prescription' => !empty($sale->prescription_path),
                    'items'          => $sale->items->map(fn($it) => [
                        'drug_name'  => $it->drug->name ?? '-',
                        'unit'       => $it->drug->unit ?? '',
                        'qty'        => (int) $it->qty,
                        'sell_price' => (float) $it->sell_price,
                        'subtotal'   => (float) $it->subtotal,
                    ])->values(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function formatDrug(Drug $drug, string $channel = 'general'): array
    {
        $isPrb = ($channel === 'prb');
        $effectivePrice = ($isPrb && $drug->prb_sell_price !== null && (float) $drug->prb_sell_price > 0)
            ? (float) $drug->prb_sell_price
            : (float) $drug->sell_price;

        return [
            'id'            => $drug->id,
            'barcode'       => $drug->barcode,
            'name'          => $drug->name,
            'category'      => $drug->category ?: '-',
            'unit'          => $drug->unit,
            'stock_channel' => $drug->stock_channel,
            'sell_price'    => $effectivePrice,
            'prb_sell_price' => $drug->prb_sell_price !== null ? (float) $drug->prb_sell_price : null,
            'total_stock'   => (int) $drug->batches->sum('stock_qty'),
            'price_tiers'   => $isPrb ? [] : $drug->priceTiers->map(fn($t) => [
                'label'   => $t->label,
                'min_qty' => (int) $t->min_qty,
                'price'   => (float) $t->price,
            ])->values()->all(),
        ];
    }
}
