<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\DrugPriceHistory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        $purchases = PurchaseOrder::with(['supplier', 'items.drug'])->latest()->get();$suppliers = Supplier::orderBy('name')->get();
        return view('purchases.index', compact('purchases', 'suppliers'));
    }

    public function storeSupplier(Request $request)
    {
        $validated =$request->validate([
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
        $generalDrugs = Drug::where('stock_channel', 'general')->orderBy('name')->get();$prbDrugs = Drug::where('stock_channel', 'prb')->orderBy('name')->get();
        return view('purchases.create', compact('suppliers', 'generalDrugs', 'prbDrugs'));
    }

    public function store(Request $request)
    {
        $validated =$request->validate([
            'supplier_id'         => 'required|exists:suppliers,id',
            'stock_channel'       => 'required|in:general,prb',
            'order_date'          => 'required|date',
            'notes'               => 'nullable|string|max:500',
            'items'               => 'required|array|min:1',
            'items.*.drug_id'     => 'required|exists:drugs,id',
            'items.*.qty_ordered' => 'required|integer|min:1',
        ]);

        $channel =$validated['stock_channel'];

        foreach ($validated['items'] as$row) {
            $drug = Drug::findOrFail($row['drug_id']);
            if ($drug->stock_channel !==$channel) {
                return back()->withInput()->with('error', "Obat \"{$drug->name}\" tidak sesuai dengan jalur pemesanan yang dipilih (Umum dan PRB tidak boleh dicampur).");
            }
        }

        $po = DB::transaction(function () use ($validated,$channel) {
            $prefix =$channel === 'prb' ? 'PO-PRB-' : 'PO-';
            $poNumber =$prefix . date('Ymd') . '-' . strtoupper(Str::random(4));

            $order = PurchaseOrder::create([
                'po_number'     => $poNumber,
                'supplier_id'   => $validated['supplier_id'],
                'stock_channel' => $channel,
                'order_date'    => $validated['order_date'],
                'status'        => 'ordered',
                'total_amount'  => 0,
                'notes'         => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as$row) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'drug_id'           => $row['drug_id'],
                    'qty_ordered'       => (int) $row['qty_ordered'],
                    'buy_price'         => 0,
                ]);
            }

            return $order;
        });

        return redirect()->route('purchases.show', $po)
            ->with('success', 'Surat Pesanan (PO) berhasil dibuat sesuai jalur stok.');
    }

    public function show(PurchaseOrder $purchase)
    {
        $purchase->load(['supplier', 'items.drug.batches']);
        return view('purchases.show', compact('purchase'));
    }

    public function printSp(PurchaseOrder $purchase)
    {
        $purchase->load(['supplier', 'items.drug']);

        $romanMonths = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
        $orderDate = $purchase->order_date ? Carbon::parse($purchase->order_date) : now();
        $romanMonth = $romanMonths[$orderDate->month - 1] ?? $orderDate->format('n');

        // Nomor SP: [kode PO]/AM/[bulan romawi]/[tahun]
        $spNumber = $purchase->po_number . '/AM/' . $romanMonth . '/' . $orderDate->format('Y');

        return view('purchases.print-sp', compact('purchase', 'spNumber', 'orderDate'));
    }

    public function receive(Request $request, PurchaseOrder$purchase)
    {
        if ($purchase->status === 'received') {
            return back()->with('error', 'PO ini sudah berstatus diterima.');
        }

        $validated =$request->validate([
            'invoice_number'           => 'nullable|string|max:100',
            'received_date'            => 'required|date',
            'ppn_percent'              => 'required|numeric|min:0|max:100',
            'payment_status'           => 'required|in:paid,credit,consignment',
            'credit_days'              => 'nullable|required_if:payment_status,credit|integer|min:1|max:365',
            'delivery_proof'           => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'invoice_file'             => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'items'                    => 'required|array|min:1',
            'items.*.id'               => 'required|exists:purchase_order_items,id',
            'items.*.batch_number'     => 'required|string|max:100',
            'items.*.expired_date'     => 'required|date',
            'items.*.qty_received'     => 'required|integer|min:0',
            'items.*.buy_price'        => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.new_sell_price'   => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchase,$validated) {
            $deliveryPath =$request->hasFile('delivery_proof')
                ? $request->file('delivery_proof')->store('documents/delivery_proofs', 'public')
                : null;

            $invoicePath =$request->hasFile('invoice_file')
                ? $request->file('invoice_file')->store('documents/invoices', 'public')
                : null;

            $totalBruto = 0;
            $totalDiscount = 0;
            $totalDpp = 0;
            $ppnPercent = (float) $validated['ppn_percent'];$ref = $validated['invoice_number'] ?:$purchase->po_number;
            $channelLabel =$purchase->stock_channel === 'prb' ? 'PRB BPJS' : 'Umum';

            foreach ($validated['items'] as $row) {$item = PurchaseOrderItem::with('drug')
                    ->where('purchase_order_id', $purchase->id)
                    ->findOrFail($row['id']);

                $qty = (int)$row['qty_received'];
                $price = (float)$row['buy_price'];
                $discPct = (float) ($row['discount_percent'] ?? 0);

                $lineBruto = $qty * $price;
                $lineDisc = round($lineBruto * ($discPct / 100), 2);$lineDpp = $lineBruto -$lineDisc;

                $totalBruto +=$lineBruto;
                $totalDiscount +=$lineDisc;
                $totalDpp +=$lineDpp;

                $item->update([
                    'qty_received'     => $qty,
                    'batch_number'     => $row['batch_number'],
                    'expired_date'     => $row['expired_date'],
                    'buy_price'        => $price,
                    'discount_percent' => $discPct,
                    'discount_amount'  => $lineDisc,
                    'subtotal'         => $lineDpp,
                ]);

                if ($qty > 0) {
                    $drug =$item->drug;
                    $oldBuyPrice = (float) ($drug->batches()->latest()->value('buy_price') ?? 0);
                    $oldSellPrice = (float)$drug->sell_price;
                    $netUnitCost = round(($lineDpp * (1 + ($ppnPercent / 100))) /$qty, 2);

                    DrugBatch::create([
                        'drug_id'      => $drug->id,
                        'batch_number' => $row['batch_number'],
                        'expired_date' => $row['expired_date'],
                        'stock_qty'    => $qty,
                        'buy_price'    => $netUnitCost,
                    ]);

                    $submittedSell = isset($row['new_sell_price']) &&$row['new_sell_price'] !== ''
                        ? (float) $row['new_sell_price']
                        : $oldSellPrice;

                    if ($submittedSell !=$oldSellPrice || $netUnitCost !=$oldBuyPrice) {
                        if ($submittedSell !=$oldSellPrice) {
                            $drug->update(['sell_price' =>$submittedSell]);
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

            $ppnAmount = round($totalDpp * ($ppnPercent / 100), 2);$grandTotal = round($totalDpp +$ppnAmount, 2);

            $receivedDate = Carbon::parse($validated['received_date']);$paymentStatus = $validated['payment_status'];$creditDays = $paymentStatus === 'credit' ? (int)$validated['credit_days'] : null;
            $dueDate = $paymentStatus === 'credit' &&$creditDays
                ? $receivedDate->copy()->addDays($creditDays)->toDateString()
                : null;
            $paidDate = $paymentStatus === 'paid' ?$receivedDate->toDateString() : null;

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

            if ($paymentStatus === 'paid' &&$grandTotal > 0) {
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

    public function markAsPaid(Request $request, PurchaseOrder$purchase)
    {
        if ($purchase->payment_status === 'paid') {
            return back()->with('error', 'Tagihan faktur ini sudah berstatus lunas.');
        }

        $validated =$request->validate([
            'paid_date' => 'required|date',
        ]);

        DB::transaction(function () use ($purchase, $validated) {$oldType = $purchase->payment_status === 'consignment' ? 'Konsinyasi' : 'Kredit';$channelLabel = $purchase->stock_channel === 'prb' ? 'PRB BPJS' : 'Umum';$ref = $purchase->invoice_number ?: $purchase->po_number;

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
