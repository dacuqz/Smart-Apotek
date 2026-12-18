@extends('layouts.app')
@section('title', 'Kategori Obat')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Kategori Obat</h2>
        <p class="text-sm text-slate-500">Kelola daftar kategori obat secara manual. Total: <strong>{{ $categories->count() }}</strong> kategori.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <form method="GET" action="{{ route('drug-categories.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kategori..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Cari</button>
            @if($search)
                <a href="{{ route('drug-categories.index') }}" class="px-3 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-semibold">Reset</a>
            @endif
        </form>
        @if(auth()->user()->hasPermission('drugs_manage'))
            <form action="{{ route('drug-categories.reset') }}" method="POST" onsubmit="return confirm('Reset SEMUA kategori obat? Tindakan ini akan menghapus seluruh daftar kategori.')">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold whitespace-nowrap">
                    Reset Semua Kategori
                </button>
            </form>
        @endif
    </div>
</div>

@if(auth()->user()->hasPermission('drugs_manage'))
<div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-700 mb-3">Tambah Kategori Obat Baru</h3>
    <form action="{{ route('drug-categories.store') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
        @csrf
        <input type="text" name="name" required placeholder="Nama Kategori (misal: Antibiotik, Sirup, Vitamin)" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-semibold whitespace-nowrap">
            + Simpan Kategori
        </button>
    </form>
</div>
@endif

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b">
                <tr>
                    <th class="px-4 py-3 w-12">No.</th>
                    <th class="px-4 py-3">Nama Kategori</th>
                    <th class="px-4 py-3 text-center">Jumlah Obat</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($categories as $idx => $cat)
                    <tr>
                        <td class="px-4 py-3 text-slate-500">{{ $idx + 1 }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $cat->name }}</td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('drugs.index', ['category' => $cat->name]) }}" class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-100 text-sky-800 hover:bg-sky-200">
                                {{ $counts[$cat->name] ?? 0 }} obat
                            </a>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if(auth()->user()->hasPermission('drugs_manage'))
                                <form action="{{ route('drug-categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada kategori obat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
