# Riwayat Update — Apotek (WEB)

Dokumen ini diperbarui otomatis oleh `/usr/local/bin/sync-apotek-github.sh` setiap ada perubahan kode.

---

## 2027-01-02 18:39:10 — Update (WEB): resources/views/settings/edit.blade.php
- **Diubah:**
  - `resources/views/settings/edit.blade.php`

## 2027-01-02 18:17:47 — Update (WEB): resources/views/purchases/print-sp.blade.php
- **Diubah:**
  - `resources/views/purchases/print-sp.blade.php`

## 2027-01-02 18:07:53 — Update (WEB): CHANGELOG.md,resources/views/purchases/print-sp.blade.php
- **Diubah:**
  - `CHANGELOG.md`
  - `resources/views/purchases/print-sp.blade.php`

## 2027-01-02 18:07:48 — Update (WEB): resources/views/purchases/print-sp.blade.php
- **Diubah:**
  - `resources/views/purchases/print-sp.blade.php`

## 2027-01-02 17:40:16 — Update (WEB): resources/views/purchases/print-sp.blade.php
- **Diubah:**
  - `resources/views/purchases/print-sp.blade.php`

## 2027-01-02 17:34:19 — Update (WEB): public/downloads/version.json,resources/views/drugs/index.blade.php resources/views/purchases/create.blade.php (+1 file lainnya)
- **Diubah:**
  - `public/downloads/version.json`
  - `resources/views/drugs/index.blade.php`
  - `resources/views/purchases/create.blade.php`
  - `resources/views/purchases/edit.blade.php`

## 2027-01-02 17:30:01 — Update (WEB): app/Http/Controllers/Api/ApiDrugController.php,app/Http/Controllers/Api/ApiPurchaseOrderController.php app/Http/Controllers/DrugController.php (+9 file lainnya)
- **Ditambahkan:**
  - `resources/views/purchases/edit.blade.php`
- **Diubah:**
  - `app/Http/Controllers/Api/ApiDrugController.php`
  - `app/Http/Controllers/Api/ApiPurchaseOrderController.php`
  - `app/Http/Controllers/DrugController.php`
  - `app/Http/Controllers/PurchaseOrderController.php`
  - `resources/views/drugs/index.blade.php`
  - `resources/views/purchases/create.blade.php`
  - `resources/views/purchases/index.blade.php`
  - `resources/views/purchases/print-sp.blade.php`
  - `resources/views/purchases/show.blade.php`
  - `routes/api.php`
  - `routes/web.php`

## 2027-01-02 14:43:46 — Update (WEB): app/Http/Controllers/Api/ApiAuthController.php,app/Http/Controllers/AuthController.php app/Http/Middleware/EnsureSingleWebSession.php (+2 file lainnya)
- **Ditambahkan:**
  - `app/Http/Middleware/EnsureSingleWebSession.php`
  - `database/migrations/2027_01_02_000002_add_web_session_id_to_users_table.php`
- **Diubah:**
  - `app/Http/Controllers/Api/ApiAuthController.php`
  - `app/Http/Controllers/AuthController.php`
  - `routes/web.php`

## 2027-01-02 14:00:59 — Update (WEB): public/downloads/version.json
- **Diubah:**
  - `public/downloads/version.json`

## 2027-01-02 12:27:52 — Update (WEB): public/downloads/version.json
- **Diubah:**
  - `public/downloads/version.json`

## 2027-01-02 12:21:38 — Update (WEB): app/Http/Controllers/Api/ApiAuthController.php,app/Http/Controllers/AuthController.php app/Models/User.php (+4 file lainnya)
- **Ditambahkan:**
  - `database/migrations/2027_01_02_000001_make_email_nullable_and_backfill_usernames.php`
- **Diubah:**
  - `app/Http/Controllers/Api/ApiAuthController.php`
  - `app/Http/Controllers/AuthController.php`
  - `app/Models/User.php`
  - `resources/views/auth/login.blade.php`
  - `resources/views/settings/edit.blade.php`
  - `routes/web.php`

## 2027-01-02 12:07:51 — Update (WEB): public/downloads/version.json
- **Diubah:**
  - `public/downloads/version.json`

## 2027-01-02 12:00:01 — Update (WEB): app/Http/Controllers/AppDownloadController.php
- **Diubah:**
  - `app/Http/Controllers/AppDownloadController.php`

## 2027-01-02 11:49:44 — Update (WEB): resources/views/auth/login.blade.php
- **Diubah:**
  - `resources/views/auth/login.blade.php`

## 2027-01-02 11:46:09 — Update (WEB): app/Http/Controllers/SettingController.php,resources/views/layouts/app.blade.php resources/views/settings/edit.blade.php
- **Diubah:**
  - `app/Http/Controllers/SettingController.php`
  - `resources/views/layouts/app.blade.php`
  - `resources/views/settings/edit.blade.php`

## 2026-12-29 18:58:54 — Sync update web & android: Swiss Clinical UI, Maker/Golongan/Sediaan, Alokasi Stok per Jalur, PO Kemasan & Multi-AI (`a2f62ba`)
## 2026-12-18 15:31:56 — feat: add pharmacy logo and user avatar upload features (`55653ff`)
## 2026-12-18 15:28:59 — feat: add pharmacy logo upload and display on login and settings pages (`6fd3ee7`)
## 2026-12-18 12:29:56 — feat: add Android auto-update version endpoint and config fallback (`42f8a7d`)
## 2026-12-18 12:29:55 — feat: add app version metadata file for downloads (`5169863`)
## 2026-12-18 12:27:39 — feat: replace MIRA FAB SVG with stateful PNG mascot images (`2c023b5`)
## 2026-12-18 12:17:08 — feat: replace MIRA mascot SVG with state-based image assets (`b3cb15a`)
## 2026-12-18 11:07:18 — feat: add floating MIRA chat widget to all pages (`0a97082`)
## 2026-12-18 11:01:17 — feat: rename AI assistant to MIRA and add animated mascot (`3d9d8f6`)
## 2026-12-18 10:57:15 — feat: add AI assistant page, controller, routes, and sidebar link (`33d8010`)
## 2026-12-18 10:55:20 — feat: add AI assistant API endpoint for Android app (`d7ea978`)
## 2026-12-18 10:51:28 — feat: add reset all distributors action to distributor menu (`9eba8d9`)
## 2026-12-18 10:50:30 — feat: add reset functions for drug categories and units (`b811371`)
## 2026-12-18 10:48:51 — feat: add drug units submenu under master obat (`a3f59a8`)
## 2026-12-18 10:45:40 — feat: add drug category submenu under master obat (`40a5c0e`)
## 2026-12-18 10:40:24 — feat: add sales_name field to suppliers for sales reference (`5a2c9f9`)
## 2026-12-18 10:38:42 — feat: add suppliers index view to fix missing view error (`0cf9c11`)
## 2026-12-18 10:37:00 — feat: add SupplierController to fix binding resolution error (`7d9f064`)
## 2026-12-18 10:35:56 — fix: add missing supplier routes to resolve RouteNotFoundException (`0a7fbc7`)
## 2026-12-18 10:34:32 — feat: add Distributor menu link to sidebar (`a62c94a`)
