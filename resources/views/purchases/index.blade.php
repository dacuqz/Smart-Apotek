@extends('layouts.app')
@section('title', 'Pemesanan Distributor (PO)')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Pemesanan Distributor (PO)</h2>
        <p class="text-sm text-slate-500">Buat surat pesanan tanpa harga, lalu input faktur (Tunai, Kredit/Tempo, atau Konsinyasi) saat barang tiba.</p>
    </div>
    <a href="{{ route('purchases.create') }}" class="btn-primary px-4 py-2.5 rounded-lg text-sm font-bold shadow-sm text-center">
        + Buat Pesanan (PO)
    </a>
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

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b">
                <tr>
                    <th class="px-4 py-3">No. PO / Faktur</th>
                    <th class="px-4 py-3">Distributor</th>
                    <th class="px-4 py-3">Status &amp; Pembayaran</th>
                    <th class="px-4 py-3">Jatuh Tempo</th>
                    <th class="px-4 py-3 text-right">Total Faktur</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($purchases as $po): ?>
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-mono font-bold text-slate-800">{{ $po->po_number }}</div>
                        <?php if ($po->invoice_number): ?>
                            <div class="text-xs text-slate-500">Faktur: {{ $po->invoice_number }}</div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 font-medium">
                        {{ $po->supplier->name ?? '-' }}
                        <span class="block text-xs text-slate-400">Pesan: {{ $po->order_date->format('d/m/Y') }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($po->status === 'ordered'): ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">DIPESAN (Menunggu Faktur)</span>
                        <?php elseif ($po->payment_status === 'paid'): ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">LUNAS (Tunai)</span>
                        <?php elseif ($po->payment_status === 'credit'): ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">KREDIT ({{ $po->credit_days }} Hr)</span>
                        <?php else: ?>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">KONSINYASI</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <?php if ($po->payment_status === 'credit' && $po->due_date): ?>
                            <?php $daysLeft = (int) now()->startOfDay()->diffInDays($po->due_date->startOfDay(), false); ?>
                            <span class="font-bold {{ $daysLeft < 0 ? 'text-red-600' : ($daysLeft <= 7 ? 'text-amber-700' : 'text-slate-700') }}">
                                {{ $po->due_date->format('d/m/Y') }}
                            </span>
                            <span class="block text-[11px] {{ $daysLeft < 0 ? 'text-red-600 font-semibold' : ($daysLeft <= 7 ? 'text-amber-700 font-semibold' : 'text-slate-400') }}">
                                <?= $daysLeft < 0 ? 'Lewat ' . abs($daysLeft) . ' hari' : ($daysLeft === 0 ? 'Jatuh tempo hari ini' : 'Sisa ' . $daysLeft . ' hari') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-slate-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right font-bold">
                        <?php if ($po->status === 'received'): ?>
                            {{ $appSetting->currency_symbol }} {{ number_format($po->total_amount, 0, ',', '.') }}
                        <?php else: ?>
                            <span class="text-xs font-normal text-slate-400">Belum diinput</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            <a href="{{ route('purchases.show', $po) }}" class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold {{ $po->status === 'ordered' ? 'btn-primary' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                {{ $po->status === 'ordered' ? 'Input Faktur' : 'Detail' }}
                            </a>
                            <a href="{{ route('purchases.edit', $po) }}" class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 border border-amber-300 text-amber-800 hover:bg-amber-100">
                                {{ $po->status === 'ordered' ? 'Edit PO' : 'Edit Faktur' }}
                            </a>
                            <a href="{{ route('purchases.print-sp', $po) }}" target="_blank" class="inline-block px-3 py-1.5 rounded-lg text-xs font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100">
                                Cetak SP
                            </a>
                            <form action="{{ route('purchases.destroy', $po) }}" method="POST" onsubmit="return confirmDeletePo('{{ addslashes($po->po_number) }}', '{{ $po->status }}')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($purchases->isEmpty()): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data pemesanan ke distributor.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function confirmDeletePo(poNumber, status) {
    const warn = status === 'received'
        ? `PERINGATAN: Faktur ${poNumber} sudah berstatus DITERIMA. Menghapus faktur ini akan mengurangi stok batch terkait.\n\nLanjutkan ke konfirmasi kedua?`
        : `Hapus Surat Pesanan ${poNumber}?`;
    if (!confirm(warn)) return false;
    const typed = prompt(`Konfirmasi Ganda: Ketik HAPUS untuk menghapus dokumen ${poNumber}:`);
    return (typed || '').trim().toUpperCase() === 'HAPUS';
}
</script>
@endsection
