<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        $headers = [
            'stock_channel', 'name', 'barcode', 'category', 'unit',
            'supplier_name', 'buy_price', 'sell_price',
            'batch_number', 'expired_date', 'stock_qty',
        ];

        $samples = [
            ['general', 'Paracetamol 500 mg Tablet', '8991234560011', 'Obat Bebas', 'Strip', 'PT Kimia Farma Trading', 3200, 5000, 'B2601A', '2028-06-30', 120],
            ['prb', 'Amlodipine 5 mg Tablet (PRB)', '8991234560042', 'Obat Keras', 'Tablet', 'PT Bina San Prima', 180, 300, 'PRB-AML01', '2028-09-30', 1000],
        ];

        return response()->streamDownload(function () use ($headers, $samples) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM agar rapi di Excel
            fputcsv($out, $headers);
            foreach ($samples as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'Template_Import_Daftar_Obat_Maranatha_POS.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'file'           => 'required|file|mimes:xlsx,csv,txt|max:10240',
            'duplicate_mode' => 'required|in:update,skip',
        ]);

        $file = $request->file('file');
        $ext  = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        try {
            $rows = ($ext === 'xlsx') ? $this->parseXlsx($path) : $this->parseCsv($path);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Gagal membaca file: ' . $e->getMessage()]);
        }

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File kosong atau hanya berisi baris header.']);
        }

        $headerRow = array_map(fn($h) => strtolower(trim((string) $h)), array_shift($rows));
        $colIndex  = array_flip($headerRow);

        if (!isset($colIndex['name']) || !isset($colIndex['sell_price'])) {
            return back()->withErrors([
                'file' => 'Header wajib tidak ditemukan. Pastikan baris pertama menggunakan kolom: stock_channel, name, category, unit, sell_price.',
            ]);
        }

        $drugCols  = Schema::getColumnListing('drugs');
        $batchCols = Schema::hasTable('drug_batches') ? Schema::getColumnListing('drug_batches') : [];
        $hasSupTbl = Schema::hasTable('suppliers');

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $batchesAdded = 0;
        $rowErrors = [];

        $now = now();

        foreach ($rows as $idx => $r) {
            $lineNo = $idx + 2;

            $get = function (string $key, string $default = '') use ($r, $colIndex): string {
                if (!isset($colIndex[$key])) {
                    return $default;
                }
                return trim((string) ($r[$colIndex[$key]] ?? $default));
            };

            $name = $get('name');
            if ($name === '') {
                continue; // Lewati baris kosong
            }

            try {
                $channel = strtolower($get('stock_channel', 'general'));
                if (!in_array($channel, ['general', 'prb'], true)) {
                    $channel = 'general';
                }

                $barcode      = $get('barcode');
                $category     = $get('category', 'Umum') ?: 'Umum';
                $unit         = $get('unit', 'Pcs') ?: 'Pcs';
                $supplierName = $get('supplier_name');
                $buyPrice     = $this->parseNumber($get('buy_price', '0'));
                $sellPrice    = $this->parseNumber($get('sell_price', '0'));
                $batchNumber  = $get('batch_number');
                $expiredDate  = $this->parseDate($get('expired_date'));
                $stockQty     = (int) round($this->parseNumber($get('stock_qty', '0')));

                if ($sellPrice <= 0) {
                    throw new \RuntimeException('Harga jual (sell_price) harus lebih dari 0.');
                }

                // Resolusi distributor jika diisi
                $supplierId = null;
                if ($hasSupTbl && $supplierName !== '') {
                    $sup = DB::table('suppliers')->whereRaw('LOWER(name) = ?', [mb_strtolower($supplierName)])->first();
                    if ($sup) {
                        $supplierId = $sup->id;
                    } else {
                        $supData = ['name' => $supplierName];
                        if (Schema::hasColumn('suppliers', 'created_at')) $supData['created_at'] = $now;
                        if (Schema::hasColumn('suppliers', 'updated_at')) $supData['updated_at'] = $now;
                        $supplierId = DB::table('suppliers')->insertGetId($supData);
                    }
                }

                // Cek duplikat berdasarkan barcode (jika diisi) atau nama + jalur stok
                $existing = null;
                if ($barcode !== '' && in_array('barcode', $drugCols, true)) {
                    $existing = DB::table('drugs')
                        ->where('barcode', $barcode)
                        ->where('stock_channel', $channel)
                        ->first();
                }
                if (!$existing) {
                    $existing = DB::table('drugs')
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->where('stock_channel', $channel)
                        ->first();
                }

                $payload = [
                    'stock_channel' => $channel,
                    'name'          => $name,
                    'barcode'       => $barcode !== '' ? $barcode : null,
                    'category'      => $category,
                    'unit'          => $unit,
                    'supplier_id'   => $supplierId,
                    'buy_price'     => $buyPrice,
                    'sell_price'    => $sellPrice,
                ];
                // Filter hanya kolom yang benar-benar ada di tabel drugs
                $payload = array_intersect_key($payload, array_flip($drugCols));

                $drugId = null;
                if ($existing) {
                    if ($validated['duplicate_mode'] === 'skip') {
                        $skipped++;
                        continue;
                    }
                    if (in_array('updated_at', $drugCols, true)) {
                        $payload['updated_at'] = $now;
                    }
                    DB::table('drugs')->where('id', $existing->id)->update($payload);
                    $drugId = $existing->id;
                    $updated++;
                } else {
                    if (in_array('created_at', $drugCols, true)) $payload['created_at'] = $now;
                    if (in_array('updated_at', $drugCols, true)) $payload['updated_at'] = $now;
                    $drugId = DB::table('drugs')->insertGetId($payload);
                    $created++;
                }

                // Tambahkan batch stok awal bila stock_qty > 0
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
        // Tangani format ribuan Indonesia (mis. 5.000) vs desimal (5000.50)
        if (substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        } elseif (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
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

    private function parseCsv(string $path): array
    {
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $rows = [];
        $handle = fopen($path, 'r');
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (!empty($data)) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
            }
            $rows[] = $data;
        }
        fclose($handle);
        return $rows;
    }

    private function parseXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('File .xlsx tidak valid atau rusak.');
        }

        $sharedStrings = [];
        if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($ssXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('Sheet pertama (sheet1.xml) tidak ditemukan di dalam file .xlsx.');
        }

        $xml = simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            $maxCol  = 0;
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                preg_match('/^([A-Z]+)/', $ref, $m);
                $colIdx = $this->colLettersToIndex($m[1] ?? 'A');
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) $cell['t'];
                $val  = '';
                if ($type === 's') {
                    $sIdx = (int) $cell->v;
                    $val  = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowData[$colIdx] = $val;
            }

            $normalized = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $normalized[] = $rowData[$i] ?? '';
            }
            $rows[] = $normalized;
        }

        return $rows;
    }

    private function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $len   = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }
}
