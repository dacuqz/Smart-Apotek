<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DrugUnitController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $units = DrugUnit::query()
            ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->get();

        // Hitung jumlah obat per satuan
        $counts = Drug::selectRaw('unit, COUNT(*) as total')
            ->groupBy('unit')
            ->pluck('total', 'unit');

        return view('drug-units.index', compact('units', 'counts', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:drug_units,name',
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DrugUnit::create(['name' => $name]);

        return back()->with('success', "Satuan obat \"{$name}\" berhasil ditambahkan.");
    }


    public function update(Request $request, DrugUnit $drugUnit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:drug_units,name,' . $drugUnit->id,
        ]);

        $oldName = $drugUnit->name;
        $newName = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DB::transaction(function () use ($drugUnit, $oldName, $newName) {
            $drugUnit->update(['name' => $newName]);
            if ($oldName !== $newName) {
                Drug::where('unit', $oldName)->update(['unit' => $newName]);
            }
        });

        return back()->with('success', "Satuan obat \"{$oldName}\" berhasil diubah menjadi \"{$newName}\".");
    }

    public function destroy(DrugUnit $drugUnit)
    {
        if (Drug::where('unit', $drugUnit->name)->exists()) {
            return back()->with('error', "Satuan \"{$drugUnit->name}\" tidak dapat dihapus karena masih digunakan pada data obat.");
        }

        $drugUnit->delete();

        return back()->with('success', 'Satuan obat berhasil dihapus.');
    }

    public function reset()
    {
        $deleted = DrugUnit::query()->delete();

        return back()->with('success', "Reset berhasil: {$deleted} satuan obat dihapus dari daftar.");
    }
}
