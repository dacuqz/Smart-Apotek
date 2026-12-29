<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugMaker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DrugMakerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $makers = DrugMaker::query()
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->get();

        $counts = Drug::selectRaw('maker, COUNT(*) as total')
            ->whereNotNull('maker')
            ->where('maker', '!=', '')
            ->groupBy('maker')
            ->pluck('total', 'maker');

        return view('drug-makers.index', compact('makers', 'counts', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:drug_makers,name',
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DrugMaker::create(['name' => $name]);

        return back()->with('success', "Maker obat \"{$name}\" berhasil ditambahkan.");
    }


    public function update(Request $request, DrugMaker $drugMaker)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:drug_makers,name,' . $drugMaker->id,
        ]);

        $oldName = $drugMaker->name;
        $newName = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DB::transaction(function () use ($drugMaker, $oldName, $newName) {
            $drugMaker->update(['name' => $newName]);
            if ($oldName !== $newName) {
                Drug::where('maker', $oldName)->update(['maker' => $newName]);
            }
        });

        return back()->with('success', "Maker obat \"{$oldName}\" berhasil diubah menjadi \"{$newName}\".");
    }

    public function destroy(DrugMaker $drugMaker)
    {
        if (Drug::where('maker', $drugMaker->name)->exists()) {
            return back()->with('error', "Maker \"{$drugMaker->name}\" tidak dapat dihapus karena masih digunakan pada data obat.");
        }

        $drugMaker->delete();

        return back()->with('success', 'Maker obat berhasil dihapus.');
    }

    public function reset()
    {
        $deleted = DrugMaker::query()->delete();

        return back()->with('success', "Reset berhasil: {$deleted} maker obat dihapus dari daftar.");
    }
}
