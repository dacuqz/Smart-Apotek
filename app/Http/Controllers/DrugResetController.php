<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DrugResetController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        if (strtolower((string) ($request->user()->role ?? '')) !== 'admin') {
            abort(403, 'Hanya akun Administrator yang dapat mengakses fitur reset database.');
        }
    }

    private function discoverFkTables(): array
    {
        $dbName = DB::getDatabaseName();
        $rows = DB::select(
            "SELECT DISTINCT TABLE_NAME AS tbl
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND REFERENCED_TABLE_NAME IN ('drugs', 'drug_batches')",
            [$dbName]
        );

        return array_map(fn($r) => $r->tbl, $rows);
    }

    private function getTablesForMode(string $mode): array
    {
        $discovered = $this->discoverFkTables();

        $baseDrugTables = [
            'drug_price_tiers',
            'drug_batches',
            'stock_opname_items',
            'stock_opnames',
            'stock_movements',
            'stock_cards',
            'drugs',
        ];

        $transactionTables = [
            'sale_items',
            'sales',
            'purchase_order_items',
            'purchase_items',
            'purchase_orders',
            'purchases',
            'cashflows',
            'cash_flows',
        ];

        if ($mode === 'drugs_and_transactions') {
            $candidates = array_merge($discovered, $baseDrugTables, $transactionTables);
        } else {
            $drugFkOnly = array_filter($discovered, function ($tbl) {
                return !preg_match('/(sale|purchase|cash)/i', $tbl);
            });
            $candidates = array_merge($drugFkOnly, $baseDrugTables);
        }

        $tables = [];
        foreach (array_unique($candidates) as $tbl) {
            if (Schema::hasTable($tbl)) {
                $tables[] = [
                    'table' => $tbl,
                    'count' => DB::table($tbl)->count(),
                ];
            }
        }

        return $tables;
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $drugOnlyTables = $this->getTablesForMode('drugs_only');
        $allTables      = $this->getTablesForMode('drugs_and_transactions');

        $hasTransactions = false;
        foreach ($allTables as $item) {
            if (preg_match('/(sale|purchase)/i', $item['table']) && $item['count'] > 0) {
                $hasTransactions = true;
                break;
            }
        }

        return view('drug-reset', compact('drugOnlyTables', 'allTables', 'hasTransactions'));
    }

    public function reset(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'mode'         => 'required|in:drugs_only,drugs_and_transactions',
            'confirm_text' => 'required|string',
            'password'     => 'required|string',
        ]);

        if (strtoupper(trim($validated['confirm_text'])) !== 'RESET OBAT') {
            return back()
                ->withInput()
                ->withErrors(['confirm_text' => 'Teks konfirmasi harus persis: RESET OBAT']);
        }

        if (!Hash::check($validated['password'], $request->user()->password)) {
            return back()
                ->withInput()
                ->withErrors(['password' => 'Password akun admin tidak sesuai.']);
        }

        $targets = $this->getTablesForMode($validated['mode']);
        $cleared = [];

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($targets as $item) {
                DB::table($item['table'])->truncate();
                $cleared[] = $item['table'] . ' (' . $item['count'] . ' baris)';
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        return redirect()
            ->route('drugs.reset.index')
            ->with('status', 'Database obat berhasil dikosongkan. Tabel dibersihkan: ' . implode(', ', $cleared) . '.');
    }
}
