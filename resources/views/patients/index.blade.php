@extends('layouts.app')
@section('title', 'Database Pasien')

@section('content')
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Database Pasien</h2>
        <p class="text-sm text-slate-500">Pilih pasien untuk melihat daftar riwayat pembelian obat, resep, dan total transaksinya.</p>
    </div>

    <form method="GET" action="{{ route('patients.index') }}" class="flex flex-wrap gap-2">
        <select name="patient_type" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Semua Jenis Pasien</option>
            <?php foreach ($patientTypes as $pt): ?>
                <option value="{{ $pt }}" {{ ($typeFilter ?? '') === $pt ? 'selected' : '' }}>
                    {{ $pt }}
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama / WA / alamat..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Cari</button>
    </form>
</div>

<!-- Form Tambah Pasien Baru -->
<div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-700 mb-3">Tambah Data Pasien Baru</h3>
    <form action="{{ route('patients.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
        @csrf
        <input type="text" name="name" required placeholder="Nama Lengkap Pasien *" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="patient_type" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
            <?php foreach ($patientTypes as $pt): ?>
                <option value="{{ $pt }}" {{ (old('patient_type', 'Pasien Umum') === $pt) ? 'selected' : '' }}>
                    {{ $pt }}
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="phone_wa" placeholder="No. HP / WhatsApp" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="address" placeholder="Alamat Pasien" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button type="submit" class="btn-primary px-4 py-2 rounded-lg text-sm font-bold shadow-sm">
            + Simpan Pasien
        </button>
    </form>
</div>

<!-- Tabel Daftar Pasien -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b">
                <tr>
                    <th class="px-4 py-3">Nama Pasien</th>
                    <th class="px-4 py-3">Jenis Pasien</th>
                    <th class="px-4 py-3">No. HP / WA</th>
                    <th class="px-4 py-3 text-center">Transaksi</th>
                    <th class="px-4 py-3 text-right">Total Pembelian</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($patients as $patient): ?>
                <?php
                    $badgeClass = match ($patient->patient_type) {
                        'Pasien PRB' => 'bg-indigo-100 text-indigo-800',
                        'Pasien Klinik' => 'bg-teal-100 text-teal-800',
                        default => 'bg-slate-100 text-slate-700',
                    };
                ?>
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('patients.show', $patient) }}" class="font-bold text-slate-800 hover:text-primary hover:underline">
                            {{ $patient->name }}
                        </a>
                        <div class="text-xs text-slate-500">{{ $patient->address ?: '-' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                            {{ $patient->patient_type ?? 'Pasien Umum' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs">{{ $patient->phone_wa ?: '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-xs font-bold">
                            {{ $patient->sales_count }}x
                        </span>
                        <?php if ($patient->sales_max_sale_date): ?>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                Terakhir: {{ \Carbon\Carbon::parse($patient->sales_max_sale_date)->format('d/m/Y') }}
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right font-bold text-slate-800">
                        {{ $appSetting->currency_symbol }} {{ number_format($patient->sales_sum_total_amount ?? 0, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                        <a href="{{ route('patients.show', $patient) }}" class="inline-block px-3 py-1.5 rounded-lg btn-primary text-xs font-bold">
                            Riwayat
                        </a>
                        <button type="button" onclick="document.getElementById('edit-patient-{{ $patient->id }}').classList.toggle('hidden')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                            Edit
                        </button>
                    </td>
                </tr>
                <tr id="edit-patient-{{ $patient->id }}" class="hidden bg-slate-50">
                    <td colspan="6" class="px-4 py-3">
                        <form action="{{ route('patients.update', $patient) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2.5">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $patient->name }}" required class="rounded border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <select name="patient_type" required class="rounded border border-slate-300 px-3 py-1.5 text-xs bg-white font-semibold">
                                <?php foreach ($patientTypes as $pt): ?>
                                    <option value="{{ $pt }}" {{ ($patient->patient_type ?? 'Pasien Umum') === $pt ? 'selected' : '' }}>
                                        {{ $pt }}
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="phone_wa" value="{{ $patient->phone_wa }}" placeholder="No. WA" class="rounded border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <input type="text" name="address" value="{{ $patient->address }}" placeholder="Alamat" class="rounded border border-slate-300 px-3 py-1.5 text-xs bg-white">
                            <button type="submit" class="btn-primary px-3 py-1.5 rounded text-xs font-bold">
                                Simpan Perubahan
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($patients->isEmpty()): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data pasien yang sesuai.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
@endsection
