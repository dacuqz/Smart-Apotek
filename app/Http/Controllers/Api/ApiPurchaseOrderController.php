<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
                'id'             => $po->id,
                'po_number'      => $po->po_number,
                'invoice_number' => $po->invoice_number ?? '',
                'supplier_id'    => $po->supplier_id,
                'supplier_name'  => $po->supplier->name ?? '-',
                'stock_channel'  => $po->stock_channel,
                'order_date'     => $po->order_date ? Carbon::parse($po->order_date)->format('d/m/Y') : '-',
                'received_date'  => $po->received_date ? Carbon::parse($po->received_date)->format('d/m/Y') : '',
                'status'         => $po->status,
                'payment_status' => $po->payment_status ?? '',
                'total_amount'   => (float) $po->total_amount,
                'notes'          => $po->notes ?? '',
                'items'          => $po->items->map(fn($it) => [
                    'id'           => $it->id,
                    'drug_id'      => $it->drug_id,
                    'drug_name'    => $it->drug->name ?? '-',
                    'unit'         => $it->drug->unit ?? '',
                    'qty_ordered'  => (int) $it->qty_ordered,
                    'qty_received' => (int) ($it->qty_received ?? 0),
                    'batch_number' => $it->batch_number ?? '',
                    'expired_date' => $it->expired_date ? Carbon::parse($it->expired_date)->format('Y-m-d') : '',
                    'buy_price'    => (float) ($it->buy_price > 0 ? $it->buy_price : ($it->drug->buy_price ?? 0)),
                    'subtotal'     => (float) ($it->subtotal ?? 0),
                ])->values(),
            ]);

        return response()->json([
            'success'   => true,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'data'      => $orders,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id'         => 'required|exists:suppliers,id',
            'stock_channel'       => 'required|in:general,prb',
            'order_date'          => 'required|date',
            'notes'               => 'nullable|string|max:500',
            'items'               => 'required|array|min:1',
            'items.*.drug_id'     => 'required|exists:drugs,id',
            'items.*.qty_ordered' => 'required|integer|min:1',
        ]);

        $channel = $validated['stock_channel'];
        foreach ($validated['items'] as $row) {
            $drug = Drug::findOrFail($row['drug_id']);
            if ($drug->stock_channel !== $channel) {
                return response()->json([
                    'success' => false,
                    'message' => "Obat \"{$drug->name}\" tidak sesuai jalur stok ({$channel}).",
                ], 422);
            }
        }

        $po = DB::transaction(function () use ($validated, $channel) {
            $prefix = $channel === 'prb' ? 'PO-PRB-' : 'PO-';
            $order = PurchaseOrder::create([
                'po_number'     => $prefix . date('Ymd') . '-' . strtoupper(Str::random(4)),
                'supplier_id'   => $validated['supplier_id'],
                'stock_channel' => $channel,
                'order_date'    => $validated['order_date'],
                'status'        => 'ordered',
                'total_amount'  => 0,
                'notes'         => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $row) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'drug_id'           => $row['drug_id'],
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

    public function receive(Request $request, PurchaseOrder $purchase)
    {
        if ($purchase->status === 'received') {
            return response()->json(['success' => false, 'message' => 'PO ini sudah berstatus diterima.'], 422);
        }

        $validated = $request->validate([
            'invoice_number'           => 'nullable|string|max:100',
            'received_date'            => 'required|date',
            'ppn_percent'              => 'required|numeric|min:0|max:100',
            'payment_status'           => 'required|in:paid,credit,consignment',
            'credit_days'              => 'nullable|integer|min:1|max:365',
            'items'                    => 'required|array|min:1',
            'items.*.id'               => 'required|exists:purchase_order_items,id',
            'items.*.batch_number'     => 'required|string|max:100',
            'items.*.expired_date'     => 'required|date',
            'items.*.qty_received'     => 'required|integer|min:0',
            'items.*.buy_price'        => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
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

                $qty = (int) $row['qty_received'];
                $buyPrice = (float) $row['buy_price'];
                $discPct = (float) ($row['discount_percent'] ?? 0);

                $bruto = $qty * $buyPrice;
                $discAmt = $bruto * ($discPct / 100);
                $dpp = $bruto - $discAmt;

                $totalBruto += $bruto;
                $totalDiscount += $discAmt;
                $totalDpp += $dpp;

                $item->update([
                    'batch_number'     => trim($row['batch_number']),
                    'expired_date'     => $row['expired_date'],
                    'qty_received'     => $qty,
                    'buy_price'        => $buyPrice,
                    'discount_percent' => $discPct,
                    'discount_amount'  => $discAmt,
                    'subtotal'         => $dpp,
                ]);

                if ($qty > 0) {
                    $netUnitPrice = ($dpp * (1 + ($ppnPercent / 100))) / $qty;

                    DrugBatch::create([
                        'drug_id'      => $item->drug_id,
                        'batch_number' => trim($row['batch_number']),
                        'expired_date' => $row['expired_date'],
                        'stock_qty'    => $qty,
                        'buy_price'    => $netUnitPrice,
                    ]);

                    Drug::where('id', $item->drug_id)->update(['buy_price' => $netUnitPrice]);
                }
            }

            $ppnAmount = $totalDpp * ($ppnPercent / 100);
            $grandTotal = $totalDpp + $ppnAmount;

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
}
