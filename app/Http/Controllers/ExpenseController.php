<?php

namespace App\Http\Controllers;

use App\Models\CashFlow;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->query('month', now()->format('Y-m'));
        [$year, $mon] = explode('-', $month);

        $categories = ExpenseCategory::orderBy('name', 'asc')->get();

        $expenses = CashFlow::where('type', 'out')
            ->where('is_operational', true)
            ->whereYear('flow_date', $year)
            ->whereMonth('flow_date', $mon)
            ->orderBy('flow_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $totalExpense = (float) $expenses->sum('amount');
        $byCategory = $expenses->groupBy('category')->map(fn($rows) => (float) $rows->sum('amount'));

        return view('expenses.index', compact(
            'month',
            'categories',
            'expenses',
            'totalExpense',
            'byCategory'
        ));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:expense_categories,name',
        ]);

        $name = trim($validated['name']);
        ExpenseCategory::create(['name' => $name]);

        return back()->with('success', "Jenis pembayaran \"{$name}\" berhasil ditambahkan.");
    }

    public function destroyCategory(ExpenseCategory $expenseCategory)
    {
        $expenseCategory->delete();
        return back()->with('success', 'Jenis pembayaran berhasil dihapus dari daftar.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'flow_date'        => 'required|date',
            'category'         => 'required|string|max:80',
            'amount'           => 'required|numeric|min:1',
            'reference_number' => 'nullable|string|max:100',
            'description'      => 'nullable|string|max:500',
            'proof_file'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $catName = trim($validated['category']);
        ExpenseCategory::firstOrCreate(['name' => $catName]);

        $proofPath = $request->hasFile('proof_file')
            ? $request->file('proof_file')->store('documents/expenses', 'public')
            : null;

        CashFlow::create([
            'flow_date'        => $validated['flow_date'],
            'type'             => 'out',
            'is_operational'   => true,
            'category'         => $catName,
            'amount'           => (float) $validated['amount'],
            'reference_number' => $validated['reference_number'] ?? null,
            'description'      => $validated['description'] ?? null,
            'proof_path'       => $proofPath,
        ]);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat ke neraca bulanan.');
    }

    public function destroy(CashFlow $cashFlow)
    {
        if (!$cashFlow->is_operational) {
            return back()->with('error', 'Transaksi non-operasional tidak dapat dihapus dari menu ini.');
        }

        $cashFlow->delete();
        return back()->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}
