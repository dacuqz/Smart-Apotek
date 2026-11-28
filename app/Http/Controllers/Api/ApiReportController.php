<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ApiReportController extends Controller
{
    public function sales(Request $request)
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());
        $target = $request->query('billing_target', '');

        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->endOfDay();

        $sales = Sale::with(['patient', 'items.drug'])
            ->whereBetween('sale_date', [$start, $end])
            ->when($target !== '', fn($q) => $q->where('billing_target', $target))
            ->orderBy('sale_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get();

        $totalRevenue = (float) $sales->sum('total_amount');
        $cashRevenue = (float) $sales->where('billing_target', 'cash')->sum('total_amount');
        $prbRevenue = (float) $sales->where('billing_target', 'bpjs_prb')->sum('total_amount');
        $jknRevenue = (float) $sales->where('billing_target', 'klinik_jkn')->sum('total_amount');

        return response()->json([
            'success' => true,
            'from'    => $from,
            'to'      => $to,
            'summary' => [
                'total_transactions' => $sales->count(),
                'total_revenue'      => $totalRevenue,
                'cash_revenue'       => $cashRevenue,
                'prb_revenue'        => $prbRevenue,
                'jkn_revenue'        => $jknRevenue,
            ],
            'data' => $sales->map(fn($s) => [
                'id'             => $s->id,
                'invoice_number' => $s->invoice_number,
                'sale_date'      => Carbon::parse($s->sale_date)->format('d/m/Y H:i'),
                'patient_name'   => $s->patient->name ?? 'Pasien Umum',
                'patient_type'   => $s->patient_type,
                'billing_target' => $s->billing_target,
                'billing_status' => $s->billing_status,
                'total_amount'   => (float) $s->total_amount,
                'paid_amount'    => (float) $s->paid_amount,
                'change_amount'  => (float) $s->change_amount,
                'notes'          => $s->notes ?? '',
                'items'          => $s->items->map(fn($it) => [
                    'drug_name'  => $it->drug->name ?? '-',
                    'unit'       => $it->drug->unit ?? '',
                    'qty'        => (int) $it->qty,
                    'sell_price' => (float) $it->sell_price,
                    'subtotal'   => (float) $it->subtotal,
                ])->values(),
            ])->values(),
        ]);
    }
}
