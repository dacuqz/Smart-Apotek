<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // KPI Hari Ini vs Kemarin
        $todaySales = Sale::whereDate('sale_date', $today)->get();
        $yesterdaySales = Sale::whereDate('sale_date', $yesterday)->get();

        $todayRevenue = (float) $todaySales->sum('total_amount');
        $yesterdayRevenue = (float) $yesterdaySales->sum('total_amount');
        $revenueGrowth = $yesterdayRevenue > 0
            ? round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
            : ($todayRevenue > 0 ? 100.0 : 0.0);

        $todayTrxCount = $todaySales->count();
        $yesterdayTrxCount = $yesterdaySales->count();
        $trxGrowth = $yesterdayTrxCount > 0
            ? round((($todayTrxCount - $yesterdayTrxCount) / $yesterdayTrxCount) * 100, 1)
            : ($todayTrxCount > 0 ? 100.0 : 0.0);

        $todayPatients = $todaySales->pluck('patient_id')->filter()->unique()->count();
        $yesterdayPatients = $yesterdaySales->pluck('patient_id')->filter()->unique()->count();
        $patientGrowth = $yesterdayPatients > 0
            ? round((($todayPatients - $yesterdayPatients) / $yesterdayPatients) * 100, 1)
            : ($todayPatients > 0 ? 100.0 : 0.0);

        $todayAvgSale = $todayTrxCount > 0 ? $todayRevenue / $todayTrxCount : 0;
        $yesterdayAvgSale = $yesterdayTrxCount > 0 ? $yesterdayRevenue / $yesterdayTrxCount : 0;
        $avgGrowth = $yesterdayAvgSale > 0
            ? round((($todayAvgSale - $yesterdayAvgSale) / $yesterdayAvgSale) * 100, 1)
            : ($todayAvgSale > 0 ? 100.0 : 0.0);

        // Grafik 7 Hari Terakhir (Mingguan)
        $weekStart = now()->subDays(6)->startOfDay();
        $weekSales = Sale::where('sale_date', '>=', $weekStart)->get();

        $weekLabels = [];
        $weekTotalData = [];
        $weekCashData = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $dStr = $d->toDateString();
            $dayRows = $weekSales->filter(fn($s) => $s->sale_date->toDateString() === $dStr);

            $weekLabels[] = $d->translatedFormat('D, d/m');
            $weekTotalData[] = (float) $dayRows->sum('total_amount');
            $weekCashData[] = (float) $dayRows->where('billing_target', 'cash')->sum('total_amount');
        }

        // Grafik Hari Ini (Per 2 Jam: 08:00 - 22:00)
        $todayLabels = [];
        $todayTotalData = [];
        $todayCashData = [];
        foreach ([8, 10, 12, 14, 16, 18, 20, 22] as $hour) {
            $slotRows = $todaySales->filter(function ($s) use ($hour) {
                $h = (int) $s->sale_date->format('H');
                return $h >= ($hour - 2) && $h < $hour;
            });
            $todayLabels[] = sprintf('%02d:00', $hour);
            $todayTotalData[] = (float) $slotRows->sum('total_amount');
            $todayCashData[] = (float) $slotRows->where('billing_target', 'cash')->sum('total_amount');
        }

        // Top 5 Obat Terlaris (30 Hari Terakhir)
        $topProducts = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('drugs', 'sale_items.drug_id', '=', 'drugs.id')
            ->where('sales.sale_date', '>=', now()->subDays(30)->startOfDay())
            ->select(
                'drugs.id',
                'drugs.name',
                'drugs.unit',
                'drugs.stock_channel',
                DB::raw('SUM(sale_items.qty) as total_qty'),
                DB::raw('SUM(sale_items.subtotal) as total_revenue')
            )
            ->groupBy('drugs.id', 'drugs.name', 'drugs.unit', 'drugs.stock_channel')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // Transaksi Terakhir
        $recentTransactions = Sale::with('patient')->latest('sale_date')->take(5)->get();

        // Peringatan Stok, Kadaluarsa & Jatuh Tempo
        $expiringBatches = DrugBatch::with('drug')
            ->where('stock_qty', '>', 0)
            ->whereDate('expired_date', '<=', now()->addDays(90)->toDateString())
            ->orderBy('expired_date', 'asc')
            ->get();

        $allDrugs = Drug::with('batches')->orderBy('name')->get();
        $outOfStockDrugs = $allDrugs->filter(fn($d) => $d->total_stock <= 0);
        $bufferStockDrugs = $allDrugs->filter(fn($d) => $d->total_stock > 0 && $d->total_stock <= $d->min_buffer_stock);

        $dueSoonInvoices = PurchaseOrder::with('supplier')
            ->where('status', 'received')
            ->where('payment_status', 'credit')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
            ->orderBy('due_date', 'asc')
            ->get();

        // Data Obat untuk Panel Quick Sale (Khusus Stok Umum yang Tersedia)
        $quickSaleDrugs = $allDrugs
            ->where('stock_channel', 'general')
            ->filter(fn($d) => $d->total_stock > 0)
            ->values();

        $quickSaleUnits = $quickSaleDrugs->pluck('unit')->unique()->values();

        $todayCashIn = (float) CashFlow::whereDate('flow_date', $today)->where('type', 'in')->sum('amount');
        $todayCashOut = (float) CashFlow::whereDate('flow_date', $today)->where('type', 'out')->sum('amount');

        return view('dashboard', compact(
            'todayRevenue', 'revenueGrowth',
            'todayTrxCount', 'trxGrowth',
            'todayPatients', 'patientGrowth',
            'todayAvgSale', 'avgGrowth',
            'weekLabels', 'weekTotalData', 'weekCashData',
            'todayLabels', 'todayTotalData', 'todayCashData',
            'topProducts', 'recentTransactions',
            'expiringBatches', 'outOfStockDrugs', 'bufferStockDrugs', 'dueSoonInvoices',
            'quickSaleDrugs', 'quickSaleUnits',
            'todayCashIn', 'todayCashOut'
        ));
    }
}
