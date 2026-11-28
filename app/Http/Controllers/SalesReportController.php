<?php

namespace App\Http\Controllers;

use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $date =$request->query('date', now()->toDateString());
        $channel =$request->query('channel');

        $todayItems = SaleItem::with(['sale.patient', 'drug', 'batch'])
            ->whereHas('sale', fn($q) => $q->whereDate('sale_date',$date))
            ->when($channel, function ($q) use ($channel) {
                $q->whereHas('drug', fn($dq) => $dq->where('stock_channel',$channel));
            })
            ->latest('id')
            ->get();

        $todayTotalQty = (int)$todayItems->sum('qty');
        $todayTotalRevenue = (float)$todayItems->sum('subtotal');
        $todayTransactionCount =$todayItems->pluck('sale_id')->unique()->count();

        $top1Month =$this->getBestSellers(30, $channel);$top3Months = $this->getBestSellers(90,$channel);

        return view('reports.sales', compact(
            'date',
            'channel',
            'todayItems',
            'todayTotalQty',
            'todayTotalRevenue',
            'todayTransactionCount',
            'top1Month',
            'top3Months'
        ));
    }

    private function getBestSellers(int $days, ?string $channel)
    {
        $startDate = now()->subDays($days)->startOfDay();

        return DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('drugs', 'sale_items.drug_id', '=', 'drugs.id')
            ->where('sales.sale_date', '>=', $startDate)
            ->when($channel, fn($q) => $q->where('drugs.stock_channel',$channel))
            ->select(
                'drugs.id',
                'drugs.name',
                'drugs.unit',
                'drugs.stock_channel',
                DB::raw('SUM(sale_items.qty) as total_qty'),
                DB::raw('SUM(sale_items.subtotal) as total_revenue'),
                DB::raw('COUNT(DISTINCT sale_items.sale_id) as total_trx')
            )
            ->groupBy('drugs.id', 'drugs.name', 'drugs.unit', 'drugs.stock_channel')
            ->orderByDesc('total_qty')
            ->limit(20)
            ->get();
    }
}
