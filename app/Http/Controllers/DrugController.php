<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\DrugCategory;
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

        $drugs = Drug::with([
            'supplier',
            'priceTiers',
            'batches' => fn($q) => $q->orderBy('expired_date', 'asc'),
            'priceHistories.user',
        ])
        ->when($channel, fn($q) => $q->where('stock_channel', $channel))
        ->when($categoryFilter, fn($q) => $q->where('category', $categoryFilter))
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
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        })
        ->orderBy('name', 'asc')
        ->paginate(50)
        ->withQueryString();

        $units = DrugUnit::orderBy('name', 'asc')->get();
        $categories = DrugCategory::orderBy('name', 'asc')->get();
        $suppliers = Supplier::orderBy('name', 'asc')->get();

        return view('drugs.index', compact('drugs', 'units', 'categories', 'suppliers', 'search', 'channel', 'categoryFilter', 'supplierFilter'));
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

    public function import(Request $request)
    {
        $request->validate([
            'excel_file'           => 'required|file|mimes:xls,xlsx,csv,txt|max:20480',
            'stock_channel'        => 'required|in:general,prb',
            'import_initial_stock' => 'nullable|boolean',
        ]);

        set_time_limit(300);
        ini_set('memory_limit', '512M');

        $channel = $request->input('stock_channel', 'general');
        $importStock = $request->boolean('import_initial_stock');

        try {
            $spreadsheet = IOFactory::load($request->file('excel_file')->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        if (count($rows) < 1) {
            return back()->with('error', 'File kosong atau tidak memiliki baris data.');
        }

        $headers = array_map(fn($h) => strtolower($this->cleanText((string) $h)), $rows[0]);
        $hasHeaderRow = in_array('nama', $headers, true) || in_array('kode', $headers, true) || in_array('kategori', $headers, true);

        if ($hasHeaderRow) {
            $colKode      = array_search('kode', $headers, true);
            $colNama      = array_search('nama', $headers, true);
            $colKategori  = array_search('kategori', $headers, true);
            $colSatuan    = array_search('satuan', $headers, true);
            $colBeli      = array_search('hargabeli', $headers, true);
            $colJual      = array_search('hargajual', $headers, true);
            $colJumlah    = array_search('jumlah', $headers, true);
            $colSupplier  = array_search('supliernama', $headers, true);
            $colStokMin   = array_search('stokmin', $headers, true);
            $colExpired   = array_search('expired', $headers, true);
            $startIndex   = 1;
        } else {
            $colKode = false;
            $colNama = 0;
            $colKategori = 1;
            $colSatuan = 2;
            $colBeli = 3;
            $colJual = 4;
            $colSupplier = 5;
            $colJumlah = false;
            $colStokMin = false;
            $colExpired = false;
            $startIndex = 0;
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use (
            $rows, $startIndex, $channel, $importStock,
            $colKode,$colNama, $colKategori,$colSatuan, $colBeli,$colJual,
            $colJumlah,$colSupplier, $colStokMin,$colExpired,
            &$created, &$updated
        ) {
            $now = now();

            $categoryCache = [];
            foreach (DrugCategory::pluck('name') as $c) {$categoryCache[mb_strtolower($c)] =$c;
            }

            $unitCache = [];
            foreach (DrugUnit::pluck('name') as $u) {$unitCache[mb_strtolower($u)] =$u;
            }

            $supplierCache = [];
            foreach (Supplier::select('id', 'name')->get() as $s) {$supplierCache[mb_strtolower($s->name)] =$s->id;
            }

            for ($i = $startIndex; $i < count($rows);$i++) {
                $r =$rows[$i];$name = $colNama !== false ? $this->cleanText((string) ($r[$colNama] ?? '')) : '';
                if ($name === '') {
                    continue;
                }

                $barcode = $colKode !== false ? $this->cleanText((string) ($r[$colKode] ?? '')) : '';
                $rawCategory =$colKategori !== false ? $this->cleanText((string) ($r[$colKategori] ?? '')) : '';$category = Str::limit($rawCategory !== '' ?$rawCategory : 'Umum', 80, '');

                $rawUnit =$colSatuan !== false ? $this->cleanText((string) ($r[$colSatuan] ?? '')) : '';$unit = Str::limit($rawUnit !== '' ? ucfirst(mb_strtolower($rawUnit)) : 'Pcs', 50, '');

                $buyPrice =$colBeli !== false ? (float) preg_replace('/[^0-9.\-]/', '', (string) ($r[$colBeli] ?? 0)) : 0;
                $sellPrice =$colJual !== false ? (float) preg_replace('/[^0-9.\-]/', '', (string) ($r[$colJual] ?? 0)) : 0;
                $minStock =$colStokMin !== false ? max(0, (int) ($r[$colStokMin] ?? 0)) : 5;
                $supplierName = $colSupplier !== false ? $this->cleanText((string) ($r[$colSupplier] ?? '')) : '';

                $catKey = mb_strtolower($category);
                if (!isset($categoryCache[$catKey])) {
                    DB::table('drug_categories')->insertOrIgnore([
                        'name'       => $category,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $categoryCache[$catKey] =$category;
                } else {
                    $category = $categoryCache[$catKey];
                }

                $unitKey = mb_strtolower($unit);
                if (!isset($unitCache[$unitKey])) {
                    DB::table('drug_units')->insertOrIgnore([
                        'name'       => $unit,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $unitCache[$unitKey] =$unit;
                } else {
                    $unit = $unitCache[$unitKey];
                }

                $supplierId = null;
                if ($supplierName !== '') {
                    $supKey = mb_strtolower($supplierName);
                    if (!isset($supplierCache[$supKey])) {$sup = Supplier::create(['name' => $supplierName]);$supplierCache[$supKey] =$sup->id;
                    }
                    $supplierId = $supplierCache[$supKey];
                }

                $existing =$barcode !== ''
                    ? Drug::where('barcode', $barcode)->first()
                    : Drug::where('name', $name)->where('stock_channel',$channel)->first();

                if ($existing) {$existing->update([
                        'category'         => $category,
                        'name'             => $name,
                        'unit'             => $unit,
                        'buy_price'        => $buyPrice,
                        'sell_price'       => $sellPrice,
                        'min_buffer_stock' => $minStock > 0 ? $minStock :$existing->min_buffer_stock,
                        'supplier_id'      => $supplierId ?? $existing->supplier_id,
                    ]);
                    $drug =$existing;
                    $updated++;
                } else {
                    $prefix = $channel === 'prb' ? 'PRB-' : 'OBT-';$drug = Drug::create([
                        'barcode'          => $barcode !== '' ? $barcode :$prefix . strtoupper(Str::random(6)),
                        'stock_channel'    => $channel,
                        'category'         => $category,
                        'name'             => $name,
                        'unit'             => $unit,
                        'min_buffer_stock' => $minStock > 0 ? $minStock : 5,
                        'buy_price'        =>$buyPrice,
                        'sell_price'       => $sellPrice,
                        'supplier_id'      => $supplierId,
                    ]);
                    $created++;
                }

                if ($importStock && $colJumlah !== false) {$qty = (int) round((float) ($r[$colJumlah] ?? 0));
                    if ($qty > 0 && !$drug->batches()->where('batch_number', 'STOK-AWAL')->exists()) {
                        $edRaw =$colExpired !== false ? $this->cleanText((string) ($r[$colExpired] ?? '')) : '';$edDate = now()->addYears(2)->toDateString();
                        if ($edRaw !== '' && !str_starts_with($edRaw, '9999')) {
                            $ts = strtotime($edRaw);
                            if ($ts !== false) {
                                $edDate = date('Y-m-d',$ts);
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

        return back()->with('success', "Import selesai: {$created} obat baru ditambahkan, {$updated} obat diperbarui.");
    }

    public function storeCategory(Request $request)
    {
        $validated =$request->validate([
            'name' => 'required|string|max:80|unique:drug_categories,name',
        ]);

        $catName = $this->cleanText($validated['name']);
        DrugCategory::create(['name' => $catName]);

        return back()->with('success', "Kategori obat \"{$catName}\" berhasil ditambahkan.");
    }

    public function destroyCategory(DrugCategory $drugCategory)
    {
        if (Drug::where('category', $drugCategory->name)->exists()) {
            return back()->with('error', "Kategori \"{$drugCategory->name}\" tidak dapat dihapus karena masih digunakan pada data obat.");
        }

        $drugCategory->delete();
        return back()->with('success', 'Kategori obat berhasil dihapus dari daftar.');
    }

    public function storeUnit(Request $request)
    {
        $validated =$request->validate([
            'name' => 'required|string|max:50|unique:drug_units,name',
        ]);

        $unitName = $this->cleanText($validated['name']);
        DrugUnit::create(['name' => $unitName]);

        return back()->with('success', "Satuan \"{$unitName}\" berhasil ditambahkan ke daftar.");
    }

    public function destroyUnit(DrugUnit $drugUnit)
    {
        if (Drug::where('unit', $drugUnit->name)->exists()) {
            return back()->with('error', "Satuan \"{$drugUnit->name}\" tidak dapat dihapus karena masih digunakan.");
        }

        $drugUnit->delete();
        return back()->with('success', 'Satuan obat berhasil dihapus dari daftar.');
    }

    public function store(Request $request)
    {
        $validated =$request->validate([
            'category'         => 'required|string|max:80',
            'stock_channel'    => 'required|in:general,prb',
            'barcode'          => 'nullable|string|max:100|unique:drugs,barcode',
            'name'             => 'required|string|max:255',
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

    public function storeBatch(Request $request, Drug$drug)
    {
        $validated =$request->validate([
            'batch_number' => 'required|string|max:100',
            'expired_date' => 'required|date',
            'stock_qty'    => 'required|integer|min:1',
            'buy_price'    => 'required|numeric|min:0',
        ]);

        DrugBatch::create([
            'drug_id'      => $drug->id,
            'batch_number' => $validated['batch_number'],
            'expired_date' => $validated['expired_date'],
            'stock_qty'    => (int) $validated['stock_qty'],
            'buy_price'    => (float) $validated['buy_price'],
        ]);

        $drug->update(['buy_price' => (float)$validated['buy_price']]);

        return back()->with('success', 'Stok batch baru berhasil ditambahkan.');
    }
}
