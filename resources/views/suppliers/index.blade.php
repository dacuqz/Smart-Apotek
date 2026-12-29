@extends('layouts.app')
@section('title', 'Master Distributor')

@section('content')
<div class="max-w-6xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Daftar Distributor (PBF)</h2>
            <p class="text-sm text-slate-500">Total terdaftar: <strong>{{ $suppliers->total() }}</strong> distributor / PBF.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <form method="GET" action="{{ route('suppliers.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama / sales / telepon..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Cari</button>
                @if($search)
                    <a href="{{ route('suppliers.index') }}" class="px-3 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-semibold">Reset</a>
                @endif
            </form>
            <form action="{{ route('suppliers.reset') }}" method="POST" onsubmit="return confirm('Reset SEMUA distributor? Tindakan ini akan menghapus seluruh daftar distributor yang tidak memiliki PO.')">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold whitespace-nowrap transition">
                    Reset Daftar Distributor
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-700 mb-3">Tambah Distributor Baru</h3>
        <form action="{{ route('suppliers.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-2.5">
            @csrf
            <input type="text" name="name" required placeholder="Nama PBF / Distributor *" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="phone" placeholder="No. Telepon" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="sales_name" placeholder="Nama Sales (Referensi)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="address" placeholder="Alamat Distributor" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="btn-primary px-4 py-2 rounded-lg text-xs font-bold shadow-sm">
                + Tambah Distributor
            </button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 w-12">#</th>
                        <th class="px-4 py-3">Nama Distributor</th>
                        <th class="px-4 py-3">No. Telepon</th>
                        <th class="px-4 py-3">Nama Sales</th>
                        <th class="px-4 py-3">Alamat</th>
                        <th class="px-4 py-3 text-right w-24">Total PO</th>
                        <th class="px-4 py-3 text-right w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($suppliers as $i => $supplier)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-400 font-mono text-xs">{{ ($suppliers->currentPage() - 1) * $suppliers->perPage() + $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">
                                <a href="{{ route('drugs.index', ['supplier_id' => $supplier->id]) }}" class="hover:text-[#0891B2] hover:underline">
                                    {{ $supplier->name }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-600 text-xs">{{ $supplier->phone ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 text-xs">{{ $supplier->sales_name ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-600 text-xs max-w-xs truncate" title="{{ $supplier->address }}">{{ $supplier->address ?: '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $supplier->purchase_orders_count > 0 ? 'bg-cyan-50 text-[#0E7490] border border-cyan-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $supplier->purchase_orders_count }} PO
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick="toggleSupplierEdit({{ $supplier->id }})" class="text-xs font-bold text-[#0891B2] hover:text-[#0E7490] hover:underline">
                                    Edit
                                </button>
                                <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Hapus distributor {{ $supplier->name }}?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800 hover:underline">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr id="edit-supplier-{{ $supplier->id }}" class="hidden bg-cyan-50/40">
                            <td colspan="7" class="px-4 py-3">
                                <form action="{{ route('suppliers.update', $supplier) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                                    @csrf
                                    @method('PUT')
                                    <div class="md:col-span-3">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Distributor *</label>
                                        <input type="text" name="name" value="{{ $supplier->name }}" required class="w-full rounded-lg border border-[#0891B2] px-2.5 py-1.5 text-xs bg-white font-medium">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">No. Telepon</label>
                                        <input type="text" name="phone" value="{{ $supplier->phone }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Sales</label>
                                        <input type="text" name="sales_name" value="{{ $supplier->sales_name }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    </div>
                                    <div class="md:col-span-3">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Alamat</label>
                                        <input type="text" name="address" value="{{ $supplier->address }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    </div>
                                    <div class="md:col-span-2 flex gap-1.5">
                                        <button type="submit" class="flex-1 btn-primary px-3 py-1.5 rounded-lg text-xs font-bold">Simpan</button>
                                        <button type="button" onclick="toggleSupplierEdit({{ $supplier->id }})" class="px-2.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-sm">
                                Belum ada data distributor. Tambahkan distributor baru di form atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $suppliers->links() }}
    </div>
</div>

<script>
function toggleSupplierEdit(id) {
    const row = document.getElementById('edit-supplier-' + id);
    if (!row) return;
    row.classList.toggle('hidden');
    if (!row.classList.contains('hidden')) {
        const input = row.querySelector('input[name="name"]');
        if (input) { input.focus(); input.select(); }
    }
}
</script>
@endsection
