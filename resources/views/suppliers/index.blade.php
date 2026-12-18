@extends('layouts.app')
@section('title', 'Master Distributor')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Master Distributor</h2>
        <p class="text-sm text-slate-500">Kelola data distributor / PBF: nama, telepon, dan alamat.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <form method="GET" action="{{ route('suppliers.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama / telepon / alamat..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Cari</button>
            @if($search)
                <a href="{{ route('suppliers.index') }}" class="px-3 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-semibold">Reset</a>
            @endif
        </form>
        <form action="{{ route('suppliers.reset') }}" method="POST" onsubmit="return confirm('Reset SEMUA distributor? Tindakan ini akan menghapus seluruh daftar distributor yang tidak memiliki PO.')">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold whitespace-nowrap">
                Reset Semua Distributor
            </button>
        </form>
    </div>
</div>

<div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-700 mb-3">Tambah Distributor Baru</h3>
    <form action="{{ route('suppliers.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3">
        @csrf
        <input type="text" name="name" required placeholder="Nama PBF / Distributor *" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="phone" placeholder="No. Telepon" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="sales_name" placeholder="Nama Sales (Referensi)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="address" placeholder="Alamat Distributor" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg text-sm font-semibold">
            + Simpan Distributor
        </button>
    </form>
</div>

<div class="space-y-3">
    @forelse($suppliers as $supplier)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <form action="{{ route('suppliers.update', $supplier) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                @method('PUT')
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Distributor *</label>
                    <input type="text" name="name" value="{{ $supplier->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">No. Telepon</label>
                    <input type="text" name="phone" value="{{ $supplier->phone }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Sales</label>
                    <input type="text" name="sales_name" value="{{ $supplier->sales_name }}" placeholder="Referensi sales" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Alamat</label>
                    <input type="text" name="address" value="{{ $supplier->address }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="flex-1 btn-primary px-3 py-2 rounded-lg text-xs font-bold">Simpan</button>
                </div>
            </form>
            <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-100">
                <span class="text-xs text-slate-500">
                    Total PO: <strong>{{ $supplier->purchase_orders_count }}</strong>
                </span>
                <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" onsubmit="return confirm('Hapus distributor {{ $supplier->name }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Hapus Distributor</button>
                </form>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-8 text-center text-slate-400">
            Belum ada data distributor.
        </div>
    @endforelse
</div>

<div class="mt-5">
    {{ $suppliers->links() }}
</div>
@endsection
