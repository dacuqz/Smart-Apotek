<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PurchaseOrderController;
use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\DrugUnit;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiPurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', '');
        $channel = $request->query('channel', '');

        $orders = PurchaseOrder::with(['supplier', 'items.drug'])
            ->when($status !== '', fn($q) => $q->where('status', $status))
            ->when($channel !== '', fn($q) => $q->where('stock_channel', $channel))
            ->latest()
            ->limit(60)
            ->get()
            ->map(fn($po) => [
                'id'                => $po->id,
                'po_number'         => $po->po_number,
                'invoice_number'    => $po->invoice_number ?? '',
                'supplier_id'       => $po->supplier_id,
                'supplier_name'     => $po->supplier->name ?? '-',
                'stock_channel'     => $po->stock_channel,
                'order_date'        => $po->order_date ? Carbon::parse($po->order_date)->format('d/m/Y') : '-',
                'order_date_iso'    => $po->order_date ? Carbon::parse($po->order_date)->format('Y-m-d') : date('Y-m-d'),
                'received_date'     => $po->received_date ? Carbon::parse($po->received_date)->format('d/m/Y') : '',
                'received_date_iso' => $po->received_date ? Carbon::parse($po->received_date)->format('Y-m-d') : date('Y-m-d'),
                'status'            => $po->status,
                'payment_status'    => $po->payment_status ?? '',
                'credit_days'       => $po->credit_days ?? 30,
                'ppn_percent'       => (float) ($po->ppn_percent ?? 11),
                'total_amount'      => (float) $po->total_amount,
                'notes'             => $po->notes ?? '',
                'items'             => $po->items->map(fn($it) => [
                    'id'                => $it->id,
                    'drug_id'           => $it->drug_id,
                    'drug_name'         => $it->drug->name ?? '-',
                    'unit'              => $it->drug->unit ?? '',
                    'order_unit'        => $it->order_unit ?: ($it->drug->unit ?? ''),
                    'conversion_factor' => max(1, (int) ($it->conversion_factor ?? 1)),
                    'qty_ordered'       => (int) $it->qty_ordered,
                    'qty_received'      => (int) ($it->qty_received ?? 0),
                    'qty_general'       => (int) ($it->qty_general ?? 0),
                    'qty_prb'           => (int) ($it->qty_prb ?? 0),
                    'batch_number'      => $it->batch_number ?? '',
                    'expired_date'      => $it->expired_date ? Carbon::parse($it->expired_date)->format('Y-m-d') : '',
                    'buy_price'         => (float) ($it->buy_price > 0 ? $it->buy_price : ($it->drug->buy_price ?? 0)),
                    'discount_percent'  => (float) ($it->discount_percent ?? 0),
                    'subtotal'          => (float) ($it->subtotal ?? 0),
                ])->values(),
            ]);

        return response()->json([
            'success'   => true,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'units'     => DrugUnit::orderBy('name')->pluck('name')->values(),
            'data'      => $orders,
        ]);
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
            $order = PurchaseOrder::create([
                'po_number'     => PurchaseOrderController::generateSpNumber($orderDate),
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
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'drug_id'           => $drug->id,
                    'order_unit'        => $rawUnit !== '' ? $rawUnit : ($drug->unit ?: 'Strip'),
                    'conversion_factor' => max(1, (int) ($row['conversion_factor'] ?? 1)),
                    'qty_ordered'       => (int) $row['qty_ordered'],
                    'buy_price'         => 0,
                ]);
            }

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => "Surat Pesanan {$po->po_number} berhasil dibuat.",
        ]);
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
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $purchase->id,
                        'drug_id'           => $drug->id,
                        'order_unit'        => $rawUnit !== '' ? $rawUnit : ($drug->unit ?: 'Strip'),
                        'conversion_factor' => max(1, (int) ($row['conversion_factor'] ?? 1)),
                        'qty_ordered'       => (int) $row['qty_ordered'],
                        'buy_price'         => 0,
                    ]);
                }
            });

            return response()->json(['success' => true, 'message' => "PO {$purchase->po_number} berhasil diperbarui."]);
        }

        // Edit Faktur
        $validated = $request->validate([
            'supplier_id'               => 'required|exists:suppliers,id',
            'invoice_number'            => 'nullable|string|max:100',
            'received_date'             => 'required|date',
            'ppn_percent'               => 'required|in:0,11,12',
            'payment_status'            => 'required|in:paid,credit,consignment',
            'credit_days'               => 'nullable|integer|min:1|max:365',
            'notes'                     => 'nullable|string|max:500',
            'items'                     => 'required|array|min:1',
            'items.*.id'                => 'required|exists:purchase_order_items,id',
            'items.*.batch_number'      => 'required|string|max:100',
            'items.*.expired_date'      => 'required|date',
            'items.*.qty_general'       => 'nullable|integer|min:0',
            'items.*.qty_prb'           => 'nullable|integer|min:0',
            'items.*.conversion_factor' => 'nullable|integer|min:1|max:10000',
            'items.*.buy_price'         => 'required|numeric|min:0',
            'items.*.discount_percent'  => 'nullable|numeric|min:0|max:100',
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $oldRef = $purchase->invoice_number ?: $purchase->po_number;
            $ppnPercent = (float) $validated['ppn_percent'];
            $totalBruto = 0;
            $totalDiscount = 0;
            $totalDpp = 0;

            foreach ($validated['items'] as $row) {
                $item = PurchaseOrderItem::where('purchase_order_id', $purchase->id)->findOrFail($row['id']);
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

                $buyPrice = (float) $row['buy_price'];
                $discPct = (float) ($row['discount_percent'] ?? 0);
                $bruto = $qtyPacks * $buyPrice;
                $discAmt = round($bruto * ($discPct / 100), 2);
                $dpp = $bruto - $discAmt;

                $totalBruto += $bruto;
                $totalDiscount += $discAmt;
                $totalDpp += $dpp;

                $netUnit = $totalBase > 0 ? round(($dpp * (1 + ($ppnPercent / 100))) / $totalBase, 2) : 0;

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
                            'buy_price'    => $netUnit > 0 ? $netUnit : $batch->buy_price,
                        ]);
                    } elseif ($newQty > 0) {
                        DrugBatch::create([
                            'drug_id'       => $item->drug_id,
                            'stock_channel' => $ch,
                            'batch_number'  => trim($row['batch_number']),
                            'expired_date'  => $row['expired_date'],
                            'stock_qty'     => $newQty,
                            'buy_price'     => $netUnit,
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
                    'buy_price'         => $buyPrice,
                    'discount_percent'  => $discPct,
                    'discount_amount'   => $discAmt,
                    'subtotal'          => $dpp,
                ]);
            }

            $ppnAmount = round($totalDpp * ($ppnPercent / 100), 2);
            $grandTotal = round($totalDpp + $ppnAmount, 2);
            $receivedDate = Carbon::parse($validated['received_date']);
            $paymentStatus = $validated['payment_status'];
            $creditDays = $paymentStatus === 'credit' ? (int) ($validated['credit_days'] ?? 30) : null;
            $dueDate = $creditDays ? $receivedDate->copy()->addDays($creditDays)->toDateString() : null;
            $paidDate = $paymentStatus === 'paid' ? ($purchase->paid_date ? Carbon::parse($purchase->paid_date)->toDateString() : $receivedDate->toDateString()) : null;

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
                ->update(['amount' => $grandTotal, 'reference_number' => $newRef]);
        });

        return response()->json(['success' => true, 'message' => "Faktur {$purchase->po_number} berhasil diperbarui."]);
    }

    public function receive(Request $request, PurchaseOrder $purchase)
    {
        if ($purchase->status === 'received') {
            return response()->json(['success' => false, 'message' => 'PO ini sudah berstatus diterima.'], 422);
        }

        $validated = $request->validate([
            'invoice_number'            => 'nullable|string|max:100',
            'received_date'             => 'required|date',
            'ppn_percent'               => 'required|in:0,11,12',
            'payment_status'            => 'required|in:paid,credit,consignment',
            'credit_days'               => 'nullable|integer|min:1|max:365',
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
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $ppnPercent = (float) $validated['ppn_percent'];
            $receivedDate = Carbon::parse($validated['received_date']);
            $paymentStatus = $validated['payment_status'];
            $ref = !empty($validated['invoice_number']) ? $validated['invoice_number'] : $purchase->po_number;
            $channelLabel = $purchase->stock_channel === 'prb' ? 'PRB BPJS' : 'Umum';

            $totalBruto = 0;
            $totalDiscount = 0;
            $totalDpp = 0;

            foreach ($validated['items'] as $row) {
                $item = PurchaseOrderItem::where('purchase_order_id', $purchase->id)
                    ->findOrFail($row['id']);

                $conv = max(1, (int) ($row['conversion_factor'] ?? $item->conversion_factor ?? 1));
                $hasSplit = array_key_exists('qty_general', $row) || array_key_exists('qty_prb', $row);
                if ($hasSplit) {
                    $qtyGenPacks = max(0, (int) ($row['qty_general'] ?? 0));
                    $qtyPrbPacks = max(0, (int) ($row['qty_prb'] ?? 0));
                    $qty = $qtyGenPacks + $qtyPrbPacks;
                } else {
                    $qty = max(0, (int) ($row['qty_received'] ?? 0));
                    $qtyGenPacks = $purchase->stock_channel === 'prb' ? 0 : $qty;
                    $qtyPrbPacks = $purchase->stock_channel === 'prb' ? $qty : 0;
                }
                $baseGen = $qtyGenPacks * $conv;
                $basePrb = $qtyPrbPacks * $conv;
                $totalBase = $baseGen + $basePrb;

                $buyPrice = (float) $row['buy_price'];
                $discPct = (float) ($row['discount_percent'] ?? 0);

                $bruto = $qty * $buyPrice;
                $discAmt = round($bruto * ($discPct / 100), 2);
                $dpp = $bruto - $discAmt;

                $totalBruto += $bruto;
                $totalDiscount += $discAmt;
                $totalDpp += $dpp;

                $item->update([
                    'conversion_factor' => $conv,
                    'batch_number'      => trim($row['batch_number']),
                    'expired_date'      => $row['expired_date'],
                    'qty_received'      => $qty,
                    'qty_general'       => $baseGen,
                    'qty_prb'           => $basePrb,
                    'buy_price'         => $buyPrice,
                    'discount_percent'  => $discPct,
                    'discount_amount'   => $discAmt,
                    'subtotal'          => $dpp,
                ]);

                if ($totalBase > 0) {
                    $netUnitPrice = round(($dpp * (1 + ($ppnPercent / 100))) / $totalBase, 2);

                    if ($baseGen > 0) {
                        DrugBatch::create([
                            'drug_id'       => $item->drug_id,
                            'stock_channel' => 'general',
                            'batch_number'  => trim($row['batch_number']),
                            'expired_date'  => $row['expired_date'],
                            'stock_qty'     => $baseGen,
                            'buy_price'     => $netUnitPrice,
                        ]);
                    }
                    if ($basePrb > 0) {
                        DrugBatch::create([
                            'drug_id'       => $item->drug_id,
                            'stock_channel' => 'prb',
                            'batch_number'  => trim($row['batch_number']),
                            'expired_date'  => $row['expired_date'],
                            'stock_qty'     => $basePrb,
                            'buy_price'     => $netUnitPrice,
                        ]);
                    }

                    Drug::where('id', $item->drug_id)->update(['buy_price' => $netUnitPrice]);
                }
            }

            $ppnAmount = round($totalDpp * ($ppnPercent / 100), 2);
            $grandTotal = round($totalDpp + $ppnAmount, 2);

            $dueDate = $paymentStatus === 'credit'
                ? $receivedDate->copy()->addDays((int) ($validated['credit_days'] ?? 30))->toDateString()
                : null;
            $paidDate = $paymentStatus === 'paid' ? $receivedDate->toDateString() : null;

            $purchase->update([
                'invoice_number'  => $validated['invoice_number'] ?? null,
                'received_date'   => $receivedDate->toDateString(),
                'subtotal_amount' => $totalBruto,
                'discount_amount' => $totalDiscount,
                'ppn_percent'     => $ppnPercent,
                'ppn_amount'      => $ppnAmount,
                'total_amount'    => $grandTotal,
                'payment_status'  => $paymentStatus,
                'credit_days'     => $paymentStatus === 'credit' ? (int) ($validated['credit_days'] ?? 30) : null,
                'due_date'        => $dueDate,
                'paid_date'       => $paidDate,
                'status'          => 'received',
            ]);

            if ($paymentStatus === 'paid' && $grandTotal > 0) {
                CashFlow::create([
                    'flow_date'        => $receivedDate->toDateString(),
                    'type'             => 'out',
                    'is_operational'   => false,
                    'stock_channel'    => $purchase->stock_channel,
                    'category'         => "Pembelian Stok {$channelLabel} (Tunai)",
                    'amount'           => $grandTotal,
                    'description'      => "Faktur {$ref} - " . ($purchase->supplier->name ?? 'Distributor'),
                    'reference_number' => $ref,
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Penerimaan PO {$purchase->po_number} berhasil dicatat dan stok batch bertambah.",
        ]);
    }

    public function markAsPaid(Request $request, PurchaseOrder $purchase)
    {
        if ($purchase->payment_status === 'paid') {
            return response()->json(['success' => false, 'message' => 'Faktur ini sudah berstatus lunas.'], 422);
        }

        $paidDate = $request->input('paid_date', date('Y-m-d'));

        DB::transaction(function () use ($purchase, $paidDate) {
            $oldType = $purchase->payment_status === 'consignment' ? 'Konsinyasi' : 'Kredit';
            $channelLabel = $purchase->stock_channel === 'prb' ? 'PRB BPJS' : 'Umum';
            $ref = $purchase->invoice_number ?: $purchase->po_number;

            $purchase->update([
                'payment_status' => 'paid',
                'paid_date'      => $paidDate,
            ]);

            if ($purchase->total_amount > 0) {
                CashFlow::create([
                    'flow_date'        => $paidDate,
                    'type'             => 'out',
                    'is_operational'   => false,
                    'stock_channel'    => $purchase->stock_channel,
                    'category'         => "Pelunasan Faktur {$oldType} ({$channelLabel})",
                    'amount'           => $purchase->total_amount,
                    'description'      => "Pelunasan Faktur {$ref} - " . ($purchase->supplier->name ?? 'Distributor'),
                    'reference_number' => $ref,
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Tagihan faktur berhasil ditandai lunas.']);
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
                        if ($qty <= 0) continue;
                        $batch = DrugBatch::where('drug_id', $item->drug_id)
                            ->where('stock_channel', $ch)
                            ->where('batch_number', $item->batch_number)
                            ->latest('id')
                            ->first();
                        if ($batch) {
                            $batch->update(['stock_qty' => max(0, (int) $batch->stock_qty - $qty)]);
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

        return response()->json(['success' => true, 'message' => "Dokumen {$poNum} berhasil dihapus."]);
    }
}
