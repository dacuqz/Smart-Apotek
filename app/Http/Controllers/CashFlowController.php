<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\DrugBatch;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;

class CashFlowController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->query('month', now()->format('Y-m'));
        [$year, $mon] = explode('-', $month);

        // Hanya mutasi kas Jalur Umum + Pengeluaran Operasional Apotek
        $transactions = CashFlow::where('stock_channel', 'general')
            ->whereYear('flow_date', $year)
            ->whereMonth('flow_date', $mon)
            ->orderBy('flow_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $inflows = $transactions->where('type', 'in');
        $stockOutflows = $transactions->where('type', 'out')->where('is_operational', false);
        $operationalOutflows = $transactions->where('type', 'out')->where('is_operational', true);

        $totalIn = (float) $inflows->sum('amount');
        $totalStockOut = (float) $stockOutflows->sum('amount');
        $totalOperationalOut = (float) $operationalOutflows->sum('amount');
        $netMonthlyBalance = $totalIn - ($totalStockOut + $totalOperationalOut);

        $inflowByCategory = $inflows->groupBy('category')->map(fn($r) => (float) $r->sum('amount'));
        $stockByCategory = $stockOutflows->groupBy('category')->map(fn($r) => (float) $r->sum('amount'));
        $operationalByCategory = $operationalOutflows->groupBy('category')->map(fn($r) => (float) $r->sum('amount'));

        // Aset stok berjalan khusus obat Jalur Umum
        $inventoryValue = (float) (DrugBatch::join('drugs', 'drug_batches.drug_id', '=', 'drugs.id')
            ->where('drugs.stock_channel', 'general')
            ->where('drug_batches.stock_qty', '>', 0)
            ->selectRaw('SUM(drug_batches.stock_qty * drug_batches.buy_price) as total')
            ->value('total') ?? 0);

        // Piutang BPJS PRB & Klinik JKN tidak dimasukkan ke Neraca Jalur Umum
        $receivableBpjs = 0.0;
        $receivableKlinik = 0.0;

        // Hutang PO Kredit & Konsinyasi khusus Jalur Umum
        $payableCredit = (float) PurchaseOrder::where('stock_channel', 'general')
            ->where('status', 'received')
            ->where('payment_status', 'credit')
            ->sum('total_amount');

        $payableConsignment = (float) PurchaseOrder::where('stock_channel', 'general')
            ->where('status', 'received')
            ->where('payment_status', 'consignment')
            ->sum('total_amount');

        return view('cashflows.index', compact(
            'month',
            'transactions',
            'totalIn',
            'totalStockOut',
            'totalOperationalOut',
            'netMonthlyBalance',
            'inflowByCategory',
            'stockByCategory',
            'operationalByCategory',
            'inventoryValue',
            'receivableBpjs',
            'receivableKlinik',
            'payableCredit',
            'payableConsignment'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'flow_date'        => 'required|date',
            'type'             => 'required|in:in,out',
            'category'         => 'required|string|max:100',
            'amount'           => 'required|numeric|min:1',
            'reference_number' => 'nullable|string|max:100',
            'description'      => 'nullable|string|max:500',
        ]);

        CashFlow::create([
            'flow_date'        => $validated['flow_date'],
            'type'             => $validated['type'],
            'is_operational'   => false,
            'stock_channel'    => 'general',
            'category'         => $validated['category'],
            'amount'           => (float) $validated['amount'],
            'reference_number' => $validated['reference_number'] ?? null,
            'description'      => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Mutasi kas manual berhasil dicatat.');
    }
}
