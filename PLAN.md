# Ticket Analytics — Architecture & Implementation Plan

> Disusun berdasarkan inspeksi langsung seluruh file PDF dan Excel pada `public/Rekap M2M Bulan November/` (`MAP`, `FTL`, `MGI`, `PAL`).

---

## 1. Ringkasan Hasil Analisis PDF dan Excel

### 1.1 Sumber PDF (`*_2026-11-01 *.pdf`)
Semua PDF dihasilkan dengan **FPDF** dengan layout tabel koordinat X/Y tetap:
- **Header Halaman 1**: `SLA Monthly Report`, `ID Customer` (`6637000001`..`6637000004`), `Customer`, `From` (`01 November 2026`), `Thru` (`30 November 2026`), `Address`.
- **General Info**: `Service`, `Total Ticket Loss`, `Duration (minute)`, `Performance` (`100 - (Duration / (TotalHari * 1440) * 100)`):
  - **MAP (`6637000001`)**: 18 halaman, 174 tiket, durasi `67.791` menit, performance `-56.92%`.
  - **FTL (`6637000002`)**: 2 halaman, 4 tiket, durasi `477` menit, performance `98.90%`.
  - **MGI (`6637000003`)**: 1 halaman, 1 tiket, durasi `264` menit, performance `99.39%`.
  - **PAL (`6637000004`)**: 4 halaman, 22 tiket, durasi `3.147` menit, performance `92.72%`.
- **Detail Tickets**: 8 kolom (`No`, `Ticket No`, `Problem`, `Reason`, `Solution`, `Start`, `Finish`, `Duration`).
  - Deskripsi `Problem`, `Reason`, `Solution` multi-baris.
  - Nomor urut `No` dapat terpecah antar baris (`16\n7` untuk `167`), timestamp `Start`/`Finish` terpecah (`2026-11-\n01\n09:02:02` atau `2026-11-\n13 11:49`).
  - Catatan SLA di halaman akhir: `SLA Goals 99,0%`, `Only ticket with 'totally unavailable service' category that counted`.

### 1.2 Sumber Excel (`*_Laporan_Performa_November_2026.xlsx`)
Workbook acuan utama (`6637000001_MAP_Aktif_Laporan_Performa_November_2026.xlsx`) memiliki 5 worksheet:
1. **`Ringkasan`**: Header `PT. Netciti Persada` (`B2:F5`), logo (`K3`), metadata customer/tanggal/periode (`B7:M13`), 4 kartu KPI berbasis formula (`B15:M17`), dan 5 grafik native Excel (`B21:N71`):
   - `chart1` (Doughnut `B21:H35`): Komposisi Tiket/Kategori (`Analisis!$B$5:$C$9`)
   - `chart2` (Clustered Bar `H21:N35`): Jumlah Tiket/Minggu (`Analisis!$B$15:$C$20` — *pada sample asli hanya `B15:C19` sehingga `30 Nov` terlewat; aplikasi memperbaiki agar mencakup `30 Nov`*)
   - `chart3` (Stacked Bar `B37:H55`): Tiket/Minggu Sesuai Kategori (`Analisis!$B$25:$G$31`)
   - `chart4` (Bar `H37:N55`): Store Dengan Gangguan Berulang >=2 tiket (`Analisis!$C$37:...`)
   - `chart5` (Bar `B57:N71`): Tren Jumlah Tiket Harian (`Analisis!$J$5:$K$34`)
2. **`Analisis`**: 5 tabel formula (`COUNTIF`/`COUNTIFS`/`SUM`) + blok `Pengecekan Data` (`M3:N8`). Pada file sample MAP, `C15`/`C20` & `D38:D106` sempat tidak konsisten (`"Periksa"`) karena edit manual; aplikasi memastikan seluruh tabel sinkron dengan `Detail Tiket` sehingga status `OK`.
3. **`Sheet1`**: Helper agregasi daftar store (`H9:I...`, formula `=LEFT(...)` dan `COUNTIF`). Dipertahankan sebagai helper sheet.
4. **`Detail Tiket`**: Baris `B5:J5` (`No`, `No Tiket`, `Tanggal Mulai`, `Kode Store`, `Store`, `Masalah`, `Penyelesaian`, `Kategori`, `Minggu`), data mulai baris 6 (`E6` = `=LEFT(F6,FIND(" ",F6&" ")-1)`, `J6` = formula bucket mingguan).
5. **`MAP Sport`** (atau `<Customer Master>` seperti `FTL`, `MGI`, `PAL`): Master store (`NO`, `CUSTOMER`, `KODE`, `LOKASI SITE`, `KUOTA/BULAN`, `KETERANGAN`). Jumlah valid: MAP 217, FTL 10, MGI 7, PAL 11.

---

## 2. Rancangan Fitur & Modul Aplikasi
1. **Authentication & Admin Management** (`AdminAuth`, `AdminManagement`): Login multi-admin tanpa registrasi publik, CRUD admin (aktivasi/nonaktif, reset password, cegah hapus diri sendiri).
2. **Master Data Customer, Store & Kategori**: Kelola Customer (`customer_code`, `name`, `short_name`, `master_sheet_name`), Store (kode, alias, lokasi, kuota/bulan), Kategori & Aturan Klasifikasi keyword.
3. **PDF Import & Validasi Staging**: Upload PDF -> ekstraksi koordinat X/Y -> deteksi store -> auto-klasifikasi & SLA flag -> deteksi duplikat -> Preview & Edit per baris -> Commit dalam DB transaction + simpan `import_histories` & raw text.
4. **Data Tiket**: Tabel search, multi-filter, sorting, pagination, detail raw PDF vs hasil olahan, edit inline/form, dan hapus dengan konfirmasi.
5. **Dashboard Analytics**: Single-source `ReportAnalyticsService` + Chart.js (5 grafik identik dengan `Ringkasan`) + filter global + drill-down ke daftar tiket.
6. **Monthly Report (Web) & Excel Export**: Tampilan web 4 tab (`Ringkasan`, `Analisis`, `Detail Tiket`, `Master Store`) + unduh XLSX berbasis template asli `report-template.xlsx` dengan formula dinamis dan 5 grafik aktif.

---

## 3. Sitemap & Struktur Navigasi
- `/login` (Guest) -> `POST /login`
- `/logout` (Auth)
- `/dashboard` (Auth) — KPI & 5 Grafik + Filter + Drill-down
- `/imports` (Auth) — Riwayat Import + Upload PDF Baru
- `/imports/{importHistory}/preview` (Auth) — Preview, Koreksi & Validasi sebelum simpan
- `/tickets` (Auth) — Daftar Tiket, Search, Filter, Sort, Pagination
- `/tickets/{ticket}` (Auth) — Detail Raw vs Terolah & Audit
- `/tickets/{ticket}/edit` (Auth) — Koreksi Tiket
- `/reports` (Auth) — Monthly Report Web (`Ringkasan`, `Analisis`, `Detail Tiket`, `Master Store`) + Tombol Export XLSX
- `/customers` (Auth) — Master Customer & Store
- `/categories` (Auth) — Master Kategori & Aturan Klasifikasi
- `/admins` (Auth) — Manajemen Akun Admin

---

## 4. User Flow
1. Admin login -> diarahkan ke `/dashboard`.
2. Buka `/imports` -> pilih file PDF -> sistem parsing X/Y + identifikasi customer/periode + deteksi store + klasifikasi + cek duplikat -> simpan ke `import_histories` status `preview`.
3. Pada `/imports/{id}/preview`, admin meninjau status (`valid` / `needs_validation` / `duplicate`), koreksi kode store, masalah, penyelesaian, kategori, tanggal, durasi, flag `has_no_store`, dan flag `is_sla_eligible`.
4. Klik **Simpan ke Database** -> DB Transaction menyimpan `monthly_reports`, `tickets`, `store_ticket`, dan mengubah status `import_histories` menjadi `committed`.
5. Dashboard, Data Tiket, Laporan Web, dan Export Excel langsung merefleksikan data yang sama dari `ReportAnalyticsService`.

---

## 5. Rancangan Database & ERD

```mermaid
erDiagram
    users ||--o{ import_histories : uploads
    users ||--o{ monthly_reports : creates
    users ||--o{ tickets : validates
    customers ||--o{ stores : has
    customers ||--o{ monthly_reports : has
    customers ||--o{ tickets : owns
    monthly_reports ||--o{ tickets : contains
    monthly_reports ||--o{ import_histories : tracks
    import_histories ||--o{ tickets : imports
    categories ||--o{ classification_rules : defines
    categories ||--o{ tickets : categorizes
    tickets ||--o{ store_ticket : links
    stores ||--o{ store_ticket : referenced_in
    stores ||--o{ tickets : primary_store
```

---

## 6. Data Dictionary (Ringkas Tabel Utama)
- **`users`**: `id`, `name`, `email` (unique), `password`, `is_active`, `last_login_at`, `remember_token`, `timestamps`.
- **`customers`**: `id`, `customer_code` (unique), `name`, `short_name`, `master_sheet_name`, `address`, `is_active`, `timestamps`.
- **`stores`**: `id`, `customer_id` (FK), `store_code`, `alias_codes`, `name`, `monthly_quota`, `notes`, `is_active`, `timestamps`. Unique `(customer_id, store_code)`.
- **`categories`**: `id`, `name` (unique), `slug` (unique), `color`, `is_default`, `sort_order`, `is_active`, `timestamps`.
- **`classification_rules`**: `id`, `category_id` (FK), `keyword`, `target_field` (`all|problem|reason|solution`), `priority`, `is_active`, `timestamps`.
- **`monthly_reports`**: `id`, `customer_id` (FK), `period_month`, `period_year`, `period_label`, `period_from`, `period_thru`, `pdf_total_tickets`, `pdf_total_duration_minutes`, `pdf_performance_percent`, `sla_goal_percent`, `status`, `created_by` (FK), `timestamps`. Unique `(customer_id, period_year, period_month)`.
- **`import_histories`**: `id`, `monthly_report_id` (FK nullable), `customer_id` (FK nullable), `uploaded_by` (FK), `original_filename`, `stored_path`, `file_hash`, `file_size`, `pdf_pages`, `extracted_count`, `valid_count`, `needs_validation_count`, `duplicate_count`, `status`, `preview_payload` (longText JSON), `error_message`, `committed_at`, `timestamps`.
- **`tickets`**: `id`, `monthly_report_id` (FK), `customer_id` (FK), `import_history_id` (FK nullable), `category_id` (FK nullable), `primary_store_id` (FK nullable), `sequence_no`, `ticket_number`, `started_at`, `finished_at`, `duration_minutes`, `source_page`, `raw_problem`, `raw_reason`, `raw_solution`, `raw_text`, `problem_summary`, `solution_summary`, `detected_store_code`, `store_display_name`, `has_no_store`, `is_sla_eligible`, `sla_classification_note`, `validation_status`, `validation_notes`, `validated_by` (FK nullable), `validated_at`, `timestamps`. Unique `(customer_id, monthly_report_id, ticket_number)`.
- **`store_ticket`**: `id`, `ticket_id` (FK), `store_id` (FK), `is_primary`, `timestamps`. Unique `(ticket_id, store_id)`.

---

## 7. Rancangan Sistem PDF Parsing (`PdfReportParserService`)
- Menggunakan `smalot/pdfparser` untuk membaca seluruh halaman dan mengekstrak token `(x, y, text)` dari content stream FPDF (`BT x y Td (...) Tj ET`) dengan fallback regex teks jika ada variasi generator.
- Batas X kolom: `No (<48)`, `Ticket No (48..100)`, `Problem (100..213)`, `Reason (213..326)`, `Solution (326..440)`, `Start (440..483)`, `Finish (483..524)`, `Duration (>=524)`.
- Anchor baris baru menggunakan kemunculan `Ticket No` 9 digit di kolom `Ticket No` sehingga deskripsi multi-baris (`Problem`, `Reason`, `Solution`) maupun angka `No` yang terpecah (`16\n7`) dan tanggal yang terpecah (`2026-11-\n01\n09:02:02` / `2026-11-\n13 11:49`) digabungkan utuh.
- Menyimpan `raw_text`, `raw_problem`, `raw_reason`, `raw_solution`, dan `source_page`.

---

## 8. Rancangan Klasifikasi Tiket (`TicketClassifierService`) & Store Matcher (`StoreMatcherService`)
- **Store Matcher**: Mencocokkan token alfanumerik (termasuk prefix menempel seperti `storeCX2I` dan alias `FQ34 = WW01`) terhadap master `stores` milik customer terkait. Mendukung multiple stores (`RSC2 ... & SS4P ...`). Jika tidak ditemukan, menandai `has_no_store = true` dan `validation_status = 'needs_validation'` tanpa memaksa assign ke store lain.
- **Klasifikasi Kategori**: Mengevaluasi `classification_rules` berbasis prioritas (mis. solusi `perpanjang masa kuota` mengalahkan `bad signal` -> `Kuota`, `false input ticket` / `double ticket` -> `Sisi Pelanggan`, `penggantian perangkat` -> `Perangkat`, `aktivasi & instalasi` -> `Aktivasi`, `bad signal` / `no signal` / `refresh network` -> `Sinyal Operator`). Jika tidak ada rule cocok, beri status `needs_validation`.
- **Pemisahan SLA (`is_sla_eligible`)**: Terpisah dari kategori; default `true` hanya untuk tiket outage nyata (`duration_minutes > 0`, bukan `false input`/`double ticket`/`aktivasi` administratif). Dapat divalidasi admin.

---

## 9. Rancangan Dashboard & Visualisasi (`ReportAnalyticsService` + Chart.js)
- Seluruh KPI dan 5 dataset grafik dihitung dari satu service `ReportAnalyticsService`:
  1. KPI: Total Tiket, Tiket Gangguan SLA Eligible, Total Durasi Loss (All & SLA Eligible), Rata-rata/Hari, Kategori Terbanyak, Store Terbanyak.
  2. Grafik Doughnut: Komposisi per Kategori.
  3. Grafik Bar: Tiket per Minggu (Senin-Minggu kalender penuh termasuk `1 Nov` dan `30 Nov`).
  4. Grafik Stacked Bar: Tiket per Minggu berdasarkan Kategori.
  5. Grafik Horizontal/Bar: Store Gangguan Berulang (>=2 tiket, memisahkan tiket tanpa store).
  6. Grafik Bar/Line: Tren Harian.
- Filter global: `year`, `month`, `customer_id`, `store_id`, `category_id`. Klik segmen grafik / baris store melakukan drill-down ke `/tickets` dengan parameter filter aktif.

---

## 10. Rancangan Excel Export (`ExcelExportService`)
- Menggunakan `storage/app/templates/report-template.xlsx` (salinan `6637000001_MAP_Aktif_Laporan_Performa_November_2026.xlsx`) dengan `setIncludeCharts(true)`.
- Mengisi `Detail Tiket` baris `6..N` dengan formula `E` (`=LEFT(F...,FIND(" ",F...&" ")-1)`) dan `J` (formula minggu kalender dinamis sesuai bulan/tahun laporan).
- Memperbarui tabel `Analisis` (Kategori, Mingguan termasuk `30 Nov`, Minggu x Kategori, Store dengan `=COUNTIF(...)`, Harian, dan `Pengecekan Data` -> seluruh status `OK`).
- Memperbarui `Sheet1` (helper) dan sheet Master Store (`MAP Sport` / `<customer->master_sheet_name>`), serta memperbarui range data series pada ke-5 grafik di `Ringkasan` agar mencakup seluruh baris aktual.

---

## 11. Struktur Folder Laravel
Mengikuti struktur standar Laravel 13:
- `app/Http/Controllers/` (`Auth/`, `DashboardController`, `ImportController`, `TicketController`, `ReportController`, `CustomerController`, `StoreController`, `CategoryController`, `AdminController`)
- `app/Http/Requests/` (Form Requests validasi)
- `app/Models/` (`User`, `Customer`, `Store`, `Category`, `ClassificationRule`, `MonthlyReport`, `ImportHistory`, `Ticket`)
- `app/Services/` (`PdfReportParserService`, `StoreMatcherService`, `TicketClassifierService`, `PdfImportService`, `ReportAnalyticsService`, `ExcelExportService`, `ExcelMasterStoreImporter`)
- `resources/views/` (`layouts/app.blade.php`, `auth/`, `dashboard/`, `imports/`, `tickets/`, `reports/`, `customers/`, `categories/`, `admins/`)

---

## 12. Implementation Roadmap per Tahap
1. **Tahap 1 — Laravel Foundation**: Konfigurasi MySQL, multi-admin auth (tanpa register publik), CRUD admin, migrations, models, relasi, middleware, layout sidebar/topbar Blade + Tailwind + Alpine.js, seeder admin via `.env` + seeder master data dari Excel.
2. **Tahap 2 — PDF Upload & Parsing**: `PdfReportParserService`, `StoreMatcherService`, `TicketClassifierService`, `PdfImportService`, UI upload & preview koreksi, validasi, deteksi duplikat, commit transaction, raw text & source page audit.
3. **Tahap 3 — Dashboard Analytics**: `ReportAnalyticsService`, KPI cards, 5 grafik Chart.js, filter dinamis, drill-down ke tiket.
4. **Tahap 4 — Monthly Report Web & Excel Export**: Halaman web 4 tab menyerupai Excel + `ExcelExportService` berbasis template dengan formula & 5 grafik lengkap (termasuk `30 Nov`).
5. **Tahap 5 — QA & Deployment Prep**: Uji end-to-end dengan ke-4 PDF & Excel baseline (`MAP`, `FTL`, `MGI`, `PAL`), verifikasi konsistensi total/kategori/mingguan/harian/store/SLA, automated feature & unit tests.

---

## 13. Acceptance Criteria per Tahap
- **Tahap 1**: Login/logout multi-admin jalan, rute publik registrasi tidak ada, semua rute internal terproteksi middleware `auth` & `active.admin`, migration & seeder jalan bersih, unit/feature tests pass.
- **Tahap 2**: 174 tiket MAP (`67.791` mnt), 4 FTL (`477` mnt), 1 MGI (`264` mnt), 22 PAL (`3.147` mnt) ter-parse utuh; duplikat tertolak; koreksi di preview tersimpan; raw text & page tersimpan.
- **Tahap 3**: Total di 5 grafik Chart.js sama persis dengan tabel terfilter; drill-down membuka `/tickets` terfilter; zero dummy data.
- **Tahap 4**: Export XLSX dapat dibuka ulang oleh PhpSpreadsheet; 5 sheet utuh; seluruh `Pengecekan Data` bernilai `OK`; `chart2` mencakup `30 Nov`; laporan web sesuai Excel.
- **Tahap 5**: Seluruh suite test lulus, baseline November 2026 terverifikasi, perbedaan data dengan file manual terdokumentasi eksplisit.

---

## 14. Daftar Risiko & Kendala Teknis
1. **Format PDF FPDF multi-baris & angka terpecah**: Diatasi dengan parsing koordinat X/Y dari content stream.
2. **File template Excel / Chart series range statis**: Pada sample asli `chart2` melewatkan `30 Nov` dan tabel store pakai angka manual. Diatasi dengan menulis ulang range series chart & formula `COUNTIF` secara dinamis saat export.
3. **Tiket tanpa store atau multi-store**: Tiket tanpa store diberi flag `has_no_store` agar tidak masuk ke store lain; multi-store disimpan via pivot `store_ticket`.
4. **Perbedaan case kategori & format jam PDF (`HH:MM` vs `HH:MM:SS`)**: Dinormalisasi di parser & classifier.
5. **Windows Sandbox `is_readable()` pada PhpSpreadsheet**: Dalam environment pengujian terisolasi Windows, `is_readable()` pada PHP 8.5 dapat berperilaku ketat; pengujian XLSX perlu diverifikasi di environment PHP normal/Laravel standar.

