<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\Patient;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function index()
    {
        $drugs = Drug::with('batches')->orderBy('name')->get();
        $patients = Patient::orderBy('name')->get();
        $recentSales = Sale::with('patient')->latest()->take(15)->get();

        return view('pos.index', compact('drugs', 'patients', 'recentSales'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'               => 'nullable|exists:patients,id',
            'new_patient_name'         => 'nullable|string|max:255',
            'new_patient_type'         => 'nullable|in:Pasien Umum,Pasien PRB,Pasien Klinik',
            'new_patient_phone'        => 'nullable|string|max:50',
            'new_patient_address'      => 'nullable|string|max:500',
            'clinic_prescription_type' => 'nullable|in:umum,jkn',
            'paid_amount'              => 'nullable|numeric|min:0',
            'prescription'             => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes'                    => 'nullable|string|max:500',
            'items'                    => 'required|array|min:1',
            'items.*.drug_id'          => 'required|exists:drugs,id',
            'items.*.qty'              => 'required|integer|min:1',
        ]);

        try {
            $sale = DB::transaction(function () use ($request, $validated) {
                $patientType = 'Pasien Umum';

                if (!empty($validated['new_patient_name'])) {
                    $patientType = $validated['new_patient_type'] ?? 'Pasien Umum';
                    $patient = Patient::create([
                        'name'         => $validated['new_patient_name'],
                        'patient_type' => $patientType,
                        'phone_wa'     => $validated['new_patient_phone'] ?? null,
                        'address'      => $validated['new_patient_address'] ?? null,
                    ]);
                } elseif (!empty($validated['patient_id'])) {
                    $patient = Patient::findOrFail($validated['patient_id']);
                    $patientType = in_array($patient->patient_type, Patient::TYPES)
                        ? $patient->patient_type
                        : 'Pasien Umum';
                } else {
                    $patient = Patient::firstOrCreate(
                        ['name' => 'Pasien Umum'],
                        ['patient_type' => 'Pasien Umum']
                    );
                    $patientType = 'Pasien Umum';
                }

                $clinicRxType = null;
                if ($patientType === 'Pasien Klinik') {
                    $clinicRxType = $validated['clinic_prescription_type'] ?? 'umum';
                }

                // Tentukan jalur stok wajib & target penagihan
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

                // Validasi ketat agar stok Umum dan PRB tidak tercampur
                foreach ($validated['items'] as $row) {
                    $drugCheck = Drug::findOrFail($row['drug_id']);
                    if (!$drugCheck->canBeSoldToChannel($requiredChannel)) {
                        if ($requiredChannel === 'prb') {
                            throw new \Exception("Pasien PRB hanya boleh menggunakan obat Jalur Khusus PRB (\"{$drugCheck->name}\" adalah stok umum).");
                        }
                        throw new \Exception("Obat \"{$drugCheck->name}\" adalah stok khusus PRB BPJS dan tidak dapat dijual untuk {$patientType}.");
                    }
                }

                $prescriptionPath = $request->hasFile('prescription')
                    ? $request->file('prescription')->store('documents/prescriptions', 'public')
                    : null;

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

                foreach ($validated['items'] as $row) {
                    $drug = Drug::with('priceTiers')->findOrFail($row['drug_id']);
                    $qtyNeeded = (int) $row['qty'];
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
                        $hint = $otherAvail > 0
                            ? " Tersedia {$otherAvail} {$drug->unit} di jalur {$otherLbl} — gunakan fitur Transfer Stok Antar Jalur di Master Obat."
                            : '';
                        throw new \Exception("Stok jalur {$chLbl} untuk {$drug->name} tidak mencukupi (tersedia {$availChannel}, butuh {$qtyNeeded}).{$hint}");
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

                return $saleRecord;
            });

            return redirect()->route('pos.receipt', $sale)
                ->with('success', 'Transaksi berhasil disimpan.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['patient', 'items.drug', 'items.batch']);
        return view('pos.receipt', compact('sale'));
    }

    public function receivables(Request $request)
    {
        $month = $request->query('month', now()->format('Y-m'));

        $prbSales = Sale::with(['patient', 'items.drug'])
            ->where('billing_target', 'bpjs_prb')
            ->where('billed_month', $month)
            ->orderBy('sale_date', 'asc')
            ->get();

        $klinikJknSales = Sale::with(['patient', 'items.drug'])
            ->where('billing_target', 'klinik_jkn')
            ->where('billed_month', $month)
            ->orderBy('sale_date', 'asc')
            ->get();

        return view('pos.receivables', compact('month', 'prbSales', 'klinikJknSales'));
    }

    public function settleReceivables(Request $request)
    {
        $validated = $request->validate([
            'billing_target' => 'required|in:bpjs_prb,klinik_jkn',
            'billed_month'   => 'required|string|size:7',
            'settled_date'   => 'required|date',
        ]);

        $sales = Sale::where('billing_target', $validated['billing_target'])
            ->where('billed_month', $validated['billed_month'])
            ->where('billing_status', 'unbilled')
            ->get();

        if ($sales->isEmpty()) {
            return back()->with('error', 'Tidak ada tagihan yang belum dibayar pada periode tersebut.');
        }

        DB::transaction(function () use ($sales, $validated) {
            $totalNominal = (float) $sales->sum('total_amount');
            $isBpjs = $validated['billing_target'] === 'bpjs_prb';
            $category = $isBpjs
                ? 'Pencairan Tagihan Bulanan BPJS (PRB)'
                : 'Pelunasan Tagihan Klinik (Resep JKN)';
            $ref = ($isBpjs ? 'BPJS-PRB-' : 'KLN-JKN-') . $validated['billed_month'];

            Sale::whereIn('id', $sales->pluck('id'))->update([
                'billing_status' => 'settled',
                'settled_date'   => $validated['settled_date'],
                'paid_amount'    => DB::raw('total_amount'),
            ]);

            if ($totalNominal > 0) {
                CashFlow::create([
                    'flow_date'        => $validated['settled_date'],
                    'type'             => 'in',
                    'stock_channel'    => 'prb',
                    'category'         => $category,
                    'amount'           => $totalNominal,
                    'description'      => "{$category} Periode {$validated['billed_month']} ({$sales->count()} Transaksi)",
                    'reference_number' => $ref,
                ]);
            }
        });

        return back()->with('success', 'Pembayaran tagihan bulanan berhasil dikonfirmasi dan masuk ke Arus Kas.');
    }
}
