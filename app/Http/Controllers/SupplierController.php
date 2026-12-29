<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $suppliers = Supplier::withCount('purchaseOrders')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('sales_name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->orderBy('name', 'asc')
            ->paginate(50)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'phone'      => 'nullable|string|max:50',
            'sales_name' => 'nullable|string|max:255',
            'address'    => 'nullable|string|max:500',
        ]);

        Supplier::create($validated);

        return back()->with('success', 'Data distributor berhasil ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'phone'      => 'nullable|string|max:50',
            'sales_name' => 'nullable|string|max:255',
            'address'    => 'nullable|string|max:500',
        ]);

        $supplier->update($validated);

        return back()->with('success', 'Data distributor berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->purchaseOrders()->exists()) {
            return back()->with('error', "Distributor \"{$supplier->name}\" tidak dapat dihapus karena masih memiliki data PO.");
        }

        $supplier->delete();

        return back()->with('success', 'Data distributor berhasil dihapus.');
    }

    public function reset()
    {
        $usedCount = Supplier::whereHas('purchaseOrders')->count();

        if ($usedCount > 0) {
            return back()->with('error', "Reset dibatalkan: {$usedCount} distributor masih memiliki data PO. Hapus PO terkait terlebih dahulu.");
        }

        $deleted = Supplier::query()->delete();

        return back()->with('success', "Reset berhasil: {$deleted} distributor dihapus dari daftar.");
    }
}
