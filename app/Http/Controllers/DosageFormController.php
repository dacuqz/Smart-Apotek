<?php

namespace App\Http\Controllers;

use App\Models\DosageForm;
use App\Models\Drug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DosageFormController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $forms = DosageForm::query()
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name', 'asc')
            ->get();

        $counts = Drug::selectRaw('dosage_form, COUNT(*) as total')
            ->whereNotNull('dosage_form')
            ->where('dosage_form', '!=', '')
            ->groupBy('dosage_form')
            ->pluck('total', 'dosage_form');

        return view('dosage-forms.index', compact('forms', 'counts', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:dosage_forms,name',
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $validated['name']));
        DosageForm::create(['name' => $name]);

        return back()->with('success', "Sediaan obat \"{$name}\" berhasil ditambahkan.");
    }


    public function update(Request $request, DosageForm $dosageForm)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:80|unique:dosage_forms,name,' . $dosageForm->id,
        ]);

        $oldName = $dosageForm->name;
        $newName = trim(preg_replace('/\s+/', ' ', $validated['name']));

        DB::transaction(function () use ($dosageForm, $oldName, $newName) {
            $dosageForm->update(['name' => $newName]);
            if ($oldName !== $newName) {
                Drug::where('dosage_form', $oldName)->update(['dosage_form' => $newName]);
            }
        });

        return back()->with('success', "Sediaan obat \"{$oldName}\" berhasil diubah menjadi \"{$newName}\".");
    }

    public function destroy(DosageForm $dosageForm)
    {
        if (Drug::where('dosage_form', $dosageForm->name)->exists()) {
            return back()->with('error', "Sediaan \"{$dosageForm->name}\" tidak dapat dihapus karena masih digunakan pada data obat.");
        }

        $dosageForm->delete();
        return back()->with('success', 'Sediaan obat berhasil dihapus.');
    }

    public function reset()
    {
        $deleted = DosageForm::query()->delete();
        return back()->with('success', "Reset berhasil: {$deleted} sediaan obat dihapus dari daftar.");
    }
}
