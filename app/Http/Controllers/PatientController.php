<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $search =$request->query('search');
        $typeFilter =$request->query('patient_type');

        $patients = Patient::withCount('sales')
            ->withSum('sales', 'total_amount')
            ->withMax('sales', 'sale_date')
            ->when($search, function ($q) use ($search) {$q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "\%{$search}%")
                        ->orWhere('phone_wa', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($typeFilter, function ($q) use ($typeFilter) {
                $q->where('patient_type',$typeFilter);
            })
            ->orderBy('name', 'asc')
            ->get();

        $patientTypes = Patient::TYPES;

        return view('patients.index', compact('patients', 'patientTypes', 'search', 'typeFilter'));
    }

    public function show(Request $request, Patient$patient)
    {
        $from =$request->query('from');
        $to =$request->query('to');

        $sales =$patient->sales()
            ->with(['items.drug', 'items.batch'])
            ->when($from, fn($q) => $q->whereDate('sale_date', '>=',$from))
            ->when($to, fn($q) => $q->whereDate('sale_date', '<=',$to))
            ->orderBy('sale_date', 'desc')
            ->get();

        $totalSpent = (float)$sales->sum('total_amount');
        $totalItems = (int)$sales->sum(fn($s) =>$s->items->sum('qty'));
        $lastVisit =$sales->first()?->sale_date;

        return view('patients.show', compact(
            'patient',
            'sales',
            'from',
            'to',
            'totalSpent',
            'totalItems',
            'lastVisit'
        ));
    }

    public function store(Request $request)
    {
        $validated =$request->validate([
            'name'         => 'required|string|max:255',
            'patient_type' => 'required|in:Pasien Umum,Pasien PRB,Pasien Klinik',
            'phone_wa'     => 'nullable|string|max:50',
            'address'      => 'nullable|string|max:500',
        ]);

        Patient::create($validated);
        return back()->with('success', 'Data pasien baru berhasil disimpan.');
    }

    public function update(Request $request, Patient$patient)
    {
        $validated =$request->validate([
            'name'         => 'required|string|max:255',
            'patient_type' => 'required|in:Pasien Umum,Pasien PRB,Pasien Klinik',
            'phone_wa'     => 'nullable|string|max:50',
            'address'      => 'nullable|string|max:500',
        ]);

        $patient->update($validated);
        return back()->with('success', 'Data pasien berhasil diperbarui.');
    }
}
