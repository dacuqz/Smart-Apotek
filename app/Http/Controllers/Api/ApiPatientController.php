<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class ApiPatientController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('patient_type', '');
        $search = trim((string) $request->query('search', ''));

        $patients = Patient::query()
            ->when($type !== '', fn($q) => $q->where('patient_type', $type))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone_wa', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->orderBy('name', 'asc')
            ->limit(100)
            ->get()
            ->map(fn($p) => [
                'id'           => $p->id,
                'name'         => $p->name,
                'patient_type' => $p->patient_type ?: 'Pasien Umum',
                'phone_wa'     => $p->phone_wa ?? '',
                'address'      => $p->address ?? '',
            ]);

        return response()->json([
            'success' => true,
            'data'    => $patients,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'patient_type' => 'required|in:Pasien Umum,Pasien Klinik,Pasien PRB',
            'phone_wa'     => 'nullable|string|max:50',
            'address'      => 'nullable|string|max:500',
        ]);

        $patient = Patient::create($validated);

        return response()->json([
            'success' => true,
            'message' => "Pasien {$patient->name} berhasil ditambahkan.",
            'patient' => $patient,
        ]);
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'patient_type' => 'required|in:Pasien Umum,Pasien Klinik,Pasien PRB',
            'phone_wa'     => 'nullable|string|max:50',
            'address'      => 'nullable|string|max:500',
        ]);

        $patient->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Data pasien {$patient->name} berhasil diperbarui.",
            'patient' => $patient,
        ]);
    }
}
