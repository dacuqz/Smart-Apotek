<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DrugImportController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        if (strtolower((string) ($request->user()->role ?? '')) !== 'admin') {
            abort(403, 'Hanya akun Administrator yang dapat mengakses fitur import database obat.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $stats = [
            'total_all'     => Schema::hasTable('drugs') ? DB::table('drugs')->count() : 0,
            'total_general' => Schema::hasTable('drugs') ? DB::table('drugs')->where('stock_channel', 'general')->count() : 0,
            'total_prb'     => Schema::hasTable('drugs') ? DB::table('drugs')->where('stock_channel', 'prb')->count() : 0,
            'total_stock'   => Schema::hasTable('drug_batches') ? (int) DB::table('drug_batches')->sum('stock_qty') : 0,
        ];

        return view('drug-import', compact('stats'));
    }

    public function downloadTemplate(Request $request)
    {
        $this->ensureAdmin($request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Obat');

        $headers = [
            'Nama', 'Sediaan', 'Golongan', 'Maker', 'Kategori',
            'Satuan', 'HargaBeli', 'HargaJual', 'SuplierNama', 'Jalur',
        ];

        $samples = [
            ['Amlodipine 10 mg', 'Tablet', 'Obat Keras', 'Kimia Farma', 'Antihipertensi', 'Strip', 1066, 2000, '', 'Umum'],
            ['Amlodipine 10 mg', 'Tablet', 'Obat Keras', 'Mega', 'Antihipertensi', 'Strip', 1022, 3000, '', 'Umum'],
            ['Actifed Hijau', 'Sirup', 'Prekursor', '', 'Dekongestan & Obat Flu-Batuk', 'BTL', 58164, 65000, 'Tri Anugerah Sejahtera', 'Umum'],
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($samples, null, 'A2');

        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4F72']],
        ]);
        $sheet->getStyle('G2:H100')->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Template_Database_Obat.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'file'           => 'required|file|mimes:xlsx,xls,csv,txt|max:20480',
            'duplicate_mode' => 'required|in:update,skip',
        ]);

        set_time_limit(300);
        ini_set('memory_limit', '512M');

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getSheetByName('Data Obat') ?? $spreadsheet->getSheet(0);
            $rows = $sheet->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Gagal membaca file: ' . $e->getMessage()]);
        }

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File kosong atau hanya berisi baris header.']);
        }

        $headerRow = array_map(fn ($h) => strtolower(preg_replace('/[\s_-]+/', '', trim((string) $h))), array_shift($rows));
        $colIndex  = array_flip($headerRow);

        $pick = function (array $r, array $keys, string $default = '') use ($colIndex): string {
            foreach ($keys as $k) {
                if (isset($colIndex[$k])) {
                    $val = trim((string) ($r[$colIndex[$k]] ?? ''));
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
            return $default;
        };

        if (!isset($colIndex['nama']) && !isset($colIndex['name'])) {
            return back()->withErrors([
                'file' => 'Header wajib tidak ditemukan. Pastikan baris pertama menggunakan format: Nama, Sediaan, Golongan, Maker, Kategori, Satuan, HargaBeli, HargaJual, SuplierNama, Jalur.',
            ]);
        }

        $drugCols   = Schema::getColumnListing('drugs');
        $batchCols  = Schema::hasTable('drug_batches') ? Schema::getColumnListing('drug_batches') : [];
        $hasSupTbl  = Schema::hasTable('suppliers');
        $hasMakerTb = Schema::hasTable('drug_makers');
        $hasCatTb   = Schema::hasTable('drug_categories');
        $hasUnitTb  = Schema::hasTable('drug_units');

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $batchesAdded = 0;
        $rowErrors = [];
        $now = now();

        foreach ($rows as $idx => $r) {
            $lineNo = $idx + 2;
            $name = preg_replace('/\s+/u', ' ', $pick($r, ['nama', 'name']));
            if ($name === '') {
                continue;
            }

            try {
                $sediaan      = preg_replace('/\s+/u', ' ', $pick($r, ['sediaan', 'dosageform']));
                $golongan     = preg_replace('/\s+/u', ' ', $pick($r, ['golongan', 'drugclass']));
                $maker        = preg_replace('/\s+/u', ' ', $pick($r, ['maker', 'pabrikan', 'manufacturer']));
                $category     = preg_replace('/\s+/u', ' ', $pick($r, ['kategori', 'category'], 'Umum')) ?: 'Umum';
                $rawUnit      = preg_replace('/\s+/u', ' ', $pick($r, ['satuan', 'unit'], 'Strip')) ?: 'Strip';
                $unit         = strtolower($rawUnit) === 'strip' ? 'Strip' : $rawUnit;
                $buyPrice     = $this->parseNumber($pick($r, ['hargabeli', 'buyprice'], '0'));
                $sellPrice    = $this->parseNumber($pick($r, ['hargajual', 'sellprice'], '0'));
                $supplierName = preg_replace('/\s+/u', ' ', $pick($r, ['supliernama', 'suppliername', 'distributor', 'suplier']));
                $jalurRaw     = strtolower($pick($r, ['jalur', 'stockchannel'], 'general'));
                $channel      = (str_contains($jalurRaw, 'prb') || str_contains($jalurRaw, 'bpjs')) ? 'prb' : 'general';
                $barcode      = $pick($r, ['barcode', 'kode']);
                $batchNumber  = $pick($r, ['batchnumber', 'nobatch']);
                $expiredDate  = $this->parseDate($pick($r, ['expireddate', 'ed']));
                $stockQty     = (int) round($this->parseNumber($pick($r, ['stockqty', 'jumlah', 'stok'], '0')));

                if ($hasCatTb && $category !== '') {
                    DB::table('drug_categories')->insertOrIgnore(['name' => $category, 'created_at' => $now, 'updated_at' => $now]);
                }
                if ($hasUnitTb && $unit !== '') {
                    DB::table('drug_units')->insertOrIgnore(['name' => $unit, 'created_at' => $now, 'updated_at' => $now]);
                }
                if (Schema::hasTable('dosage_forms') && $sediaan !== '') {
                    DB::table('dosage_forms')->insertOrIgnore(['name' => $sediaan, 'created_at' => $now, 'updated_at' => $now]);
                }
                if (Schema::hasTable('drug_classes') && $golongan !== '') {
                    DB::table('drug_classes')->insertOrIgnore(['name' => $golongan, 'created_at' => $now, 'updated_at' => $now]);
                }
                if ($hasMakerTb && $maker !== '') {
                    DB::table('drug_makers')->insertOrIgnore(['name' => $maker, 'created_at' => $now, 'updated_at' => $now]);
                }

                $supplierId = null;
                if ($hasSupTbl && $supplierName !== '') {
                    $sup = DB::table('suppliers')->where('name', $supplierName)->first();
                    if ($sup) {
                        $supplierId = $sup->id;
                    } else {
                        $supplierId = DB::table('suppliers')->insertGetId([
                            'name'       => $supplierName,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                // Cocokkan duplikat berdasarkan barcode (jika diisi), atau (nama + maker + jalur + satuan)
                // sehingga obat dengan nama & dosis sama namun maker berbeda tetap menjadi item terpisah.
                $existing = null;
                if ($barcode !== '') {
                    $existing = DB::table('drugs')->where('barcode', $barcode)->first();
                }
                if (!$existing) {
                    $q = DB::table('drugs')
                        ->where('name', $name)
                        ->where('stock_channel', $channel)
                        ->where('unit', $unit);
                    if ($maker !== '') {
                        $q->where('maker', $maker);
                    } else {
                        $q->where(fn ($sq) => $sq->whereNull('maker')->orWhere('maker', ''));
                    }
                    $existing = $q->first();
                }

                $payload = [
                    'stock_channel'    => $channel,
                    'name'             => $name,
                    'dosage_form'      => $sediaan !== '' ? $sediaan : null,
                    'drug_class'       => $golongan !== '' ? $golongan : null,
                    'maker'            => $maker !== '' ? $maker : null,
                    'category'         => $category,
                    'unit'             => $unit,
                    'buy_price'        => $buyPrice,
                    'sell_price'       => $sellPrice,
                    'supplier_id'      => $supplierId,
                    'updated_at'       => $now,
                ];
                if ($barcode !== '') {
                    $payload['barcode'] = $barcode;
                }
                $payload = array_intersect_key($payload, array_flip($drugCols));

                if ($existing) {
                    if ($validated['duplicate_mode'] === 'skip') {
                        $skipped++;
                        continue;
                    }
                    DB::table('drugs')->where('id', $existing->id)->update($payload);
                    $drugId = $existing->id;
                    $updated++;
                } else {
                    if (empty($payload['barcode'])) {
                        $prefix = $channel === 'prb' ? 'PRB-' : 'OBT-';
                        $payload['barcode'] = $prefix . strtoupper(Str::random(6));
                    }
                    $payload['min_buffer_stock'] = 10;
                    $payload['created_at'] = $now;
                    $drugId = DB::table('drugs')->insertGetId($payload);
                    $created++;
                }

                if ($stockQty > 0 && !empty($batchCols) && $drugId) {
                    $batchPayload = [
                        'drug_id'      => $drugId,
                        'batch_number' => $batchNumber !== '' ? $batchNumber : ('INIT-' . date('Ymd')),
                        'expired_date' => $expiredDate ?: date('Y-m-d', strtotime('+2 years')),
                        'stock_qty'    => $stockQty,
                        'buy_price'    => $buyPrice,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                    $batchPayload = array_intersect_key($batchPayload, array_flip($batchCols));
                    DB::table('drug_batches')->insert($batchPayload);
                    $batchesAdded++;
                }
            } catch (\Throwable $e) {
                $rowErrors[] = "Baris {$lineNo} ({$name}): " . $e->getMessage();
            }
        }

        $summary = "Import selesai: {$created} obat baru ditambahkan, {$updated} diperbarui, {$batchesAdded} batch stok masuk, {$skipped} duplikat dilewati.";

        return redirect()
            ->route('drugs.import.index')
            ->with('status', $summary)
            ->with('row_errors', $rowErrors);
    }

    private function parseNumber(string $val): float
    {
        $clean = preg_replace('/[^0-9.,-]/', '', $val);
        if ($clean === '' || $clean === null) {
            return 0.0;
        }
        if (substr_count($clean, ',') > 1) {
            $clean = str_replace(',', '', $clean);
        } elseif (substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        } elseif (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
            $clean = str_replace(',', '', $clean);
        } elseif (preg_match('/,\d{3}$/', $clean)) {
            $clean = str_replace(',', '', $clean);
        } elseif (strpos($clean, ',') !== false) {
            $clean = str_replace(',', '.', $clean);
        }
        return (float) $clean;
    }

    private function parseDate(string $val): ?string
    {
        if ($val === '') {
            return null;
        }
        if (is_numeric($val)) {
            $serial = (float) $val;
            if ($serial > 20000 && $serial < 80000) {
                return gmdate('Y-m-d', (int) round(($serial - 25569) * 86400));
            }
        }
        $ts = strtotime($val);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}
