<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\StockChannelTransfer;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StockCardController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from', now()->subWeeks(4)->startOfWeek(Carbon::MONDAY)->toDateString());
        $to = $request->query('to', now()->toDateString());

        $startDate = Carbon::parse($from)->startOfDay();
        $endDate = Carbon::parse($to)->endOfDay();
        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
            $from = $startDate->toDateString();
            $to = $endDate->toDateString();
        }

        $drugId = $request->query('drug_id');
        $categoryFilter = $request->query('category');
        $supplierFilter = $request->query('supplier_id');
        $channel = $request->query('channel');
        $search = $request->query('search');
        $onlyActive = $request->boolean('only_active');
        $emptyRows = max(0, min(40, (int) $request->query('empty_rows', 15)));
        $perPage = (int) $request->query('per_page', 4);
        if (!in_array($perPage, [1, 2, 3, 4], true)) {
            $perPage = 4;
        }

        $requestedLayout = $request->query('layout', '4col');
        $layout = in_array($requestedLayout, ['4col', '2col', '1col'], true) ? $requestedLayout : '4col';

        $drugsQuery = Drug::with('supplier')
            ->when($drugId, fn($q) => $q->where('id', $drugId))
            ->when($channel, function ($q) use ($channel) {
                $q->where(function ($sub) use ($channel) {
                    $sub->where('stock_channel', $channel)
                        ->orWhereHas('batches', fn($b) => $b->where('stock_channel', $channel));
                });
            })
            ->when($categoryFilter, fn($q) => $q->where('category', $categoryFilter))
            ->when($supplierFilter, function ($q) use ($supplierFilter) {
                if ($supplierFilter === 'none') {
                    $q->whereNull('supplier_id');
                } else {
                    $q->where('supplier_id', $supplierFilter);
                }
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($onlyActive, function ($q) use ($startDate, $endDate) {
                $q->where(function ($sub) use ($startDate, $endDate) {
                    $sub->whereHas('batches', fn($b) => $b->where('stock_qty', '>', 0))
                        ->orWhereExists(function ($sq) use ($startDate, $endDate) {
                            $sq->select(DB::raw(1))
                               ->from('sale_items')
                               ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                               ->whereColumn('sale_items.drug_id', 'drugs.id')
                               ->whereBetween('sales.sale_date', [$startDate, $endDate]);
                        });
                });
            })
            ->orderBy('name', 'asc');

        $drugs = $drugsQuery->paginate($perPage)->withQueryString();
        $drugIds = $drugs->pluck('id')->all();

        $weeks = [];
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $wStart = $cursor->copy()->startOfDay();
            $wEnd = $cursor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            if ($wEnd->gt($endDate)) {
                $wEnd = $endDate->copy();
            }
            $weeks[] = [
                'start' => $wStart,
                'end'   => $wEnd,
                'label' => $wStart->format('d/m') . '-' . $wEnd->format('d/m'),
            ];
            $cursor = $wEnd->copy()->addSecond()->startOfDay();
        }

        $currentStocks = empty($drugIds) ? [] : DB::table('drug_batches')
            ->whereIn('drug_id', $drugIds)
            ->when($channel, fn($q) => $q->where('stock_channel', $channel))
            ->select('drug_id', DB::raw('SUM(stock_qty) as total'))
            ->groupBy('drug_id')
            ->pluck('total', 'drug_id')
            ->all();

        $salesRows = empty($drugIds) ? collect() : DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('drug_batches', 'sale_items.drug_batch_id', '=', 'drug_batches.id')
            ->whereIn('sale_items.drug_id', $drugIds)
            ->when($channel, fn($q) => $q->where('drug_batches.stock_channel', $channel))
            ->where('sales.sale_date', '>=', $startDate)
            ->select('sale_items.drug_id', 'sale_items.qty', 'sales.sale_date')
            ->get();

        $inRows = collect();
        if (!empty($drugIds) && Schema::hasTable('purchase_order_items') && Schema::hasTable('purchase_orders')) {
            $poiCols = Schema::getColumnListing('purchase_order_items');
            $poCols = Schema::getColumnListing('purchase_orders');

            $qtyCol = collect(['received_qty', 'qty_received', 'qty', 'quantity'])->first(fn($c) => in_array($c, $poiCols, true));
            $dateCol = collect(['received_at', 'received_date', 'order_date', 'updated_at', 'created_at'])->first(fn($c) => in_array($c, $poCols, true));

            if ($qtyCol && $dateCol) {
                $inQuery = DB::table('purchase_order_items')
                    ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
                    ->whereIn('purchase_order_items.drug_id', $drugIds)
                    ->where("purchase_orders.{$dateCol}", '>=', $startDate);

                if (in_array('status', $poCols, true)) {
                    $inQuery->where('purchase_orders.status', 'received');
                }

                $inRows = $inQuery->select(
                    'purchase_order_items.drug_id',
                    DB::raw("purchase_order_items.{$qtyCol} as qty"),
                    DB::raw("purchase_orders.{$dateCol} as move_date")
                )->get();
            }
        }

        $transfers = Schema::hasTable('stock_channel_transfers')
            ? StockChannelTransfer::with(['drug', 'user'])
                ->when($drugId, fn($q) => $q->where('drug_id', $drugId))
                ->when($channel, fn($q) => $q->where(fn($sq) => $sq->where('from_channel', $channel)->orWhere('to_channel', $channel)))
                ->whereBetween('transferred_at', [$startDate, $endDate])
                ->latest('transferred_at')
                ->limit(50)
                ->get()
            : collect();

        if (!empty($drugIds) && $channel && Schema::hasTable('stock_channel_transfers')) {
            $tfOut = DB::table('stock_channel_transfers')
                ->whereIn('drug_id', $drugIds)
                ->where('from_channel', $channel)
                ->where('transferred_at', '>=', $startDate)
                ->select('drug_id', 'qty', DB::raw('transferred_at as sale_date'))
                ->get();
            $tfIn = DB::table('stock_channel_transfers')
                ->whereIn('drug_id', $drugIds)
                ->where('to_channel', $channel)
                ->where('transferred_at', '>=', $startDate)
                ->select('drug_id', 'qty', DB::raw('transferred_at as move_date'))
                ->get();
            $salesRows = $salesRows->concat($tfOut);
            $inRows = $inRows->concat($tfIn);
        }

        $salesByDrug = $salesRows->groupBy('drug_id');
        $inByDrug = $inRows->groupBy('drug_id');

        $cards = [];
        foreach ($drugs as $drug) {
            $id = $drug->id;
            $currentStock = (int) ($currentStocks[$id] ?? 0);

            $dSales = $salesByDrug->get($id, collect());
            $dIns = $inByDrug->get($id, collect());

            $outAfter = 0;
            $inAfter = 0;
            $weekOut = array_fill(0, count($weeks), 0);
            $weekIn = array_fill(0, count($weeks), 0);

            foreach ($dSales as $sr) {
                $dt = Carbon::parse($sr->sale_date);
                $q = (int) $sr->qty;
                if ($dt->gt($endDate)) {
                    $outAfter += $q;
                } else {
                    foreach ($weeks as $idx => $w) {
                        if ($dt->between($w['start'], $w['end'])) {
                            $weekOut[$idx] += $q;
                            break;
                        }
                    }
                }
            }

            foreach ($dIns as $ir) {
                $dt = Carbon::parse($ir->move_date);
                $q = (int) $ir->qty;
                if ($dt->gt($endDate)) {
                    $inAfter += $q;
                } else {
                    foreach ($weeks as $idx => $w) {
                        if ($dt->between($w['start'], $w['end'])) {
                            $weekIn[$idx] += $q;
                            break;
                        }
                    }
                }
            }

            $sisaAtEnd = $currentStock - $inAfter + $outAfter;
            $totalPeriodIn = array_sum($weekIn);
            $totalPeriodOut = array_sum($weekOut);
            $openingStock = $sisaAtEnd - $totalPeriodIn + $totalPeriodOut;

            $running = $openingStock;
            $weeklyRows = [];
            foreach ($weeks as $idx => $w) {
                $m = $weekIn[$idx];
                $k = $weekOut[$idx];
                $running = $running + $m - $k;

                $weeklyRows[] = [
                    'tgl'        => $w['label'],
                    'keterangan' => 'Rekap Minggu ' . ($idx + 1),
                    'masuk'      => $m,
                    'keluar'     => $k,
                    'sisa'       => $running,
                ];
            }

            $cards[] = [
                'drug'          => $drug,
                'opening_stock' => $openingStock,
                'rows'          => $weeklyRows,
            ];
        }

        $categories = DrugCategory::orderBy('name', 'asc')->get();
        $suppliers = Supplier::orderBy('name', 'asc')->get();

        return view('stock-cards.index', compact(
            'drugs', 'cards', 'from', 'to', 'emptyRows', 'perPage', 'layout',
            'categories', 'suppliers', 'categoryFilter', 'supplierFilter',
            'channel', 'search', 'onlyActive', 'drugId', 'transfers'
        ));
    }
}
