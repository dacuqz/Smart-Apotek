<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugUnit;
use App\Models\DrugBatch;
use App\Models\DrugPriceHistory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public static function generateSpNumber(Carbon $orderDate): string
    {
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $day = $orderDate->format('d');
        $romanMonth = $romanMonths[$orderDate->month - 1] ?? $orderDate->format('n');
        $year = $orderDate->format('Y');

        $seq = PurchaseOrder::whereDate('order_date', $orderDate->toDateString())->count() + 1;
        do {
            $candidate = "{$day}.{$seq}/AM/{$romanMonth}/{$year}";
            $exists = PurchaseOrder::where('po_number', $candidate)->exists();
            if ($exists) {
                $seq++;
            }
        } while ($exists);

        return $candidate;
    }

    public function index()
    {
        $purchases = PurchaseOrder::with(['supplier', 'items.drug'])->latest()->get();
        $suppliers = Supplier::orderBy('name')->get();
        return view('purchases.index', compact('purchases', 'suppliers'));
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'phone'      => 'nullable|string|max:50',
            'sales_name' => 'nullable|string|max:255',
            'address'    => 'nullable|string|max:500',
        ]);

        Supplier::create($validated);
        return back()->with('success', 'Data distributor berhasil ditambahkan.');
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        $allDrugs = Drug::orderBy('name')->get();
        $units = DrugUnit::orderBy('name')->get();
        $generalDrugs = $allDrugs->where('stock_channel', 'general')->values();
        $prbDrugs = $allDrugs->where('stock_channel', 'prb')->values();
        return view('purchases.create', compact('suppliers', 'allDrugs', 'units', 'generalDrugs', 'prbDrugs'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id'               => 'required|exists:suppliers,id',
            'stock_channel'             => 'required|in:general,prb',
            'order_date'                => 'required|date',
            'notes'                     => 'nullable|string|max:500',
            'items'                     => 'required|array|min:1',
            'items.*.drug_id'           => 'required|exists:drugs,id',
            'items.*.order_unit'        => 'nullable|string|max:40',
            'items.*.conversion_factor' => 'nullable|integer|min:1|max:10000',
            'items.*.qty_ordered'       => 'required|integer|min:1',
        ]);

        $channel = $validated['stock_channel'];

        $po = DB::transaction(function () use ($validated, $channel) {
            $orderDate = Carbon::parse($validated['order_date']);
            $poNumber = self::generateSpNumber($orderDate);

            $order = PurchaseOrder::create([
                'po_number'     => $poNumber,
                'supplier_id'   => $validated['supplier_id'],
                'stock_channel' => $channel,
                'order_date'    => $orderDate->toDateString(),
                'status'        => 'ordered',
                'total_amount'  => 0,
                'notes'         => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $row) {
                $drug = Drug::findOrFail($row['drug_id']);
                $rawUnit = trim((string) ($row['order_unit'] ?? ''));
                if ($rawUnit === '' || $rawUnit === '__MASTER__') {
                    $orderUnit = $drug->unit ?: 'Strip';
                    $factor = 1;
                } else {
                    $orderUnit = $rawUnit;
                    $factor = max(1, (int) ($row['conversion_factor'] ?? 1));
                }

                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'drug_id'           => $drug->id,
                    'order_unit'        => $orderUnit,
                    'conversion_factor' => $factor,
                    'qty_ordered'       => (int) $row['qty_ordered'],
                    'buy_price'         => 0,
                ]);
            }

            return $order;
        });

        return redirect()->route('purchases.show', $po)
            ->with('success', "Surat Pesanan {$po->po_number} berhasil dibuat.");
    }

    public function show(PurchaseOrder $purchase)
    {
        $purchase->load(['supplier', 'items.drug.batches']);
        return view('purchases.show', compact('purchase'));
    }

    public function edit(PurchaseOrder $purchase)
    {
        $purchase->load(['supplier', 'items.drug']);
        $suppliers = Supplier::orderBy('name')->get();
        $allDrugs = Drug::orderBy('name')->get();
        $units = DrugUnit::orderBy('name')->get();
        return view('purchases.edit', compact('purchase', 'suppliers', 'allDrugs', 'units'));
    }

    public function update(Request $request, PurchaseOrder $purchase)
    {
        if ($purchase->status === 'ordered') {
            $validated = $request->validate([
                'supplier_id'               => 'required|exists:suppliers,id',
                'stock_channel'             => 'required|in:general,prb',
                'order_date'                => 'required|date',
                'notes'                     => 'nullable|string|max:500',
                'items'                     => 'required|array|min:1',
                'items.*.drug_id'           => 'required|exists:drugs,id',
                'items.*.order_unit'        => 'nullable|string|max:40',
                'items.*.conversion_factor' => 'nullable|integer|min:1|max:10000',
                'items.*.qty_ordered'       => 'required|integer|min:1',
            ]);

            DB::transaction(function () use ($purchase, $validated) {
                $purchase->update([
                    'supplier_id'   => $validated['supplier_id'],
                    'stock_channel' => $validated['stock_channel'],
                    'order_date'    => $validated['order_date'],
                    'notes'         => $validated['notes'] ?? null,
                ]);

                $purchase->items()->delete();
                foreach ($validated['items'] as $row) {
                    $drug = Drug::findOrFail($row['drug_id']);
                    $rawUnit = trim((string) ($row['order_unit'] ?? ''));
                    $orderUnit = ($rawUnit === '' || $rawUnit === '__MASTER__') ? ($drug->unit ?: 'Strip') : $rawUnit;
                    $factor = ($rawUnit === '' || $rawUnit === '__MASTER__') ? 1 : max(1, (int) ($row['conversion_factor'] ?? 1));

                    PurchaseOrderItem::create([
                        'purchase_order_id' => $purchase->id,
                        'drug_id'           => $drug->id,
                        'order_unit'        => $orderUnit,
                        'conversion_factor' => $factor,
                        'qty_ordered'       => (int) $row['qty_ordered'],
                        'buy_price'         => 0,
                    ]);
                }
            });

            return redirect()->route('purchases.show', $purchase)
                ->with('success', "Surat Pesanan {$purchase->po_number} berhasil diperbarui.");
        }

        // Edit Faktur (status === 'received')
        $validated = $request->validate([
            'supplier_id'              => 'required|exists:suppliers,id',
            'invoice_number'           => 'nullable|string|max:100',
            'received_date'            => 'required|date',
            'ppn_percent'              => 'required|in:0,11,12',
            'payment_status'           => 'required|in:paid,credit,consignment',
            'credit_days'              => 'nullable|required_if:payment_status,credit|integer|min:1|max:365',
            'notes'                    => 'nullable|string|max:500',
            'items'                    => 'required|array|min:1',
            'items.*.id'               => 'required|exists:purchase_order_items,id',
            'items.*.batch_number'     => 'required|string|max:100',
            'items.*.expired_date'     => 'required|date',
            'items.*.qty_general'      => 'nullable|integer|min:0',
            'items.*.qty_prb'          => 'nullable|integer|min:0',
            'items.*.conversion_factor'=> 'nullable|integer|min:1|max:10000',
            'items.*.buy_price'        => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $oldRef = $purchase->invoice_number ?: $purchase->po_number;
            $ppnPercent = (float) $validated['ppn_percent'];
            $totalBruto = 0;
            $totalDiscount = 0;
            $totalDpp = 0;

            foreach ($validated['items'] as $row) {
                $item = PurchaseOrderItem::with('drug')
                    ->where('purchase_order_id', $purchase->id)
                    ->findOrFail($row['id']);

                $oldBaseGen = (int) ($item->qty_general ?? 0);
                $oldBasePrb = (int) ($item->qty_prb ?? 0);
                $oldBatch = $item->batch_number;

                $conv = max(1, (int) ($row['conversion_factor'] ?? $item->conversion_factor ?? 1));
                $qtyGenPacks = max(0, (int) ($row['qty_general'] ?? 0));
                $qtyPrbPacks = max(0, (int) ($row['qty_prb'] ?? 0));
                $qtyPacks = $qtyGenPacks + $qtyPrbPacks;
                $newBaseGen = $qtyGenPacks * $conv;
                $newBasePrb = $qtyPrbPacks * $conv;
                $totalBase = $newBaseGen + $newBasePrb;

                $price = (float) $row['buy_price'];
                $discPct = (float) ($row['discount_percent'] ?? 0);
                $lineBruto = $qtyPacks * $price;
                $lineDisc = round($lineBruto * ($discPct / 100), 2);
                $lineDpp = $lineBruto - $lineDisc;

                $totalBruto += $lineBruto;
                $totalDiscount += $lineDisc;
                $totalDpp += $lineDpp;

                $netUnitCost = $totalBase > 0 ? round(($lineDpp * (1 + ($ppnPercent / 100))) / $totalBase, 2) : 0;

                // Sesuaikan delta stok batch Umum & PRB dengan aman
                foreach ([['general', $oldBaseGen, $newBaseGen], ['prb', $oldBasePrb, $newBasePrb]] as [$ch, $oldQty, $newQty]) {
                    $delta = $newQty - $oldQty;
                    $batch = DrugBatch::where('drug_id', $item->drug_id)
                        ->where('stock_channel', $ch)
                        ->where('batch_number', $oldBatch)
                        ->latest('id')
                        ->first();

                    if ($batch) {
                        $batch->update([
                            'batch_number' => trim($row['batch_number']),
                            'expired_date' => $row['expired_date'],
                            'stock_qty'    => max(0, (int) $batch->stock_qty + $delta),
                            'buy_price'    => $netUnitCost > 0 ? $netUnitCost : $batch->buy_price,
                        ]);
                    } elseif ($newQty > 0) {
                        DrugBatch::create([
                            'drug_id'       => $item->drug_id,
                            'stock_channel' => $ch,
                            'batch_number'  => trim($row['batch_number']),
                            'expired_date'  => $row['expired_date'],
                            'stock_qty'     => $newQty,
                            'buy_price'     => $netUnitCost,
                        ]);
                    }
                }

                $item->update([
                    'conversion_factor' => $conv,
                    'qty_received'      => $qtyPacks,
                    'qty_general'       => $newBaseGen,
                    'qty_prb'           => $newBasePrb,
                    'batch_number'      => trim($row['batch_number']),
                    'expired_date'      => $row['expired_date'],
                    'buy_price'         => $price,
                    'discount_percent'  => $discPct,
                    'discount_amount'   => $lineDisc,
                    'subtotal'          => $lineDpp,
                ]);
            }

            $ppnAmount = round($totalDpp * ($ppnPercent / 100), 2);
            $grandTotal = round($totalDpp + $ppnAmount, 2);
            $receivedDate = Carbon::parse($validated['received_date']);
            $paymentStatus = $validated['payment_status'];
            $creditDays = $paymentStatus === 'credit' ? (int) $validated['credit_days'] : null;
            $dueDate = ($paymentStatus === 'credit' && $creditDays)
                ? $receivedDate->copy()->addDays($creditDays)->toDateString()
                : null;
            $paidDate = $paymentStatus === 'paid'
                ? ($purchase->paid_date ? Carbon::parse($purchase->paid_date)->toDateString() : $receivedDate->toDateString())
                : null;

            $purchase->update([
                'supplier_id'     => $validated['supplier_id'],
                'invoice_number'  => $validated['invoice_number'] ?? null,
                'received_date'   => $receivedDate->toDateString(),
                'subtotal_amount' => $totalBruto,
                'discount_amount' => $totalDiscount,
                'ppn_percent'     => $ppnPercent,
                'ppn_amount'      => $ppnAmount,
                'total_amount'    => $grandTotal,
                'payment_status'  => $paymentStatus,
                'credit_days'     => $creditDays,
                'due_date'        => $dueDate,
                'paid_date'       => $paidDate,
                'notes'           => $validated['notes'] ?? null,
            ]);

            $newRef = $validated['invoice_number'] ?: $purchase->po_number;
            CashFlow::where('reference_number', $oldRef)
                ->where('type', 'out')
                ->update([
                    'amount'           => $grandTotal,
                    'reference_number' => $newRef,
                ]);
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', "Data faktur {$purchase->po_number} berhasil diperbarui.");
    }

    public function destroy(PurchaseOrder $purchase)
    {
        $poNum = $purchase->po_number;

        DB::transaction(function () use ($purchase) {
            $purchase->load('items');
            $ref = $purchase->invoice_number ?: $purchase->po_number;

            if ($purchase->status === 'received') {
                foreach ($purchase->items as $item) {
                    $baseGen = (int) ($item->qty_general ?? 0);
                    $basePrb = (int) ($item->qty_prb ?? 0);
                    if ($baseGen === 0 && $basePrb === 0 && (int) $item->qty_received > 0) {
                        $conv = max(1, (int) ($item->conversion_factor ?? 1));
                        if ($purchase->stock_channel === 'prb') {
                            $basePrb = (int) $item->qty_received * $conv;
                        } else {
                            $baseGen = (int) $item->qty_received * $conv;
                        }
                    }

                    foreach ([['general', $baseGen], ['prb', $basePrb]] as [$ch, $qty]) {
                        if ($qty <= 0) {
                            continue;
                        }
                        $batch = DrugBatch::where('drug_id', $item->drug_id)
                            ->where('stock_channel', $ch)
                            ->where('batch_number', $item->batch_number)
                            ->latest('id')
                            ->first();
                        if ($batch) {
                            $remaining = max(0, (int) $batch->stock_qty - $qty);
                            if ($remaining === 0) {
                                $batch->update(['stock_qty' => 0]);
                            } else {
                                $batch->update(['stock_qty' => $remaining]);
                            }
                        }
                    }
                }

                CashFlow::where('reference_number', $ref)
                    ->where('type', 'out')
                    ->delete();
            }

            $purchase->items()->delete();
            $purchase->delete();
        });

        return redirect()->route('purchases.index')
            ->with('success', "Dokumen PO / Faktur {$poNum} berhasil dihapus.");
    }

    public function printSp(PurchaseOrder $purchase)
    {
        $purchase->load(['supplier', 'items.drug']);

        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $orderDate = $purchase->order_date ? Carbon::parse($purchase->order_date) : now();
        $romanMonth = $romanMonths[$orderDate->month - 1] ?? $orderDate->format('n');

        if (str_contains((string) $purchase->po_number, '/AM/')) {
            $spNumber = $purchase->po_number;
        } else {
            $spNumber = $orderDate->format('d') . '.' . $purchase->id . '/AM/' . $romanMonth . '/' . $orderDate->format('Y');
        }

        return view('purchases.print-sp', compact('purchase', 'spNumber', 'orderDate'));
    }

    public function receive(Request $request, PurchaseOrder $purchase)
    {
        if ($purchase->status === 'received') {
            return back()->with('error', 'PO ini sudah berstatus diterima.');
        }

        $validated = $request->validate([
            'invoice_number'            => 'nullable|string|max:100',
            'received_date'             => 'required|date',
            'ppn_percent'               => 'required|in:0,11,12',
            'payment_status'            => 'required|in:paid,credit,consignment',
            'credit_days'               => 'nullable|required_if:payment_status,credit|integer|min:1|max:365',
            'delivery_proof'            => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'invoice_file'              => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'items'                     => 'required|array|min:1',
            'items.*.id'                => 'required|exists:purchase_order_items,id',
            'items.*.batch_number'      => 'required|string|max:100',
            'items.*.expired_date'      => 'required|date',
            'items.*.qty_received'      => 'nullable|integer|min:0',
            'items.*.qty_general'       => 'nullable|integer|min:0',
            'items.*.qty_prb'           => 'nullable|integer|min:0',
            'items.*.conversion_factor' => 'nullable|integer|min:1|max:10000',
            'items.*.buy_price'         => 'required|numeric|min:0',
            'items.*.discount_percent'  => 'nullable|numeric|min:0|max:100',
            'items.*.new_sell_price'    => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchase, $validated) {
            $deliveryPath = $request->hasFile('delivery_proof')
                ? $request->file('delivery_proof')->store('documents/delivery_proofs', 'public')
                : null;

            $invoicePath = $request->hasFile('invoice_file')
                ? $request->file('invoice_file')->store('documents/invoices', 'public')
                : null;

            $totalBruto = 0;
            $totalDiscount = 0;
            $totalDpp = 0;
            $ppnPercent = (float) $validated['ppn_percent'];
            $ref = $validated['invoice_number'] ?: $purchase->po_number;
            $channelLabel = $purchase->stock_channel === 'prb' ? 'PRB BPJS' : 'Umum';

            foreach ($validated['items'] as $row) {
                $item = PurchaseOrderItem::with('drug')
                    ->where('purchase_order_id', $purchase->id)
                    ->findOrFail($row['id']);

                $conv = max(1, (int) ($row['conversion_factor'] ?? $item->conversion_factor ?? 1));
                $hasSplit = array_key_exists('qty_general', $row) || array_key_exists('qty_prb', $row);
                if ($hasSplit) {
                    $qtyGeneralPacks = max(0, (int) ($row['qty_general'] ?? 0));
                    $qtyPrbPacks     = max(0, (int) ($row['qty_prb'] ?? 0));
                    $qty             = $qtyGeneralPacks + $qtyPrbPacks;
                } else {
                    $qty             = max(0, (int) ($row['qty_received'] ?? 0));
                    $qtyGeneralPacks = $purchase->stock_channel === 'prb' ? 0 : $qty;
                    $qtyPrbPacks     = $purchase->stock_channel === 'prb' ? $qty : 0;
                }
                $baseGeneral    = $qtyGeneralPacks * $conv;
                $basePrb        = $qtyPrbPacks * $conv;
                $totalBaseUnits = $baseGeneral + $basePrb;
                $price          = (float) $row['buy_price'];
                $discPct        = (float) ($row['discount_percent'] ?? 0);

                $lineBruto = $qty * $price;
                $lineDisc = round($lineBruto * ($discPct / 100), 2);
                $lineDpp = $lineBruto - $lineDisc;

                $totalBruto += $lineBruto;
                $totalDiscount += $lineDisc;
                $totalDpp += $lineDpp;

                $item->update([
                    'conversion_factor' => $conv,
                    'qty_received'      => $qty,
                    'qty_general'       => $baseGeneral,
                    'qty_prb'           => $basePrb,
                    'batch_number'      => $row['batch_number'],
                    'expired_date'      => $row['expired_date'],
                    'buy_price'         => $price,
                    'discount_percent'  => $discPct,
                    'discount_amount'   => $lineDisc,
                    'subtotal'          => $lineDpp,
                ]);

                if ($totalBaseUnits > 0) {
                    $drug = $item->drug;
                    $oldBuyPrice = (float) ($drug->batches()->latest()->value('buy_price') ?? 0);
                    $oldSellPrice = (float) $drug->sell_price;
                    $netUnitCost = round(($lineDpp * (1 + ($ppnPercent / 100))) / $totalBaseUnits, 2);

                    if ($baseGeneral > 0) {
                        DrugBatch::create([
                            'drug_id'       => $drug->id,
                            'stock_channel' => 'general',
                            'batch_number'  => $row['batch_number'],
                            'expired_date'  => $row['expired_date'],
                            'stock_qty'     => $baseGeneral,
                            'buy_price'     => $netUnitCost,
                        ]);
                    }
                    if ($basePrb > 0) {
                        DrugBatch::create([
                            'drug_id'       => $drug->id,
                            'stock_channel' => 'prb',
                            'batch_number'  => $row['batch_number'],
                            'expired_date'  => $row['expired_date'],
                            'stock_qty'     => $basePrb,
                            'buy_price'     => $netUnitCost,
                        ]);
                    }

                    $submittedSell = isset($row['new_sell_price']) && $row['new_sell_price'] !== ''
                        ? (float) $row['new_sell_price']
                        : $oldSellPrice;

                    if ($submittedSell != $oldSellPrice || $netUnitCost != $oldBuyPrice) {
                        if ($submittedSell != $oldSellPrice) {
                            $drug->update(['sell_price' => $submittedSell]);
                        }

                        DrugPriceHistory::create([
                            'drug_id'        => $drug->id,
                            'user_id'        => Auth::id(),
                            'old_buy_price'  => $oldBuyPrice,
                            'new_buy_price'  => $netUnitCost,
                            'old_sell_price' => $oldSellPrice,
                            'new_sell_price' => $submittedSell,
                            'reason'         => "Penerimaan Faktur {$ref} ({$channelLabel})",
                        ]);
                    }
                }
            }

            $ppnAmount = round($totalDpp * ($ppnPercent / 100), 2);
            $grandTotal = round($totalDpp + $ppnAmount, 2);

            $receivedDate = Carbon::parse($validated['received_date']);
            $paymentStatus = $validated['payment_status'];
            $creditDays = $paymentStatus === 'credit' ? (int) $validated['credit_days'] : null;
            $dueDate = $paymentStatus === 'credit' && $creditDays
                ? $receivedDate->copy()->addDays($creditDays)->toDateString()
                : null;
            $paidDate = $paymentStatus === 'paid' ? $receivedDate->toDateString() : null;

            $purchase->update([
                'invoice_number'      => $validated['invoice_number'] ?? null,
                'received_date'       => $receivedDate->toDateString(),
                'subtotal_amount'     => $totalBruto,
                'discount_amount'     => $totalDiscount,
                'ppn_percent'         => $ppnPercent,
                'ppn_amount'          => $ppnAmount,
                'total_amount'        => $grandTotal,
                'payment_status'      => $paymentStatus,
                'credit_days'         => $creditDays,
                'due_date'            => $dueDate,
                'paid_date'           => $paidDate,
                'status'              => 'received',
                'delivery_proof_path' => $deliveryPath,
                'invoice_file_path'   => $invoicePath,
            ]);

            if ($paymentStatus === 'paid' && $grandTotal > 0) {
                CashFlow::create([
                    'flow_date'        => $receivedDate->toDateString(),
                    'type'             => 'out',
                    'stock_channel'    => $purchase->stock_channel,
                    'category'         => "Pembelian Stok {$channelLabel} (Tunai)",
                    'amount'           => $grandTotal,
                    'description'      => "Faktur {$ref} - " . ($purchase->supplier->name ?? 'Distributor'),
                    'reference_number' => $ref,
                ]);
            }
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Faktur & barang diterima sesuai jalur stok.');
    }

    public function markAsPaid(Request $request, PurchaseOrder $purchase)
    {
        if ($purchase->payment_status === 'paid') {
            return back()->with('error', 'Tagihan faktur ini sudah berstatus lunas.');
        }

        $validated = $request->validate([
            'paid_date' => 'required|date',
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $oldType = $purchase->payment_status === 'consignment' ? 'Konsinyasi' : 'Kredit';
            $channelLabel = $purchase->stock_channel === 'prb' ? 'PRB BPJS' : 'Umum';
            $ref = $purchase->invoice_number ?: $purchase->po_number;

            $purchase->update([
                'payment_status' => 'paid',
                'paid_date'      => $validated['paid_date'],
            ]);

            if ($purchase->total_amount > 0) {
                CashFlow::create([
                    'flow_date'        => $validated['paid_date'],
                    'type'             => 'out',
                    'stock_channel'    => $purchase->stock_channel,
                    'category'         => "Pelunasan Faktur {$oldType} ({$channelLabel})",
                    'amount'           => $purchase->total_amount,
                    'description'      => "Pelunasan Faktur {$ref} - " . ($purchase->supplier->name ?? 'Distributor'),
                    'reference_number' => $ref,
                ]);
            }
        });

        return back()->with('success', 'Tagihan faktur berhasil dilunasi dan dicatat ke Laporan Arus Kas.');
    }
}
