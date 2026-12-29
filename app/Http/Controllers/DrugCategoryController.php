<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DrugCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $categories = DrugCategory::query()
            ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->get();

        // Hitung jumlah obat per kategori
        $counts = Drug::selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('drug-categories.index', compact('categories', 'counts', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:drug_categories,name',
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DrugCategory::create(['name' => $name]);

        return back()->with('success', "Kategori obat \"{$name}\" berhasil ditambahkan.");
    }


    public function update(Request $request, DrugCategory $drugCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:drug_categories,name,' . $drugCategory->id,
        ]);

        $oldName = $drugCategory->name;
        $newName = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DB::transaction(function () use ($drugCategory, $oldName, $newName) {
            $drugCategory->update(['name' => $newName]);
            if ($oldName !== $newName) {
                Drug::where('category', $oldName)->update(['category' => $newName]);
            }
        });

        return back()->with('success', "Kategori obat \"{$oldName}\" berhasil diubah menjadi \"{$newName}\".");
    }

    public function destroy(DrugCategory $drugCategory)
    {
        if (Drug::where('category', $drugCategory->name)->exists()) {
            return back()->with('error', "Kategori \"{$drugCategory->name}\" tidak dapat dihapus karena masih digunakan pada data obat.");
        }

        $drugCategory->delete();

        return back()->with('success', 'Kategori obat berhasil dihapus.');
    }

    public function reset()
    {
        $deleted = DrugCategory::query()->delete();

        return back()->with('success', "Reset berhasil: {$deleted} kategori obat dihapus dari daftar.");
    }
}
