# Dokumentasi Presentasi Web — DMS SDM & Keuangan (Toko ATK)

Dokumen ini disusun sebagai panduan presentasi aplikasi **Sistem Manajemen Dokumen (DMS) SDM & Keuangan** untuk UMKM Toko ATK, mencakup alur demonstrasi fitur, arsitektur sistem, hak akses, serta penjelasan fungsi-fungsi inti di dalam kode.

---

## 1. Gambaran Umum Aplikasi

- **Nama Sistem:** DMS SDM & Keuangan (Arsip Digital CV Karyawan & Faktur Transaksi)
- **Tujuan:** Mendigitalisasi arsip berkas operasional toko ATK—khususnya **CV Karyawan / Pelamar** dan **Faktur / Nota Transaksi**—dengan ekstraksi metadata otomatis menggunakan **Tesseract OCR lokal** sehingga penginputan cepat, pencarian akurat, dan data keuangan/pelamar terkelola rapi.
- **Tech Stack Utama:**
  - **Backend:** PHP (Laravel 10)
  - **Frontend:** Blade Templates, Tailwind CSS, Vite
  - **Database:** MySQL / MariaDB
  - **OCR & Pengolahan Gambar:** Tesseract OCR + Ekstensi PHP GD (`ImagePreprocessingService`)
  - **Export Laporan:** `barryvdh/laravel-dompdf` (PDF)
  - **Penyimpanan Berkas:** Local Private Storage (`storage/app/private/documents/`) — berkas tidak bisa diakses langsung lewat URL publik tanpa autentikasi.

---

## 2. Alur Presentasi / Demo Aplikasi

1. **Login & Keamanan Akses**
   - Buka halaman login (`/login`). Sistem membedakan dua peran: **Admin** dan **Pemilik**.
   - Login dilindungi *rate limiter* (maksimal 5 kali percobaan gagal dalam 60 detik) dan dicatat ke log aktivitas.
2. **Dashboard & Rekapitulasi** (`/dashboard`)
   - Menampilkan ringkasan total arsip tersimpan, total nominal faktur, jumlah CV, jumlah Faktur, notifikasi jumlah draft yang belum disimpan, serta tabel rekapitulasi yang dapat difilter berdasarkan rentang tanggal dan kategori.
3. **Unggah Berkas (Single / Multiple Upload)** (`/documents/upload`)
   - Mendukung *drag & drop* satu atau banyak berkas sekaligus (JPG, PNG, WEBP, PDF; maksimal 10 MB per berkas, maksimal 50 berkas per unggahan).
   - Berkas langsung tersimpan cepat sebagai **Draft** dan mengarahkan pengguna ke halaman verifikasi berkas pertama.
4. **Verifikasi & Ekstraksi OCR Otomatis** (`/documents/{id}/verify`)
   - Panel kiri menampilkan pratinjau dokumen asli lengkap dengan fitur *zoom*, *pan* (geser), putar 90°, dan mode HD.
   - Untuk berkas gambar, OCR berjalan otomatis di latar belakang (AJAX `POST /documents/{id}/ocr`) dan langsung mengisi form sebelah kanan sesuai jenis dokumen yang terdeteksi:
     - **Mode CV Karyawan:** mengisi Judul (`CV - Nama`), Nama Pelamar, No. HP/WA, Email, Alamat, Tanggal Berkas, serta NIK (jika ada; jika kosong akan dibuat nomor otomatis `CV-000xxx`). Kolom finansial disembunyikan otomatis.
     - **Mode Faktur Transaksi:** mengisi Judul (`Faktur No. ...` / `Faktur - Supplier`), Nama Perusahaan/Supplier, Nomor Faktur, Tanggal Faktur, Tanggal Jatuh Tempo, Total Nominal, serta daftar **Rincian Barang Faktur** (`items`).
   - Pengguna cukup memeriksa/mengoreksi isian lalu klik **Simpan Permanen ke Arsip** (atau **Simpan Nanti** / **Hapus Draft**). Jika mengunggah banyak berkas sekaligus, sistem otomatis melanjutkan ke draft berikutnya.
5. **Daftar Arsip & Filter Cepat** (`/documents`)
   - Menyediakan tab filter cepat: **Semua Berkas**, **CV Karyawan**, **Faktur Transaksi**, dan **Draft (Belum Disimpan)**, serta pencarian berdasarkan judul, nomor dokumen, atau nama supplier/pelamar.
6. **Detail, Edit, & Hapus Dokumen** (`/documents/{id}`)
   - Menampilkan metadata lengkap, rincian barang faktur (jika ada), tombol unduh berkas, serta tombol **Edit Data** dan **Hapus** yang dibatasi khusus untuk peran **Pemilik**.
7. **Laporan & Export PDF** (`/reports`, `/reports/export-pdf`)
   - Rekapitulasi dokumen berdasarkan periode tanggal dan kategori, lengkap dengan fitur cetak/unduh laporan dalam format PDF.
8. **Log Aktivitas Sistem** (`/audit-logs`, khusus **Pemilik**)
   - Mencatat seluruh jejak audit: login, logout, upload, ocr, save, edit, delete, dan export.

---

## 3. Peran Pengguna & Hak Akses (RBAC)

| Fitur / Akses | Admin | Pemilik |
| :--- | :---: | :---: |
| Login, Dashboard, Daftar & Pencarian Arsip | Ya | Ya |
| Unggah Dokumen & Jalankan OCR + Verifikasi Draft | Ya | Ya |
| Unduh & Lihat Dokumen Biasa / Penting | Ya | Ya |
| Lihat Dokumen Tingkat **Rahasia** | Hanya miliknya sendiri | Semua dokumen |
| Lihat Tab **Draft** | Hanya draft miliknya sendiri | Semua draft |
| Edit Data & Hapus Dokumen Tersimpan | Tidak | Ya (`role:pemilik`) |
| Laporan Rekapitulasi & Export PDF | Ya | Ya |
| Log Aktivitas (`audit-logs`) | Tidak | Ya (`role:pemilik`) |

---

## 4. Fungsi-Fungsi Penting pada Aplikasi

### A. Modul OCR & Pengolahan Gambar
Bertugas membaca teks dari gambar nota/CV dan mengubahnya menjadi isian form terstruktur tanpa membuat server berat.

1. **`App\Services\OcrEngineService`** (`app/Services/OcrEngineService.php`)
   - `canRead(string $mimeType): bool` — Memastikan hanya gambar (`image/jpeg`, `image/png`, `image/webp`) yang diproses Tesseract. File PDF disimpan apa adanya untuk pengisian manual.
   - `analyze(string $absolutePath): array` — Pipeline utama OCR:
     1. Menjalankan preprocessing jalur abu-abu (`gray`) lalu membaca kata + koordinat posisi (`TesseractClient::words()`).
     2. Menentukan jenis dokumen (`guessCategory`) dan mengekstrak seluruh field form (`parse`).
     3. Menjalankan fallback kontras tinggi (`color`) **hanya jika diperlukan** (teks sangat minim, atau field kunci faktur/CV gagal terbaca) agar proses tetap cepat.
     4. Untuk faktur, jika total atau nomor faktur belum terbaca dari teks utuh, memanggil pembacaan area terbatas (`readTotalFromZone` / `readNumberFromZone`).
   - `linesFromWords(array $words): array` — Menyusun kata-kata hasil TSV Tesseract berdasarkan koordinat vertikal (`top`, `height`) menjadi baris yang rapi, serta memberi pemisah ` | ` bila jarak horizontal antar-kolom lebar.
   - `guessCategory(string $text): string` — Sistem skoring penanda kuat (`+3`) dan penanda pendukung (`+1`) untuk membedakan `'cv-karyawan'` dan `'faktur'`.
   - `guessEntity(...)` & `guessNameByFontSize(array $words)` — Untuk CV: mendeteksi nama pelamar dari label eksplisit (`Nama : ...`), atau dari ukuran font terbesar di bagian atas halaman (termasuk nama 2 baris yang bertumpuk serta deduplikasi kata antar-pass). Untuk Faktur: mendeteksi nama badan usaha (`PT`, `CV`, `UD`, `Toko`, dll.) atau baris header awal.
   - `guessPhoneNumber()`, `guessEmail()`, `guessAddress()` — Ekstraksi kontak pelamar CV (menangani variasi format `08xx`, `+62`, koreksi salah baca OCR seperti `108...`/`162-...`, validasi `FILTER_VALIDATE_EMAIL`, serta penggabungan alamat multi-baris).
   - `guessNumber()`, `guessDate()`, `guessDueDate()` — Ekstraksi nomor faktur (atau NIK 16 digit untuk CV), tanggal dokumen, dan tanggal jatuh tempo, dengan penyaringan agar alamat/nomor HP/tanggal tidak salah dianggap sebagai nomor faktur.
   - `guessTotal()` & `guessItems()` — Mengekstrak total nominal akhir (mengabaikan baris NPWP, NIK, ISBN, atau kembalian) dan mengekstrak rincian barang faktur (`item_name`, `quantity`, `unit_price`) dari baris tabel maupun format struk kasir tanpa memanggil Tesseract tambahan.

2. **`App\Services\ImagePreprocessingService`** (`app/Services/ImagePreprocessingService.php`)
   - `gray(string $path)` & `color(string $path)` — Memuat gambar, memperbaiki rotasi otomatis berdasarkan metadata EXIF kamera (`fixOrientation`), menormalkan lebar/tinggi gambar (`MIN_WIDTH = 1000`, `MAX_WIDTH = 1400`, `MAX_HEIGHT = 1900`), menerapkan filter grayscale & kontras GD native, dan menyimpan PNG sementara dengan kompresi cepat (level `1`).
   - `crop(...)` — Memotong area spesifik di kanan kata kunci (untuk zona nomor/total faktur), memperbesar `3x`, dan memberi padding putih agar Tesseract lebih akurat membaca tulisan tangan atau angka kecil.
   - `cleanup(array $paths)` — Menghapus file gambar sementara dari direktori temp sistem di blok `finally` agar penyimpanan tidak penuh.

3. **`App\Services\TesseractClient`** (`app/Services/TesseractClient.php`)
   - `words(string $imagePath, ?int $psm = null)` — Menjalankan `tesseract` dengan output format `tsv` untuk mendapatkan teks beserta bounding box (`left`, `top`, `width`, `height`) dan tingkat keyakinan (`conf`).
   - `text(string $imagePath, int $psm, ?string $whitelist, ?string $language)` — Membaca area terpotong dengan batasan karakter (`tessedit_char_whitelist`), misalnya khusus angka/tanda baca nominal.
   - `exec(...)` — Menjalankan proses CLI Tesseract dengan batas timeout, `--dpi` eksplisit (`config('ocr.dpi')`), dan pembatasan thread OpenMP `OMP_THREAD_LIMIT` (`config('ocr.threads')`) supaya server/laptop tetap ringan. Fallback otomatis ke bahasa `eng` jika paket `ind` belum tersedia.

---

### B. Modul Manajemen Dokumen & Verifikasi
1. **`App\Http\Controllers\DocumentController`** (`app/Http/Controllers/DocumentController.php`)
   - `index(Request $request)` — Menampilkan daftar dokumen dengan paginasi 25 data/halaman, *selective column loading* (tidak memuat `ocr_text` yang besar di daftar), filter tab status/kategori, dan pencarian.
   - `store(StoreDocumentRequest $request)` — Menyimpan single/multiple file ke disk `private`, menebak kategori awal secara instan dari nama file, membuat record `status = 'draft'`, dan mengarahkan ke halaman verifikasi berkas pertama.
   - `ocr(int $id)` — Endpoint AJAX `POST /documents/{id}/ocr` yang menjalankan `OcrEngineService::analyze()`, mencocokkan `category_slug` ke `category_id`, menyimpan hasil ke database **hanya jika dokumen masih berstatus draft** (mencegah *race condition*), serta menyimpan item faktur bila draft belum memiliki item.
   - `updateDraft(UpdateDocumentRequest $request, int $id)` — Memvalidasi dan menyimpan dokumen dari status `draft` menjadi `tersimpan`, membuat nomor arsip otomatis via `Document::generateArchiveNumber()` jika nomor dikosongkan, menyinkronkan `document_items` dalam `DB::transaction()`, lalu mengarahkan ke draft berikutnya (jika ada) atau ke halaman detail.
   - `discardDraft(Request $request, int $id)` — Menghapus draft beserta file fisiknya dari storage `private`.
   - `streamFile(Request $request, int $id)` — Mengalirkan file dari storage privat secara aman setelah melewati `authorizeAccess()` (memeriksa dokumen `rahasia`).
   - `edit()`, `update()`, `destroy()` — Khusus peran **Pemilik** untuk memperbarui data atau menghapus dokumen permanen beserta file fisiknya.

2. **`App\Http\Requests\UpdateDocumentRequest`** (`app/Http/Requests/UpdateDocumentRequest.php`)
   - `prepareForValidation()` — Membersihkan field yang tidak relevan sebelum validasi: jika kategori `cv-karyawan`, mengosongkan `due_date`, `total_amount` (`0`), dan `items`; jika kategori `faktur`, mengosongkan `phone_number`, `email`, dan `address`.

3. **`App\Models\Document`** (`app/Models/Document.php`)
   - `generateArchiveNumber(?Category $category = null): string` — Menghasilkan nomor arsip unik berbasis ID primary key (misalnya `CV-000042` atau `DOC-000042`).
   - `formattedAmount(): string` — Memformat `total_amount` menjadi format rupiah (`Rp ...`).
   - `isDraft(): bool` — Mengecek apakah status dokumen masih `draft`.

---

### C. Modul Autentikasi, Keamanan, Dashboard, Laporan, & Audit
1. **`App\Http\Controllers\AuthController`** (`app/Http/Controllers/AuthController.php`)
   - `login(Request $request)` — Validasi kredensial, proteksi brute-force (`RateLimiter` 5 percobaan), regenerasi session, dan pencatatan log `login`.
   - `logout(Request $request)` — Mencatat log `logout`, mengakhiri sesi, dan regenerasi token CSRF.

2. **Middleware Keamanan**
   - `App\Http\Middleware\RoleMiddleware::handle()` — Membatasi route tertentu agar hanya dapat diakses role yang diizinkan (peran `pemilik` otomatis diizinkan).
   - `App\Http\Middleware\EnsureDocumentDraft::handle()` — Memastikan halaman verifikasi & endpoint OCR hanya dapat dijalankan pada dokumen berstatus `draft`.

3. **`App\Http\Controllers\DashboardController`** (`app/Http/Controllers/DashboardController.php`)
   - `index(Request $request)` — Menghitung metrik ringkas (total dokumen, total nominal faktur, jumlah CV, jumlah Faktur, jumlah draft aktif) serta menampilkan tabel rekapitulasi yang bisa difilter tanggal & kategori.

4. **`App\Http\Controllers\ReportController`** (`app/Http/Controllers/ReportController.php`)
   - `index(Request $request)` — Menyusun laporan rekapitulasi dokumen tersimpan beserta akumulasi nominalnya.
   - `exportPdf(Request $request)` — Mengenerate file PDF menggunakan `Barryvdh\DomPDF\Facade\Pdf` dari view `reports.pdf` dan mencatat aktivitas `export`.

5. **`App\Services\AuditLogger`** & **`App\Http\Controllers\AuditLogController`**
   - `AuditLogger::log(string $action, ?int $documentId, ?string $description, ?int $userId)` — Helper statis untuk mencatat setiap aksi penting pengguna ke tabel `audit_logs`.
   - `AuditLogController::index()` — Menampilkan riwayat log aktivitas dengan filter `action` dan paginasi (khusus Pemilik).

---

## 5. Ringkasan Struktur Tabel Database

- `users`: akun pengguna (`name`, `username`, `password`, `role`: `admin` / `pemilik`).
- `categories`: master kategori dokumen (`faktur`, `cv-karyawan`, dll.).
- `documents`: metadata utama dokumen (`title`, `document_number`, `entity_name`, `phone_number`, `email`, `address`, `document_date`, `due_date`, `total_amount`, `category_id`, `importance_level`, `status`, `payment_status`, `file_path`, `file_mime_type`, `file_size`, `ocr_text`, `created_by`).
- `document_items`: rincian barang faktur (`document_id`, `item_name`, `quantity`, `unit_price`, dan `subtotal` sebagai *generated column*).
- `audit_logs`: jejak aktivitas pengguna (`user_id`, `action`, `document_id`, `description`).

---

## 6. Poin Penting untuk Tanya-Jawab (Q&A) Saat Presentasi

- **Mengapa memakai Tesseract OCR lokal, bukan API AI eksternal?**
  Karena proses berjalan lokal di server tanpa biaya API berbayar per dokumen, tidak membutuhkan koneksi internet untuk membaca berkas, serta menjaga privasi dokumen internal (CV pelamar dan faktur supplier) agar tidak dikirim ke server pihak ketiga.
- **Bagaimana menjaga aplikasi tidak berat saat OCR berjalan?**
  1. Unggah berkas disimpan langsung sebagai `draft`, lalu OCR dijalankan per dokumen secara asinkron (AJAX) hanya saat halaman verifikasi dibuka.
  2. Dimensi gambar dibatasi sebelum dipindai (`MAX_WIDTH = 1400`, `MAX_HEIGHT = 1900`), file sementara dikompresi cepat dan langsung dihapus setelah selesai.
  3. Thread OpenMP Tesseract dibatasi (`OMP_THREAD_LIMIT=2`), dan pass fallback hanya dijalankan jika pass utama belum cukup.
- **Bagaimana jika ada tulisan tangan yang sulit dibaca atau file PDF?**
  Tesseract tetap mengisi kolom yang berhasil terbaca dan menampilkan peringatan di panel status jika tingkat keyakinan kata rendah, sedangkan file PDF langsung ditampilkan di pratinjau agar operator dapat mengisi form secara manual sambil melihat berkasnya secara *side-by-side*.
- **Bagaimana mencegah data hasil verifikasi tertimpa oleh proses OCR yang terlambat?**
  Di `DocumentController::ocr()`, sistem melakukan `$document->refresh()` dan hanya memperbarui record jika `isDraft()` masih bernilai `true`. Jika user sudah menekan **Simpan Permanen ke Arsip**, hasil OCR tidak akan menimpa data final.
