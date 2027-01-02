<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\StockChannelTransfer;
use App\Models\DrugCategory;
use App\Models\DrugClass;
use App\Models\DosageForm;
use App\Models\DrugMaker;
use App\Models\DrugPriceHistory;
use App\Models\DrugPriceTier;
use App\Models\DrugUnit;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DrugController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $channel = $request->query('channel');
        $categoryFilter = $request->query('category');
        $supplierFilter = $request->query('supplier_id');
        $makerFilter = $request->query('maker');
        $classFilter = $request->query('drug_class');
        $formFilter = $request->query('dosage_form');

        $drugs = Drug::with([
            'supplier',
            'priceTiers',
            'batches' => fn($q) => $q->orderBy('expired_date', 'asc'),
            'priceHistories.user',
        ])
        ->when($channel, fn($q) => $q->where('stock_channel', $channel))
        ->when($categoryFilter, fn($q) => $q->where('category', $categoryFilter))
        ->when($classFilter, fn($q) => $q->where('drug_class', $classFilter))
        ->when($formFilter, fn($q) => $q->where('dosage_form', $formFilter))
        ->when($makerFilter, function ($q) use ($makerFilter) {
            if ($makerFilter === 'none') {
                $q->where(fn($sq) => $sq->whereNull('maker')->orWhere('maker', ''));
            } else {
                $q->where('maker', $makerFilter);
            }
        })
        ->when($supplierFilter, function ($q) use ($supplierFilter) {
            if ($supplierFilter === 'none') {
                $q->whereNull('supplier_id');
            } else {
                $q->where('supplier_id', $supplierFilter);
            }
        })
        ->when($search, function ($q) use ($search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('maker', 'like', "%{$search}%")
                    ->orWhere('dosage_form', 'like', "%{$search}%")
                    ->orWhere('drug_class', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        })
        ->orderBy('name', 'asc')
        ->paginate(50)
        ->withQueryString();

        $units = DrugUnit::orderBy('name', 'asc')->get();
        $categories = DrugCategory::orderBy('name', 'asc')->get();
        $suppliers = Supplier::orderBy('name', 'asc')->get();
        $makers = DrugMaker::orderBy('name', 'asc')->get();
        $drugClasses = DrugClass::orderBy('name', 'asc')->get();
        $dosageForms = DosageForm::orderBy('name', 'asc')->get();

        return view('drugs.index', compact('drugs', 'units', 'categories', 'suppliers', 'makers', 'drugClasses', 'dosageForms', 'search', 'channel', 'categoryFilter', 'supplierFilter', 'makerFilter', 'classFilter', 'formFilter'));
    }

    private function cleanText(?string $value): string
    {
        $str = (string) ($value ?? '');
        $str = preg_replace('/[\x{00A0}\s]+/u', ' ', $str);
        return trim($str ?? '');
    }

    public function storeTier(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'label'   => 'required|string|max:60',
            'min_qty' => 'required|integer|min:2',
            'price'   => 'required|numeric|min:0',
        ]);

        DrugPriceTier::updateOrCreate(
            [
                'drug_id' => $drug->id,
                'min_qty' => (int) $validated['min_qty'],
            ],
            [
                'label' => $this->cleanText($validated['label']),
                'price' => (float) $validated['price'],
            ]
        );

        return back()->with('success', "Tingkat harga \"{$validated['label']}\" untuk {$drug->name} berhasil disimpan.");
    }

    public function destroyTier(DrugPriceTier $drugPriceTier)
    {
        $drugPriceTier->delete();
        return back()->with('success', 'Tingkat harga berhasil dihapus.');
    }

    private function parseImportNumber($val): float
    {
        $clean = preg_replace('/[^0-9.,-]/', '', (string) ($val ?? '0'));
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

    public function import(Request $request)
    {
        $request->validate([
            'excel_file'           => 'required|file|mimes:xls,xlsx,csv,txt|max:20480',
            'stock_channel'        => 'required|in:general,prb',
            'import_initial_stock' => 'nullable|boolean',
        ]);

        set_time_limit(300);
        ini_set('memory_limit', '512M');

        $defaultChannel = $request->input('stock_channel', 'general');
        $importStock = $request->boolean('import_initial_stock');

        try {
            $spreadsheet = IOFactory::load($request->file('excel_file')->getRealPath());
            $sheet = $spreadsheet->getSheetByName('Data Obat') ?? $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        if (count($rows) < 1) {
            return back()->with('error', 'File kosong atau tidak memiliki baris data.');
        }

        $headers = array_map(fn($h) => strtolower(preg_replace('/[\s_-]+/', '', $this->cleanText((string) $h))), $rows[0]);
        $hasHeaderRow = in_array('nama', $headers, true)
            || in_array('name', $headers, true)
            || in_array('kode', $headers, true)
            || in_array('kategori', $headers, true);

        $findCol = function (array $candidates) use ($headers) {
            foreach ($candidates as $c) {
                $idx = array_search($c, $headers, true);
                if ($idx !== false) {
                    return $idx;
                }
            }
            return false;
        };

        if ($hasHeaderRow) {
            $colKode      = $findCol(['kode', 'barcode']);
            $colNama      = $findCol(['nama', 'name']);
            $colSediaan   = $findCol(['sediaan', 'dosageform']);
            $colGolongan  = $findCol(['golongan', 'drugclass']);
            $colMaker     = $findCol(['maker', 'pabrikan', 'manufacturer']);
            $colKategori  = $findCol(['kategori', 'category']);
            $colSatuan    = $findCol(['satuan', 'unit']);
            $colBeli      = $findCol(['hargabeli', 'buyprice']);
            $colJual      = $findCol(['hargajual', 'sellprice']);
            $colJumlah    = $findCol(['jumlah', 'stockqty', 'stok']);
            $colSupplier  = $findCol(['supliernama', 'suppliername', 'distributor', 'suplier']);
            $colJalur     = $findCol(['jalur', 'stockchannel']);
            $colStokMin   = $findCol(['stokmin', 'minbufferstock']);
            $colExpired   = $findCol(['expired', 'expireddate', 'ed']);
            $startIndex   = 1;
        } else {
            $colKode = false;
            $colNama = 0;
            $colSediaan = false;
            $colGolongan = false;
            $colMaker = false;
            $colKategori = 1;
            $colSatuan = 2;
            $colBeli = 3;
            $colJual = 4;
            $colSupplier = 5;
            $colJalur = false;
            $colJumlah = false;
            $colStokMin = false;
            $colExpired = false;
            $startIndex = 0;
        }

        $created = 0;
        $updated = 0;
        $prbCount = 0;
        $generalCount = 0;

        DB::transaction(function () use (
            $rows, $startIndex, $defaultChannel, $importStock,
            $colKode, $colNama, $colSediaan, $colGolongan, $colMaker,
            $colKategori, $colSatuan, $colBeli, $colJual,
            $colJumlah, $colSupplier, $colJalur, $colStokMin, $colExpired,
            &$created, &$updated, &$prbCount, &$generalCount
        ) {
            $now = now();

            $categoryCache = [];
            foreach (DrugCategory::pluck('name') as $c) {
                $categoryCache[mb_strtolower($c)] = $c;
            }

            $unitCache = [];
            foreach (DrugUnit::pluck('name') as $u) {
                $unitCache[mb_strtolower($u)] = $u;
            }

            $makerCache = [];
            foreach (DrugMaker::pluck('name') as $m) {
                $makerCache[mb_strtolower($m)] = $m;
            }

            $supplierCache = [];
            foreach (Supplier::select('id', 'name')->get() as $s) {
                $supplierCache[mb_strtolower($s->name)] = $s->id;
            }

            for ($i = $startIndex; $i < count($rows); $i++) {
                $r = $rows[$i];
                $name = $colNama !== false ? $this->cleanText((string) ($r[$colNama] ?? '')) : '';
                if ($name === '') {
                    continue;
                }

                // Tentukan jalur stok: prioritaskan kolom Jalur di Excel jika diisi
                $rowChannel = $defaultChannel;
                if ($colJalur !== false) {
                    $jalurRaw = mb_strtolower($this->cleanText((string) ($r[$colJalur] ?? '')));
                    if ($jalurRaw !== '') {
                        $rowChannel = (str_contains($jalurRaw, 'prb') || str_contains($jalurRaw, 'bpjs')) ? 'prb' : 'general';
                    }
                }
                if ($rowChannel === 'prb') {
                    $prbCount++;
                } else {
                    $generalCount++;
                }

                $barcode      = $colKode !== false ? $this->cleanText((string) ($r[$colKode] ?? '')) : '';
                $sediaan      = $colSediaan !== false ? Str::limit($this->cleanText((string) ($r[$colSediaan] ?? '')), 80, '') : '';
                $golongan     = $colGolongan !== false ? Str::limit($this->cleanText((string) ($r[$colGolongan] ?? '')), 80, '') : '';
                $maker        = $colMaker !== false ? Str::limit($this->cleanText((string) ($r[$colMaker] ?? '')), 120, '') : '';
                $rawCategory  = $colKategori !== false ? $this->cleanText((string) ($r[$colKategori] ?? '')) : '';
                $category     = Str::limit($rawCategory !== '' ? $rawCategory : 'Umum', 80, '');
                $rawUnit      = $colSatuan !== false ? $this->cleanText((string) ($r[$colSatuan] ?? '')) : '';
                $unit         = Str::limit($rawUnit !== '' ? (mb_strtolower($rawUnit) === 'strip' ? 'Strip' : $rawUnit) : 'Pcs', 50, '');
                $buyPrice     = $colBeli !== false ? $this->parseImportNumber($r[$colBeli] ?? 0) : 0;
                $sellPrice    = $colJual !== false ? $this->parseImportNumber($r[$colJual] ?? 0) : 0;
                $minStock     = $colStokMin !== false ? max(0, (int) ($r[$colStokMin] ?? 0)) : 10;
                $supplierName = $colSupplier !== false ? $this->cleanText((string) ($r[$colSupplier] ?? '')) : '';

                $catKey = mb_strtolower($category);
                if (!isset($categoryCache[$catKey])) {
                    DB::table('drug_categories')->insertOrIgnore(['name' => $category, 'created_at' => $now, 'updated_at' => $now]);
                    $categoryCache[$catKey] = $category;
                } else {
                    $category = $categoryCache[$catKey];
                }

                $unitKey = mb_strtolower($unit);
                if (!isset($unitCache[$unitKey])) {
                    DB::table('drug_units')->insertOrIgnore(['name' => $unit, 'created_at' => $now, 'updated_at' => $now]);
                    $unitCache[$unitKey] = $unit;
                } else {
                    $unit = $unitCache[$unitKey];
                }

                if ($sediaan !== '') {
                    DB::table('dosage_forms')->insertOrIgnore(['name' => $sediaan, 'created_at' => $now, 'updated_at' => $now]);
                }
                if ($golongan !== '') {
                    DB::table('drug_classes')->insertOrIgnore(['name' => $golongan, 'created_at' => $now, 'updated_at' => $now]);
                }
                if ($maker !== '') {
                    $makerKey = mb_strtolower($maker);
                    if (!isset($makerCache[$makerKey])) {
                        DB::table('drug_makers')->insertOrIgnore(['name' => $maker, 'created_at' => $now, 'updated_at' => $now]);
                        $makerCache[$makerKey] = $maker;
                    } else {
                        $maker = $makerCache[$makerKey];
                    }
                }

                $supplierId = null;
                if ($supplierName !== '') {
                    $supKey = mb_strtolower($supplierName);
                    if (!isset($supplierCache[$supKey])) {
                        $sup = Supplier::create(['name' => $supplierName]);
                        $supplierCache[$supKey] = $sup->id;
                    }
                    $supplierId = $supplierCache[$supKey];
                }

                if ($barcode !== '') {
                    $existing = Drug::where('barcode', $barcode)->first();
                } else {
                    $q = Drug::where('name', $name)
                        ->where('stock_channel', $rowChannel)
                        ->where('unit', $unit);
                    if ($maker !== '') {
                        $q->where('maker', $maker);
                    } else {
                        $q->where(fn($sq) => $sq->whereNull('maker')->orWhere('maker', ''));
                    }
                    $existing = $q->first();
                }

                if ($existing) {
                    $existing->update([
                        'stock_channel'    => $rowChannel,
                        'category'         => $category,
                        'name'             => $name,
                        'dosage_form'      => $sediaan !== '' ? $sediaan : $existing->dosage_form,
                        'drug_class'       => $golongan !== '' ? $golongan : $existing->drug_class,
                        'maker'            => $maker !== '' ? $maker : $existing->maker,
                        'unit'             => $unit,
                        'buy_price'        => $buyPrice,
                        'sell_price'       => $sellPrice,
                        'min_buffer_stock' => $minStock > 0 ? $minStock : $existing->min_buffer_stock,
                        'supplier_id'      => $supplierId ?? $existing->supplier_id,
                    ]);
                    $drug = $existing;
                    $updated++;
                } else {
                    $prefix = $rowChannel === 'prb' ? 'PRB-' : 'OBT-';
                    $drug = Drug::create([
                        'barcode'          => $barcode !== '' ? $barcode : $prefix . strtoupper(Str::random(6)),
                        'stock_channel'    => $rowChannel,
                        'category'         => $category,
                        'name'             => $name,
                        'dosage_form'      => $sediaan !== '' ? $sediaan : null,
                        'drug_class'       => $golongan !== '' ? $golongan : null,
                        'maker'            => $maker !== '' ? $maker : null,
                        'unit'             => $unit,
                        'min_buffer_stock' => $minStock > 0 ? $minStock : 10,
                        'buy_price'        => $buyPrice,
                        'sell_price'       => $sellPrice,
                        'supplier_id'      => $supplierId,
                    ]);
                    $created++;
                }

                if ($importStock && $colJumlah !== false) {
                    $qty = (int) round($this->parseImportNumber($r[$colJumlah] ?? 0));
                    if ($qty > 0 && !$drug->batches()->where('batch_number', 'STOK-AWAL')->exists()) {
                        $edRaw = $colExpired !== false ? $this->cleanText((string) ($r[$colExpired] ?? '')) : '';
                        $edDate = now()->addYears(2)->toDateString();
                        if ($edRaw !== '' && !str_starts_with($edRaw, '9999')) {
                            $ts = strtotime($edRaw);
                            if ($ts !== false) {
                                $edDate = date('Y-m-d', $ts);
                            }
                        }

                        DrugBatch::create([
                            'drug_id'      => $drug->id,
                            'batch_number' => 'STOK-AWAL',
                            'expired_date' => $edDate,
                            'stock_qty'    => $qty,
                            'buy_price'    => $buyPrice,
                        ]);
                    }
                }
            }
        });

        return back()->with('success', "Import selesai: {$created} obat baru ditambahkan, {$updated} diperbarui (Umum: {$generalCount}, PRB: {$prbCount}).");
    }

    public function store(Request $request)
    {
        $validated =$request->validate([
            'category'         => 'required|string|max:80',
            'stock_channel'    => 'required|in:general,prb',
            'barcode'          => 'nullable|string|max:100|unique:drugs,barcode',
            'name'             => 'required|string|max:255',
            'dosage_form'      => 'nullable|string|max:80',
            'drug_class'       => 'nullable|string|max:80',
            'maker'            => 'nullable|string|max:120',
            'unit'             => 'required|string|max:50',
            'min_buffer_stock' => 'required|integer|min:0',
            'buy_price'        => 'nullable|numeric|min:0',
            'sell_price'       => 'required|numeric|min:0',
            'prb_sell_price'   => 'nullable|numeric|min:0',
            'supplier_id'      => 'nullable|exists:suppliers,id',
        ]);

        $categoryName =$this->cleanText($validated['category']);$unitName = $this->cleanText($validated['unit']);

        DB::table('drug_categories')->insertOrIgnore(['name' => $categoryName, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('drug_units')->insertOrIgnore(['name' => $unitName, 'created_at' => now(), 'updated_at' => now()]);

        $prefix =$validated['stock_channel'] === 'prb' ? 'PRB-' : 'OBT-';

        $drug = Drug::create([
            'category'         => $categoryName,
            'stock_channel'    => $validated['stock_channel'],
            'barcode'          => $validated['barcode'] ?:$prefix . strtoupper(Str::random(6)),
            'name'             => $validated['name'],
            'dosage_form'      => ($df = $this->cleanText($validated['dosage_form'] ?? '')) !== '' ? tap($df, fn($v) => DB::table('dosage_forms')->insertOrIgnore(['name' => $v, 'created_at' => now(), 'updated_at' => now()])) : null,
            'drug_class'       => ($dc = $this->cleanText($validated['drug_class'] ?? '')) !== '' ? tap($dc, fn($v) => DB::table('drug_classes')->insertOrIgnore(['name' => $v, 'created_at' => now(), 'updated_at' => now()])) : null,
            'maker'            => ($mk = $this->cleanText($validated['maker'] ?? '')) !== '' ? tap($mk, fn($m) => DB::table('drug_makers')->insertOrIgnore(['name' => $m, 'created_at' => now(), 'updated_at' => now()])) : null,
            'unit'             => $unitName,
            'min_buffer_stock' => (int) $validated['min_buffer_stock'],
            'buy_price'        => (float) ($validated['buy_price'] ?? 0),
            'sell_price'       => (float)$validated['sell_price'],
            'prb_sell_price'   => (isset($validated['prb_sell_price']) && $validated['prb_sell_price'] !== '') ? (float) $validated['prb_sell_price'] : null,
            'supplier_id'      => $validated['supplier_id'] ?? null,
        ]);

        DrugPriceHistory::create([
            'drug_id'        => $drug->id,
            'user_id'        => Auth::id(),
            'old_buy_price'  => 0,
            'new_buy_price'  => $drug->buy_price,
            'old_sell_price' => 0,
            'new_sell_price' => $drug->sell_price,
            'reason'         => 'Harga awal (' . ($drug->stock_channel === 'prb' ? 'Jalur PRB' : 'Jalur Umum') . ')',
        ]);

        return back()->with('success', 'Data obat baru berhasil ditambahkan.');
    }

    public function update(Request $request, Drug$drug)
    {
        $validated =$request->validate([
            'category'         => 'required|string|max:80',
            'stock_channel'    => 'required|in:general,prb',
            'barcode'          => 'nullable|string|max:100|unique:drugs,barcode,' . $drug->id,
            'name'             => 'required|string|max:255',
            'dosage_form'      => 'nullable|string|max:80',
            'drug_class'       => 'nullable|string|max:80',
            'maker'            => 'nullable|string|max:120',
            'unit'             => 'required|string|max:50',
            'min_buffer_stock' => 'required|integer|min:0',
            'buy_price'        => 'nullable|numeric|min:0',
            'sell_price'       => 'required|numeric|min:0',
            'prb_sell_price'   => 'nullable|numeric|min:0',
            'supplier_id'      => 'nullable|exists:suppliers,id',
            'price_reason'     => 'nullable|string|max:255',
        ]);

        $categoryName =$this->cleanText($validated['category']);$unitName = $this->cleanText($validated['unit']);

        DB::table('drug_categories')->insertOrIgnore(['name' => $categoryName, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('drug_units')->insertOrIgnore(['name' => $unitName, 'created_at' => now(), 'updated_at' => now()]);

        $oldSell = (float)$drug->sell_price;
        $newSell = (float)$validated['sell_price'];
        $oldBuy = (float)$drug->buy_price;
        $newBuy = isset($validated['buy_price']) ? (float) $validated['buy_price'] :$oldBuy;

        $drug->update([
            'category'         => $categoryName,
            'stock_channel'    => $validated['stock_channel'],
            'barcode'          => $validated['barcode'] ?:$drug->barcode,
            'name'             => $validated['name'],
            'dosage_form'      => ($df = $this->cleanText($validated['dosage_form'] ?? '')) !== '' ? tap($df, fn($v) => DB::table('dosage_forms')->insertOrIgnore(['name' => $v, 'created_at' => now(), 'updated_at' => now()])) : null,
            'drug_class'       => ($dc = $this->cleanText($validated['drug_class'] ?? '')) !== '' ? tap($dc, fn($v) => DB::table('drug_classes')->insertOrIgnore(['name' => $v, 'created_at' => now(), 'updated_at' => now()])) : null,
            'maker'            => ($mk = $this->cleanText($validated['maker'] ?? '')) !== '' ? tap($mk, fn($m) => DB::table('drug_makers')->insertOrIgnore(['name' => $m, 'created_at' => now(), 'updated_at' => now()])) : null,
            'unit'             => $unitName,
            'min_buffer_stock' => (int) $validated['min_buffer_stock'],
            'buy_price'        => $newBuy,
            'sell_price'       => $newSell,
            'prb_sell_price'   => (isset($validated['prb_sell_price']) && $validated['prb_sell_price'] !== '') ? (float) $validated['prb_sell_price'] : null,
            'supplier_id'      => $validated['supplier_id'] ?? null,
        ]);

        if ($oldSell !=$newSell || $oldBuy !=$newBuy) {
            DrugPriceHistory::create([
                'drug_id'        => $drug->id,
                'user_id'        => Auth::id(),
                'old_buy_price'  => $oldBuy,
                'new_buy_price'  => $newBuy,
                'old_sell_price' => $oldSell,
                'new_sell_price' => $newSell,
                'reason'         => $validated['price_reason'] ?: 'Penyesuaian harga jual manual',
            ]);
        }

        return back()->with('success', 'Data & harga obat berhasil diperbarui.');
    }

    public function storeBatch(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'stock_channel' => 'required|in:general,prb',
            'batch_number'  => 'required|string|max:100',
            'expired_date'  => 'required|date',
            'stock_qty'     => 'required|integer|min:1',
            'buy_price'     => 'required|numeric|min:0',
        ]);

        DrugBatch::create([
            'drug_id'       => $drug->id,
            'stock_channel' => $validated['stock_channel'],
            'batch_number'  => $validated['batch_number'],
            'expired_date'  => $validated['expired_date'],
            'stock_qty'     => (int) $validated['stock_qty'],
            'buy_price'     => (float) $validated['buy_price'],
        ]);

        $drug->update(['buy_price' => (float) $validated['buy_price']]);

        $chLabel = $validated['stock_channel'] === 'prb' ? 'PRB' : 'Umum';
        return back()->with('success', "Stok batch baru berhasil ditambahkan ke jalur {$chLabel}.");
    }

    public function transferChannel(Request $request, Drug $drug)
    {
        $validated = $request->validate([
            'source_batch_id' => 'required|exists:drug_batches,id',
            'qty'             => 'required|integer|min:1',
            'reason'          => 'required|string|max:255',
        ]);

        $qty = (int) $validated['qty'];
        $reason = $this->cleanText($validated['reason']);

        try {
            $summary = DB::transaction(function () use ($drug, $validated, $qty, $reason) {
                $source = DrugBatch::where('id', $validated['source_batch_id'])
                    ->where('drug_id', $drug->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($source->stock_qty < $qty) {
                    throw new \RuntimeException("Stok batch {$source->batch_number} tidak mencukupi (tersedia {$source->stock_qty}, diminta {$qty}).");
                }

                $fromChannel = $source->stock_channel === 'prb' ? 'prb' : 'general';
                $toChannel   = $fromChannel === 'prb' ? 'general' : 'prb';

                $source->decrement('stock_qty', $qty);

                $target = DrugBatch::where('drug_id', $drug->id)
                    ->where('stock_channel', $toChannel)
                    ->where('batch_number', $source->batch_number)
                    ->whereDate('expired_date', $source->expired_date)
                    ->lockForUpdate()
                    ->first();

                if ($target) {
                    $target->increment('stock_qty', $qty);
                } else {
                    $target = DrugBatch::create([
                        'drug_id'       => $drug->id,
                        'stock_channel' => $toChannel,
                        'batch_number'  => $source->batch_number,
                        'expired_date'  => $source->expired_date,
                        'buy_price'     => $source->buy_price,
                        'stock_qty'     => $qty,
                    ]);
                }

                StockChannelTransfer::create([
                    'drug_id'         => $drug->id,
                    'source_batch_id' => $source->id,
                    'target_batch_id' => $target->id,
                    'batch_number'    => $source->batch_number,
                    'expired_date'    => $source->expired_date,
                    'from_channel'    => $fromChannel,
                    'to_channel'      => $toChannel,
                    'qty'             => $qty,
                    'reason'          => $reason,
                    'user_id'         => Auth::id(),
                    'transferred_at'  => now(),
                ]);

                $fromLbl = $fromChannel === 'prb' ? 'PRB' : 'Umum';
                $toLbl   = $toChannel === 'prb' ? 'PRB' : 'Umum';
                return "Transfer {$qty} {$drug->unit} {$drug->name} (Batch {$source->batch_number}) dari jalur {$fromLbl} ke {$toLbl} berhasil dicatat.";
            });

            return back()->with('success', $summary);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Drug $drug)
    {
        $drugName = $drug->name;
        try {
            DB::transaction(function () use ($drug) {
                $hasSales = DB::table('sale_items')->where('drug_id', $drug->id)->exists();
                if ($hasSales) {
                    throw new \RuntimeException("Obat \"{$drug->name}\" tidak dapat dihapus karena sudah tercatat pada riwayat transaksi penjualan.");
                }
                $hasPo = DB::table('purchase_order_items')->where('drug_id', $drug->id)->exists();
                if ($hasPo) {
                    throw new \RuntimeException("Obat \"{$drug->name}\" tidak dapat dihapus karena masih tercatat pada dokumen PO / Faktur.");
                }

                DB::table('stock_channel_transfers')->where('drug_id', $drug->id)->delete();
                DB::table('stock_opnames')->where('drug_id', $drug->id)->delete();
                $drug->priceTiers()->delete();
                $drug->priceHistories()->delete();
                $drug->batches()->delete();
                $drug->delete();
            });

            return back()->with('success', "Obat \"{$drugName}\" berhasil dihapus dari Master Obat.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
