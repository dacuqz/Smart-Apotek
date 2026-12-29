@extends('layouts.app')
@section('title', 'Satuan Obat')

@section('content')
<div class="max-w-4xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Daftar Satuan Obat</h2>
            <p class="text-sm text-slate-500">Total terdaftar: <strong>{{ $units->count() }}</strong> satuan obat.</p>
        </div>

        <form method="GET" action="{{ route('drug-units.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari satuan obat..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Cari</button>
            @if($search)
                <a href="{{ route('drug-units.index') }}" class="px-3 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-semibold">Reset</a>
            @endif
        </form>
    </div>

    @if(auth()->user()->hasPermission('drugs_manage'))
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <form action="{{ route('drug-units.store') }}" method="POST" class="flex-1 flex flex-col sm:flex-row gap-2.5">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="50"
                   placeholder="Nama Satuan baru (misal: Strip, Blister, Box, Botol, Tube)"
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="btn-primary px-5 py-2 rounded-lg text-xs font-bold shadow-sm whitespace-nowrap">
                + Tambah
            </button>
        </form>

        <form action="{{ route('drug-units.reset') }}" method="POST"
              onsubmit="return confirm('Reset semua daftar satuan obat? Data obat yang sudah ada tidak terhapus, tetapi daftar pilihan ini akan dikosongkan.')">
            @csrf
            <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold whitespace-nowrap transition">
                Reset Daftar Satuan
            </button>
        </form>
    </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 w-12">#</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3 text-right w-32">Jumlah Obat</th>
                        @if(auth()->user()->hasPermission('drugs_manage'))
                            <th class="px-4 py-3 text-right w-36">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($units as $i => $unit)
                        <?php $totalDrugs = (int) ($counts[$unit->name] ?? 0); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-400 font-mono text-xs">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">
                                <div id="view-{{ $unit->id }}">
                                    <a href="{{ route('drugs.index', ['search' => $unit->name]) }}" class="hover:text-[#0891B2] hover:underline">
                                        {{ $unit->name }}
                                    </a>
                                </div>
                                @if(auth()->user()->hasPermission('drugs_manage'))
                                <form id="edit-{{ $unit->id }}" action="{{ route('drug-units.update', $unit) }}" method="POST" class="hidden flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $unit->name }}" required maxlength="50"
                                           class="flex-1 min-w-[180px] rounded-lg border border-[#0891B2] px-2.5 py-1.5 text-xs bg-white font-medium">
                                    <button type="submit" class="btn-primary px-3 py-1.5 rounded-lg text-xs font-bold">Simpan</button>
                                    <button type="button" onclick="toggleEditRow({{ $unit->id }}, false)" class="px-2.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold">Batal</button>
                                </form>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('drugs.index', ['search' => $unit->name]) }}"
                                   class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $totalDrugs > 0 ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ number_format($totalDrugs, 0, ',', '.') }} obat
                                </a>
                            </td>
                            @if(auth()->user()->hasPermission('drugs_manage'))
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button" onclick="toggleEditRow({{ $unit->id }}, true)" class="text-xs font-bold text-[#0891B2] hover:text-[#0E7490] hover:underline">
                                        Edit
                                    </button>
                                    <form action="{{ route('drug-units.destroy', $unit) }}" method="POST"
                                          onsubmit="return confirm('Hapus {{ $unit->name }}?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800 hover:underline">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400 text-sm">
                                Belum ada data satuan obat. Tambahkan data baru di form atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleEditRow(id, editing) {
    const viewEl = document.getElementById('view-' + id);
    const editEl = document.getElementById('edit-' + id);
    if (!viewEl || !editEl) return;
    if (editing) {
        viewEl.classList.add('hidden');
        editEl.classList.remove('hidden');
        const input = editEl.querySelector('input[name="name"]');
        if (input) { input.focus(); input.select(); }
    } else {
        editEl.classList.add('hidden');
        viewEl.classList.remove('hidden');
    }
}
</script>
@endsection
