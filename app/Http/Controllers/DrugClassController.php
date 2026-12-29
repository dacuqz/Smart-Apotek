<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DrugClassController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $classes = DrugClass::query()
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->get();

        $counts = Drug::selectRaw('drug_class, COUNT(*) as total')
            ->whereNotNull('drug_class')
            ->where('drug_class', '!=', '')
            ->groupBy('drug_class')
            ->pluck('total', 'drug_class');

        return view('drug-classes.index', compact('classes', 'counts', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:drug_classes,name',
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $validated['name']));
        DrugClass::create(['name' => $name]);

        return back()->with('success', "Golongan obat \"{$name}\" berhasil ditambahkan.");
    }


    public function update(Request $request, DrugClass $drugClass)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:drug_classes,name,' . $drugClass->id,
        ]);

        $oldName = $drugClass->name;
        $newName = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DB::transaction(function () use ($drugClass, $oldName, $newName) {
            $drugClass->update(['name' => $newName]);
            if ($oldName !== $newName) {
                Drug::where('drug_class', $oldName)->update(['drug_class' => $newName]);
            }
        });

        return back()->with('success', "Golongan obat \"{$oldName}\" berhasil diubah menjadi \"{$newName}\".");
    }

    public function destroy(DrugClass $drugClass)
    {
        if (Drug::where('drug_class', $drugClass->name)->exists()) {
            return back()->with('error', "Golongan \"{$drugClass->name}\" tidak dapat dihapus karena masih digunakan pada data obat.");
        }

        $drugClass->delete();
        return back()->with('success', 'Golongan obat berhasil dihapus.');
    }

    public function reset()
    {
        $deleted = DrugClass::query()->delete();
        return back()->with('success', "Reset berhasil: {$deleted} golongan obat dihapus dari daftar.");
    }
}
