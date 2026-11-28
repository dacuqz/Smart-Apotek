<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiStockCardController extends Controller
{
    public function index(Request $request)
    {
        $from =$request->query('from', now()->subWeeks(4)->startOfWeek(Carbon::MONDAY)->toDateString());
        $to =$request->query('to', now()->toDateString());
        $search = trim((string)$request->query('search', ''));
        $channel =$request->query('channel', '');

        $startDate = Carbon::parse($from)->startOfDay();
        $endDate = Carbon::parse($to)->endOfDay();
        if ($startDate->gt($endDate)) {
            [$startDate,$endDate] = [$endDate->copy()->startOfDay(),$startDate->copy()->endOfDay()];
        }

        $drugs = Drug::query()
            ->when($channel !== '', fn($q) => $q->where('stock_channel',$channel))
            ->when($search !== '', function ($q) use ($search) {$q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            }, function ($q) {$q->whereHas('batches', fn($b) =>$b->where('stock_qty', '>', 0));
            })
            ->orderBy('name', 'asc')
            ->limit(25)
            ->get();

        $drugIds =$drugs->pluck('id')->all();

        $weeks = [];
        $cursor =$startDate->copy();
        while ($cursor->lte($endDate)) {
            $wStart =$cursor->copy()->startOfDay();
            $wEnd =$cursor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            if ($wEnd->gt($endDate)) {
                $wEnd =$endDate->copy();
            }
            $weeks[] = [
                'start' => $wStart,
                'end'   => $wEnd,
                'label' => $wStart->format('d/m') . '-' .$wEnd->format('d/m'),
            ];
            $cursor =$wEnd->copy()->addSecond()->startOfDay();
        }

        $currentStocks = empty($drugIds) ? [] : DB::table('drug_batches')
            ->whereIn('drug_id', $drugIds)
            ->select('drug_id', DB::raw('SUM(stock_qty) as total'))
            ->groupBy('drug_id')
            ->pluck('total', 'drug_id')
            ->all();

        $salesRows = empty($drugIds) ? collect() : DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereIn('sale_items.drug_id', $drugIds)
            ->where('sales.sale_date', '>=', $startDate)
            ->select('sale_items.drug_id', 'sale_items.qty', 'sales.sale_date')
            ->get()
            ->groupBy('drug_id');

        $inRows = empty($drugIds) ? collect() : DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->whereIn('purchase_order_items.drug_id', $drugIds)
            ->where('purchase_orders.status', 'received')
            ->where('purchase_orders.received_date', '>=', $startDate->toDateString())
            ->select('purchase_order_items.drug_id', 'purchase_order_items.qty_received as qty', 'purchase_orders.received_date as move_date')
            ->get()
            ->groupBy('drug_id');

        $cards = [];
        foreach ($drugs as$drug) {
            $id =$drug->id;
            $currentStock = (int) ($currentStocks[$id] ?? 0);$outAfter = 0;
            $inAfter = 0;
            $weekOut = array_fill(0, count($weeks), 0);
            $weekIn = array_fill(0, count($weeks), 0);

            foreach ($salesRows->get($id, collect()) as$sr) {
                $dt = Carbon::parse($sr->sale_date);
                $q = (int)$sr->qty;
                if ($dt->gt($endDate)) {
                    $outAfter +=$q;
                } else {
                    foreach ($weeks as $idx =>$w) {
                        if ($dt->between($w['start'], $w['end'])) {$weekOut[$idx] +=$q;
                            break;
                        }
                    }
                }
            }

            foreach ($inRows->get($id, collect()) as$ir) {
                $dt = Carbon::parse($ir->move_date);
                $q = (int)$ir->qty;
                if ($dt->gt($endDate)) {
                    $inAfter +=$q;
                } else {
                    foreach ($weeks as $idx =>$w) {
                        if ($dt->between($w['start'], $w['end'])) {$weekIn[$idx] +=$q;
                            break;
                        }
                    }
                }
            }

            $sisaAtEnd =$currentStock - $inAfter +$outAfter;
            $openingStock =$sisaAtEnd - array_sum($weekIn) + array_sum($weekOut);
            $running =$openingStock;
            $rows = [];

            foreach ($weeks as $idx =>$w) {
                $m =$weekIn[$idx];$k = $weekOut[$idx];
                $running =$running + $m -$k;
                $rows[] = [
                    'tgl'        => $w['label'],
                    'keterangan' => 'Minggu ' . ($idx + 1), 'masuk'      =>$m,
                    'keluar'     => $k,
                    'sisa'       => $running,
                ];
            }

            $cards[] = [
                'drug_id'       => $drug->id,
                'name'          => $drug->name,
                'barcode'       => $drug->barcode,
                'unit'          => $drug->unit,
                'category'      => $drug->category ?: '-',
                'opening_stock' => $openingStock,
                'current_stock' => $currentStock,
                'rows'          => $rows,
            ];
        }

        return response()->json([
            'success' => true,
            'from'    => $startDate->toDateString(),
            'to'      => $endDate->toDateString(),
            'data'    => $cards,
        ]);
    }
}
