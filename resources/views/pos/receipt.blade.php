@extends('layouts.app')
@section('title', 'Nota Transaksi ' . $sale->invoice_number)

@section('content')
<?php $defaultPaper = $appSetting->receipt_paper_size ?? 'thermal_58'; ?>

<style id="dynamic-receipt-style"></style>
<style>
    #receipt-paper {
        margin: 0 auto;
        background: #ffffff !important;
        color: #000000 !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        box-sizing: border-box;
    }
    .receipt-divider {
        border-top: 1px dashed #334155;
        margin: 8px 0;
    }
    @media print {
        body, html {
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
        }
        #receipt-wrapper {
            margin: 0 !important;
            padding: 0 !important;
            max-width: none !important;
        }
        #receipt-paper {
            margin: 0 !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }
    }
</style>

<div id="receipt-wrapper" class="max-w-2xl mx-auto space-y-4">
    <!-- Kontrol Cetak & Pilihan Kertas Cepat (Tidak Ikut Tercetak) -->
    <div class="no-print bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('pos.index') }}" class="text-xs font-bold text-primary hover:underline">&larr; Transaksi Baru</a>

        <div class="flex flex-wrap items-center gap-2">
            <label for="paper-selector" class="text-xs font-bold text-slate-600">Kertas:</label>
            <select id="paper-selector" onchange="applyReceiptPaper(this.value)" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white font-semibold">
                <option value="thermal_58" {{ $defaultPaper === 'thermal_58' ? 'selected' : '' }}>Thermal 58mm</option>
                <option value="thermal_76" {{ $defaultPaper === 'thermal_76' ? 'selected' : '' }}>Thermal / Dot Matrix 76mm</option>
                <option value="thermal_80" {{ $defaultPaper === 'thermal_80' ? 'selected' : '' }}>Thermal 80mm</option>
                <option value="a5" {{ $defaultPaper === 'a5' ? 'selected' : '' }}>Kertas A5 (148mm)</option>
            </select>
            <button type="button" onclick="window.print()" class="btn-primary px-4 py-1.5 rounded-lg text-xs font-bold shadow-sm">
                Cetak Nota
            </button>
        </div>
    </div>

    <!-- Area Kertas Nota -->
    <div id="receipt-paper" class="rounded-xl border border-slate-300 shadow-sm">
        <div class="text-center">
            <div class="font-bold uppercase tracking-tight receipt-title">{{ $appSetting->pharmacy_name }}</div>
            <?php if ($appSetting->address): ?>
                <div class="receipt-meta">{{ $appSetting->address }}</div>
            <?php endif; ?>
            <?php if ($appSetting->phone): ?>
                <div class="receipt-meta">Telp: {{ $appSetting->phone }}</div>
            <?php endif; ?>
        </div>

        <div class="receipt-divider"></div>

        <div class="space-y-0.5 receipt-meta">
            <div class="flex justify-between gap-2">
                <span>No. Nota</span>
                <strong class="text-right">{{ $sale->invoice_number }}</strong>
            </div>
            <div class="flex justify-between gap-2">
                <span>Tanggal</span>
                <span class="text-right">{{ $sale->sale_date->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span>Pasien</span>
                <span class="text-right">{{ $sale->patient->name ?? 'Pasien Umum' }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span>Kategori</span>
                <strong class="text-right">
                    {{ $sale->patient_type }}<?= $sale->patient_type === 'Pasien Klinik' ? ' (' . strtoupper($sale->clinic_prescription_type ?? 'umum') . ')' : '' ?>
                </strong>
            </div>
            <div class="flex justify-between gap-2">
                <span>Status</span>
                <strong class="text-right">
                    <?php if ($sale->billing_target === 'bpjs_prb'): ?>
                        KLAIM BPJS (PRB)
                    <?php elseif ($sale->billing_target === 'klinik_jkn'): ?>
                        TAGIHAN KLINIK (JKN)
                    <?php else: ?>
                        TUNAI / LUNAS
                    <?php endif; ?>
                </strong>
            </div>
        </div>

        <div class="receipt-divider"></div>

        <div class="space-y-2">
            <?php foreach ($sale->items as $item): ?>
            <div>
                <div class="font-bold leading-snug">{{ $item->drug->name }}</div>
                <div class="receipt-sub">
                    Batch: {{ $item->batch->batch_number ?? '-' }} | ED: {{ $item->batch?->expired_date?->format('d/m/Y') ?? '-' }}
                </div>
                <div class="flex justify-between">
                    <span>{{ $item->qty }} {{ $item->drug->unit }} x {{ number_format($item->sell_price, 0, ',', '.') }}</span>
                    <span class="font-bold">{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="receipt-divider"></div>

        <div class="space-y-1">
            <div class="flex justify-between font-bold receipt-total">
                <span>TOTAL</span>
                <span>{{ $appSetting->currency_symbol }} {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
            </div>
            <?php if ($sale->billing_target === 'cash'): ?>
                <div class="flex justify-between">
                    <span>TUNAI</span>
                    <span>{{ $appSetting->currency_symbol }} {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>KEMBALI</span>
                    <span>{{ $appSetting->currency_symbol }} {{ number_format($sale->change_amount, 0, ',', '.') }}</span>
                </div>
            <?php else: ?>
                <div class="text-center font-bold receipt-sub pt-1">
                    DITAGIHKAN BULANAN ({{ $sale->billed_month }})
                </div>
            <?php endif; ?>
        </div>

        <?php if ($sale->notes): ?>
            <div class="receipt-divider"></div>
            <div class="receipt-sub">
                <strong>Catatan:</strong> {{ $sale->notes }}
            </div>
        <?php endif; ?>

        <div class="receipt-divider"></div>
        <div class="text-center receipt-sub">
            Semoga Lekas Sembuh &bull; Terima Kasih
        </div>
    </div>
</div>

<script>
const paperConfigs = {
    thermal_58: {
        pageSize: '58mm auto',
        width: '58mm',
        padding: '3mm 2.5mm',
        fontSize: '10px',
        titleSize: '12px',
        totalSize: '12px',
        subSize: '9px'
    },
    thermal_76: {
        pageSize: '76mm auto',
        width: '76mm',
        padding: '4mm 3.5mm',
        fontSize: '11px',
        titleSize: '13px',
        totalSize: '13px',
        subSize: '10px'
    },
    thermal_80: {
        pageSize: '80mm auto',
        width: '80mm',
        padding: '4mm 4mm',
        fontSize: '12px',
        titleSize: '14px',
        totalSize: '14px',
        subSize: '10.5px'
    },
    a5: {
        pageSize: 'A5 portrait',
        width: '148mm',
        padding: '10mm 10mm',
        fontSize: '13px',
        titleSize: '16px',
        totalSize: '15px',
        subSize: '11px'
    }
};

function applyReceiptPaper(key) {
    const cfg = paperConfigs[key] || paperConfigs.thermal_58;
    const styleEl = document.getElementById('dynamic-receipt-style');
    styleEl.innerHTML = `
        @page {
            size: ${cfg.pageSize};
            margin: 0;
        }
        #receipt-paper {
            width: ${cfg.width};
            padding: ${cfg.padding};
            font-size: ${cfg.fontSize};
            line-height: 1.35;
        }
        #receipt-paper .receipt-title {
            font-size: ${cfg.titleSize};
        }
        #receipt-paper .receipt-total {
            font-size: ${cfg.totalSize};
        }
        #receipt-paper .receipt-sub {
            font-size: ${cfg.subSize};
        }
        @media print {
            #receipt-paper {
                width: ${cfg.width} !important;
                padding: ${cfg.padding} !important;
            }
        }
    `;
}

applyReceiptPaper('{{ $defaultPaper }}');
</script>
@endsection
