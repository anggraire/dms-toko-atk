<?php

namespace App\Services;

use Carbon\Carbon;

class OcrEngineService
{
    public function __construct(
        private ImagePreprocessingService $preprocessor,
        private TesseractClient $tesseract,
    ) {
    }

    /** Tesseract hanya membaca gambar. PDF disimpan apa adanya dan diisi manual. */
    public function canRead(string $mimeType): bool
    {
        return in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true);
    }

    /**
     * Jalankan pipeline OCR lokal untuk satu gambar CV Karyawan atau Faktur.
     *
     * Alur: OCR jalur abu-abu → tentukan jenis dokumen → HANYA Faktur lanjut ke jalur merah
     * (tabel/kertas berwarna), baca zona angka, dan baca stempel LUNAS. CV tidak butuh itu,
     * jadi prosesnya jauh lebih ringan.
     *
     * @return array{
     *     text: string,
     *     fields: array{category_slug: string, title: string, entity_name: ?string, phone_number: ?string, email: ?string, address: ?string, document_number: ?string, document_date: ?string, total_amount: float|int|null, payment_status: string},
     *     sources: array<string, ?string>,
     *     warnings: string[]
     * }
     */
    public function analyze(string $absolutePath): array
    {
        $gray = $this->preprocessor->gray($absolutePath);
        $grayPath = $gray['gray'] ?? $absolutePath;
        $temp = $gray['temp'] ?? [];
        $warnings = [];

        try {
            $psm = (int) config('ocr.psm');

            // Pass 1 (gray): cukup untuk hampir semua CV dan Faktur cetak.
            $grayWords = $this->tesseract->words($grayPath, $psm);
            $allWords = $grayWords;
            $text = implode("\n", $this->linesFromWords($grayWords));

            $category = $this->guessCategory($text);
            $fields = $this->parse($text, $category, $allWords);
            $variants = ['gray' => $grayPath, 'red' => $grayPath, 'stamp' => null];

            // Pass 2 (kontras tinggi ringan): HANYA dijalankan sebagai cadangan jika Pass 1 terlalu minim
            // atau field kunci dokumen gagal terbaca agar proses tetap ringan.
            $needsFallback = $text === ''
                || mb_strlen($text) < 40
                || ($category === 'faktur' && $fields['total_amount'] === null && $fields['document_number'] === null)
                || ($category === 'cv-karyawan' && $fields['entity_name'] === null && $fields['phone_number'] === null && $fields['email'] === null);

            if ($needsFallback) {
                $color = $this->preprocessor->color($absolutePath);

                if ($color) {
                    $temp = array_merge($temp, $color['temp']);
                    $variants['red'] = $color['red'];

                    $redWords = $this->tesseract->words($color['red'], $psm);
                    $allWords = array_merge($grayWords, $redWords);
                    $text = implode("\n", $this->mergeLines(
                        $this->linesFromWords($grayWords),
                        $this->linesFromWords($redWords)
                    ));
                    $category = $this->guessCategory($text);
                    $fields = $this->parse($text, $category, $allWords);
                }
            }

            $sources = [];
            foreach ($fields as $key => $value) {
                $sources[$key] = $value !== null ? 'text' : null;
            }

            if ($category === 'faktur') {
                // Area angka dengan whitelist (total).
                if ($fields['total_amount'] === null) {
                    $zoneTotal = $this->readTotalFromZone($variants, $allWords);

                    if ($zoneTotal !== null) {
                        $fields['total_amount'] = $zoneTotal;
                        $sources['total_amount'] = 'zone';
                    }
                }

                // Nomor faktur: kalau tidak ketemu di teks, baca area di kanan kata "No/Nota/Invoice".
                if ($fields['document_number'] === null) {
                    $zoneNumber = $this->readNumberFromZone($variants, $allWords);

                    if ($zoneNumber !== null) {
                        $fields['document_number'] = $zoneNumber;
                        $sources['document_number'] = 'zone';
                    }
                }

                if ($fields['total_amount'] === null) {
                    $warnings[] = 'Total faktur tidak terbaca. Isi manual.';
                }
            } elseif ($fields['entity_name'] === null) {
                $warnings[] = 'Nama karyawan tidak terdeteksi dari CV. Isi manual.';
            }

            if ($text === '') {
                $warnings[] = 'Tidak ada teks yang terbaca dari gambar. Coba foto yang lebih jelas, atau isi manual.';
            } elseif ($this->lowConfidenceRatio($allWords) > 0.4) {
                $warnings[] = 'Sebagian teks (kemungkinan tulisan tangan) kurang terbaca. Periksa kembali semua isian.';
            }

            return [
                'text' => $text,
                'fields' => $fields,
                'sources' => $sources,
                'warnings' => $warnings,
            ];
        } finally {
            $this->preprocessor->cleanup($temp);
        }
    }

    /**
     * Susun kata (dengan posisi) menjadi baris teks. Kata dikelompokkan menurut tinggi (y);
     * celah horizontal lebar ditandai " | " supaya kolom yang berjauhan tidak menyatu.
     *
     * @param array<int, array{text: string, left: int, top: int, width: int, height: int, conf: float}> $words
     * @return string[]
     */
    private function linesFromWords(array $words): array
    {
        $min = (float) config('ocr.min_confidence', 30);

        $words = array_values(array_filter(
            $words,
            fn ($w) => $w['conf'] >= $min && preg_match('/[\pL\pN]/u', $w['text'])
        ));

        if (! $words) {
            return [];
        }

        usort($words, fn ($a, $b) => $a['top'] <=> $b['top']);

        $rows = [];

        foreach ($words as $word) {
            $center = $word['top'] + $word['height'] / 2;
            $best = null;
            $bestDistance = INF;

            foreach ($rows as $index => $row) {
                $distance = abs($center - $row['center']);

                if ($distance <= max($row['height'], $word['height']) * 0.6 && $distance < $bestDistance) {
                    $best = $index;
                    $bestDistance = $distance;
                }
            }

            if ($best === null) {
                $rows[] = ['center' => $center, 'height' => (float) $word['height'], 'words' => [$word]];

                continue;
            }

            $count = count($rows[$best]['words']);
            $rows[$best]['center'] = ($rows[$best]['center'] * $count + $center) / ($count + 1);
            $rows[$best]['height'] = ($rows[$best]['height'] * $count + $word['height']) / ($count + 1);
            $rows[$best]['words'][] = $word;
        }

        usort($rows, fn ($a, $b) => $a['center'] <=> $b['center']);

        $lines = [];

        foreach ($rows as $row) {
            $rowWords = $row['words'];
            usort($rowWords, fn ($a, $b) => $a['left'] <=> $b['left']);

            $line = '';
            $previousRight = null;

            foreach ($rowWords as $word) {
                if ($previousRight !== null) {
                    $line .= ($word['left'] - $previousRight) > 3 * $row['height'] ? ' | ' : ' ';
                }

                $line .= $word['text'];
                $previousRight = $word['left'] + $word['width'];
            }

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @param string[] $primary
     * @param string[] $secondary
     * @return string[]
     */
    private function mergeLines(array $primary, array $secondary): array
    {
        $seen = [];

        foreach ($primary as $line) {
            $seen[$this->normalizeLine($line)] = true;
        }

        foreach ($secondary as $line) {
            $key = $this->normalizeLine($line);

            if ($key !== '' && ! isset($seen[$key])) {
                $primary[] = $line;
                $seen[$key] = true;
            }
        }

        return $primary;
    }

    private function normalizeLine(string $line): string
    {
        return preg_replace('/[^\pL\pN]/u', '', mb_strtolower($line));
    }

    private function lowConfidenceRatio(array $words): float
    {
        if (count($words) < 8) {
            return 0.0;
        }

        $low = count(array_filter($words, fn ($w) => $w['conf'] < 50));

        return $low / count($words);
    }

    /** Kata kunci (cocok seluruh kata, tanpa tanda baca di tepi). */
    private function keywordHits(array $words, string $regex): array
    {
        return array_values(array_filter($words, function ($w) use ($regex) {
            $text = trim($w['text'], " \t.:;,-|");

            return $w['conf'] >= 20 && preg_match($regex, $text);
        }));
    }

    private function readTotalFromZone(array $variants, array $words): ?float
    {
        $hits = $this->keywordHits($words, '/^(?:jumlah|total|tagihan|grand)$/iu');
        usort($hits, fn ($a, $b) => $b['top'] <=> $a['top']); // yang paling bawah dulu: biasanya total akhir

        // Maksimal 2 percobaan pada jalur terbaik agar proses tetap ringan.
        $image = $variants['red'] ?? $variants['gray'];
        foreach (array_slice($hits, 0, 2) as $hit) {
            $raw = $this->readZoneRightOf($image, $hit, '0123456789.,');
            $amounts = $raw ? $this->extractAmounts($raw, 500) : [];

            if ($amounts) {
                // Untuk zona di kanan label, nilai terakhir lebih sering merupakan nominal utuh.
                return (float) end($amounts);
            }
        }

        return null;
    }

    private function readNumberFromZone(array $variants, array $words): ?string
    {
        $hits = $this->keywordHits($words, '/^(?:no|nomor|invoice|inv|faktur|nota)$/iu');
        usort($hits, fn ($a, $b) => $a['top'] <=> $b['top']);

        // Maksimal 2 percobaan (jalur merah saja): nomor biasanya dicetak gelap, dan banyak
        // nota memang tidak punya nomor sehingga percobaan lebih banyak hanya membuang waktu.
        foreach (array_slice($hits, 0, 2) as $hit) {
            $maxZoneWidth = (int) round($hit['height'] * 16);
            $raw = $this->readZoneRightOf($variants['red'], $hit, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789/-.', $maxZoneWidth);

            foreach (preg_split('/\R/', (string) $raw) as $line) {
                if (preg_match('/(?:HP|WA|TELP|TLP)/i', $line)) {
                    continue;
                }

                $candidate = $this->cleanNumber($line);

                if ($candidate !== null) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function cleanNumber(string $raw): ?string
    {
        $raw = preg_replace('/\s+/', '', $raw);
        $raw = preg_replace('/^(?:NOMOR|NOTA|NO)[.\-]*/i', '', $raw);
        $raw = trim($raw, '.-/');

        $digits = preg_match_all('/\d/', $raw);

        // Sampah dari area non-angka (huruf dipaksa whitelist) dibuang: minimal separuh karakter harus angka.
        if ($digits < 2 || strlen($raw) > 30 || $digits < strlen($raw) / 2) {
            return null;
        }

        // Buang nomor HP/WA atau format tanggal murni yang terbaca sebagai nomor faktur.
        if (preg_match('/^(?:08\d{7,}|628\d{7,}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})$/', $raw)) {
            return null;
        }

        return $raw;
    }

    /**
     * Potong area di kanan sebuah kata (satu baris ke atas dan bawah), perbesar,
     * lalu OCR dengan whitelist karakter.
     */
    private function readZoneRightOf(string $image, array $word, string $whitelist, ?int $maxWidth = null): ?string
    {
        $size = @getimagesize($image);

        if (! $size) {
            return null;
        }

        $x = $word['left'] + $word['width'];
        // Tulisan tangan sering naik/turun dari garis cetak, jadi zonanya lebih tinggi dari kata kuncinya.
        $y = max(0, $word['top'] - (int) round($word['height'] * 1.8));
        $width = $size[0] - $x;
        if ($maxWidth !== null) {
            $width = min($width, $maxWidth);
        }
        $crop = $this->preprocessor->crop($image, $x, $y, $width, (int) round($word['height'] * 5));

        if (! $crop) {
            return null;
        }

        try {
            return $this->tesseract->text($crop, 6, $whitelist, 'eng');
        } finally {
            $this->preprocessor->cleanup([$crop]);
        }
    }

    /**
     * Tebak metadata dari teks OCR untuk CV Karyawan & Faktur.
     * $category boleh diisi kalau jenis dokumen sudah ditentukan (mis. dari pass 1 OCR).
     *
     * @return array{
     *     category_slug: string,
     *     title: string,
     *     entity_name: ?string,
     *     document_number: ?string,
     *     document_date: ?string,
     *     total_amount: ?float,
     *     payment_status: ?string
     * }
     */
    public function parse(string $text, ?string $category = null, array $words = []): array
    {
        $lines = collect(preg_split('/\R/u', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        $categorySlug = $category ?? $this->guessCategory($text);
        $isCv = $categorySlug === 'cv-karyawan';

        $entityName = $this->guessEntity($lines, $categorySlug, $text, $words);
        $phoneNumber = $isCv ? $this->guessPhoneNumber($text) : null;
        $email = $isCv ? $this->guessEmail($text) : null;
        $address = $isCv ? $this->guessAddress($lines, $text) : null;
        $documentNumber = $this->guessNumber($text, $categorySlug);
        $documentDate = $isCv ? $this->guessCvDate($text) : $this->guessDate($text);
        $dueDate = $isCv ? null : $this->guessDueDate($text);
        $totalAmount = $isCv ? 0.0 : $this->guessTotal($lines);
        $items = $isCv ? [] : $this->guessItems($lines);
        $title = $this->guessTitle($categorySlug, $entityName, $documentNumber);

        return [
            'category_slug' => $categorySlug,
            'title' => $title,
            'entity_name' => $entityName,
            'phone_number' => $phoneNumber,
            'email' => $email,
            'address' => $address,
            'document_number' => $documentNumber,
            'document_date' => $documentDate,
            'due_date' => $dueDate,
            'total_amount' => $totalAmount,
            'payment_status' => 'n/a',
            'items' => $items,
        ];
    }

    /**
     * Tebak jenis berkas: 'cv-karyawan' atau 'faktur'.
     *
     * Pakai skor, bukan satu kata kunci: faktur toko buku bisa memuat kata "pendidikan",
     * dan itu tidak boleh membuatnya dianggap CV. Seri → faktur.
     */
    public function guessCategory(string $text): string
    {
        $cv = 0;
        $faktur = 0;

        // Penanda kuat.
        if (preg_match('/curriculum\s*vitae|riwayat\s*hidup|\bresume\b|biodata|profil\s*pribadi|detail\s*data\s*pribadi/iu', $text)) {
            $cv += 3;
        }

        if (preg_match('/faktur|invoice|\binv\b|\bnota(?:\s+(?:penjualan|kontan|pembelian))?\b|kwitansi|kuitansi|tagihan|surat\s*jalan/iu', $text)) {
            $faktur += 3;
        }

        // Penanda pendukung (masing-masing +1).
        $cvSignals = [
            '/pendidikan|education/iu',
            '/lamaran\s*kerja|surat\s*lamaran|job\s*application/iu',
            '/pengalaman|experience|riwayat\s*(?:pekerjaan|pendidikan)/iu',
            '/keahlian|keterampilan|\bskills?\b|kemampuan/iu',
            '/tanggal\s*lahir|tempat[,\s]+tanggal|\bttl\b|date\s*of\s*birth|\bdob\b/iu',
            '/jenis\s*kelamin|gender|status\s*(?:perkawinan|pernikahan|visa)|pernikahan|perkawinan|\bagama\b|kewarganegaraan/iu',
            '/data\s*(?:pribadi|diri)|informasi\s*kontak|personal\s*(?:data|information|details)|tentang\s*saya|about\s*me|\bprofil\b|\bringkasan\b|\bkontak\b|\bhobi\b/iu',
            '/universitas|institut|politeknik|\b(?:sma|smk|smp|s1|s2|d3)\b|\bipk\b|\bgpa\b|sarjana|magister|diploma/iu',
            '/organisasi|pelatihan|sertifikat|referensi|portofolio|portfolio|fresh\s*graduate|\bmagang\b|lulusan/iu',
            '/\b(?:S\.H|S\.Kom|S\.Pd|S\.E|S\.T|S\.Sos|M\.H|M\.M|M\.Kom|A\.Md)\b/',
            '/@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
        ];

        $fakturSignals = [
            '/\b(?:qty|jumlah|total|sub\s*total|subtotal|grand\s*total)\b/iu',
            '/\b(?:harga|price|satuan|pcs|unit|dosen|slop|lusin|rim|pak|pack)\b/iu',
            '/\b(?:ppn|pajak|tax|diskon|discount|dpp)\b/iu',
            '/\b(?:rp|idr)\.?\s*\d/iu',
            '/\d{1,3}(?:\.\d{3})+/',
            '/\b(?:lunas|paid|belum\s*lunas|tunai|kasir|jatuh\s*tempo|kembalian|hormat\s*kami|diterima\s*oleh)\b/iu',
        ];

        foreach ($cvSignals as $pattern) {
            $cv += preg_match($pattern, $text) ? 1 : 0;
        }

        foreach ($fakturSignals as $pattern) {
            $faktur += preg_match($pattern, $text) ? 1 : 0;
        }

        return $cv > $faktur ? 'cv-karyawan' : 'faktur';
    }

    /**
     * Tanggal dokumen CV. Tanggal lahir bukan tanggal dokumen, jadi baris "TTL / Tanggal Lahir"
     * dilewati. Yang tersisa biasanya tanggal surat/tanda tangan ("Kediri, 12 Januari 2026"),
     * atau null kalau memang tidak ada.
     */
    private function guessCvDate(string $text): ?string
    {
        $withoutBirth = implode("\n", array_filter(
            preg_split('/\R/u', $text),
            fn ($line) => ! preg_match('/lahir|\bttl\b|\bborn\b|birth|\bdob\b/iu', $line)
        ));

        return $this->guessDate($withoutBirth);
    }

    private function guessTitle(string $category, ?string $entityName, ?string $docNumber): string
    {
        if ($category === 'cv-karyawan') {
            return $entityName ? "CV - {$entityName}" : "CV Karyawan";
        }

        if ($docNumber) {
            return "Faktur No. {$docNumber}";
        }

        return $entityName ? "Faktur - {$entityName}" : "Faktur Transaksi";
    }

    private function guessEntity($lines, string $category = 'faktur', string $text = '', array $words = []): ?string
    {
        // ── KASUS 1: CV KARYAWAN (Cari Nama Pelamar / Kandidat) ──
        if ($category === 'cv-karyawan') {

            // A) Label eksplisit terlebih dahulu: "Nama Lengkap / Full Name / Nama :"
            //    Paling andal karena konteksnya jelas (hindari "Nama Perusahaan/Sekolah").
            $labelPatterns = [
                '/(?:^|\n)\s*(?:nama\s*lengkap|full\s*name)(?!\s+(?:perusahaan|toko|sekolah|universitas|instansi|kantor|bank|ibu|ayah|orang\s*tua|wali|produk|barang))[ \t|]*[:.\-|]{0,3}[ \t|]*([^\n\r|]{3,70})/iu',
                '/(?:^|\n)\s*nama(?!\s+(?:perusahaan|toko|sekolah|universitas|instansi|kantor|bank|ibu|ayah|orang\s*tua|wali|produk|barang))[ \t|]*[:.\-|]{0,3}[ \t|]*([^\n\r|]{3,70})/iu',
                '/(?:^|\n)\s*(?:pelamar|kandidat|applicant)[ \t|]*[:.\-|]{0,3}[ \t|]*([^\n\r|]{3,60})/iu',
            ];
            foreach ($labelPatterns as $pat) {
                if (preg_match($pat, $text, $match)) {
                    $name = $this->sanitizeName(trim($match[1]));
                    if ($name !== null) {
                        return $name;
                    }
                }
            }

            // A0) Font-size heuristic: nama di CV kreatif hampir selalu teks terbesar
            //     (tinggi piksel kata >> median). Mendukung nama 2 baris (mis. "Galih\nMandira").
            if ($words) {
                $fontName = $this->guessNameByFontSize($words);
                if ($fontName !== null) {
                    return $fontName;
                }
            }

            // B) Scan baris 1-10: lewati header/judul, ambil baris "nama orang"
            $skipPattern = '/^(?:curriculum\s*vitae|daftar\s*riwayat\s*hidup|riwayat\s*hidup|resume|biodata'
                . '|profil[e]?|data\s*pribadi|detail\s*data\s*pribadi|personal\s*(?:data|info(?:rmation)?|detail)'
                . '|tentang\s*saya|about\s*me|ringkasan'
                . '|pendidikan|pengalaman|keahlian|keterampilan|skills?|referensi'
                . '|organisasi|pelatihan|sertifikat'
                . '|permohonan|surat\s*(?:lamaran|keterangan|izin)|aplikasi\s*kerja'
                . '|kepada|yth\.?|perihal|hal\s*[:.] )/iu';

            foreach ($lines->take(10) as $line) {
                if (preg_match($skipPattern, $line)) {
                    continue;
                }
                // Lewati baris yang jelas bukan nama orang
                if (preg_match('/\d{4,}|[@#&*()\[\]]|(?:jl\b|rt\/?rw|telp|telepon|email|hp\b|wa\b|instagram|linkedin|indonesia)/iu', $line)) {
                    continue;
                }

                $clean = $this->cleanEntity($line);
                if (! $clean) {
                    continue;
                }

                $name = $this->sanitizeName($clean);
                if ($name !== null) {
                    return $name;
                }
            }

            // C) Fallback teks bebas: "oleh / dari / by [Nama]"
            if (preg_match('/(?:oleh|by|dari)\s*[:.|\-]?\s*([A-Za-z][A-Za-z\s.\',]{2,50})/iu', $text, $match)) {
                $name = $this->sanitizeName(trim($match[1]));
                if ($name !== null) {
                    return $name;
                }
            }

            // Jangan jatuh ke logika faktur
            return null;
        }

        // ── KASUS 2: FAKTUR / INVOICE (Cari Nama Perusahaan / Supplier / Klien) ──
        // 1) Baris dengan awalan badan usaha: UD., PT., CV., TB., Toko, Koperasi.
        foreach ($lines->take(10) as $line) {
            if (preg_match('/\b(?:UD|PT|CV|PD|TB)\b\.?\s*\pL|(?i:\b(?:toko|koperasi)\s+\pL)/u', $line)) {
                $clean = $this->cleanEntity($line);

                if ($clean !== null) {
                    return $clean;
                }
            }
        }

        // 2) Cadangan: baris awal yang tampak seperti nama (bukan judul, tanggal, atau angka).
        foreach ($lines->take(6) as $line) {
            $letters = preg_match_all('/\pL/u', $line);
            $digits = preg_match_all('/\d/', $line);

            if ($letters < 3
                || $digits > $letters
                || preg_match('/^(nota|faktur|invoice|struk|kwitansi|tanggal|tgl|no\b|nomor|kasir|curriculum|resume)/iu', $line)
                || preg_match('/\d{1,2}\s+[a-z]{3,9}\.?\s+\d{4}/iu', $line)) {
                continue;
            }

            $clean = $this->cleanEntity($line);

            if ($clean !== null) {
                return $clean;
            }
        }

        return null;
    }

    private function cleanEntity(string $line): ?string
    {
        // Ambil kolom paling kiri saja (kolom lain dipisah " | "), lalu buang "Tgl. ..." dan artefak logo di awal.
        $line = explode(' | ', $line)[0];
        $line = preg_replace('/^(?:[A-Za-z0-9]{1,2}[)\]>]|\([A-Za-z0-9])\s+/u', '', $line);
        $line = preg_replace('/\s+(?:tgl|tanggal)\b.*$/iu', '', $line);
        $clean = trim(preg_replace('/^[^\pL\pN]+|[^\pL\pN.)]+$/u', '', $line));

        return $clean !== '' ? mb_substr($clean, 0, 255) : null;
    }


    /**
     * Deteksi nama dari data kata Tesseract menggunakan ukuran font (tinggi piksel).
     *
     * Strategi:
     *   - Hitung median tinggi kata di halaman.
     *   - Kata dengan tinggi > 1.35× median = kemungkinan judul/nama besar.
     *   - Kelompokkan kata-kata besar yang berdekatan secara horizontal ke satu baris,
     *     serta gabungkan 2 baris berurutan yang sejajar di bagian atas (nama bertumpuk).
     *   - Ambil kelompok terbesar teratas, validasi sebagai nama orang.
     */
    private function guessNameByFontSize(array $words): ?string
    {
        // Filter: confidence cukup, ada huruf
        $words = array_values(array_filter(
            $words,
            fn ($w) => $w['conf'] >= 35 && preg_match('/[\pL]/u', $w['text'])
        ));

        if (count($words) < 4) {
            return null;
        }

        // Hitung median tinggi kata & estimasi tinggi halaman
        $heights = array_column($words, 'height');
        sort($heights);
        $median = $heights[(int) (count($heights) / 2)];
        $maxTop = max(array_map(fn ($w) => $w['top'] + $w['height'], $words));

        // Kata "besar" = tinggi > 1.35× median dan hanya huruf (bukan angka/simbol)
        $large = array_values(array_filter(
            $words,
            fn ($w) => $w['height'] > $median * 1.35
                && preg_match('/^[\pL\s.\',\-]+$/u', $w['text'])
                && mb_strlen($w['text']) >= 2
        ));

        if (! $large) {
            return null;
        }

        // Urutkan: atas → bawah, kiri → kanan, lalu buang duplikat dari gabungan Pass 1 & Pass 2
        usort($large, fn ($a, $b) => $a['top'] <=> $b['top'] ?: $a['left'] <=> $b['left']);
        $deduped = [];
        foreach ($large as $word) {
            $duplicate = false;
            foreach ($deduped as $kept) {
                if (mb_strtolower($kept['text']) === mb_strtolower($word['text'])
                    && abs($kept['top'] - $word['top']) <= max($kept['height'], $word['height']) * 0.6
                    && abs($kept['left'] - $word['left']) <= max($kept['width'], $word['width']) * 0.6
                ) {
                    $duplicate = true;
                    break;
                }
            }
            if (! $duplicate) {
                $deduped[] = $word;
            }
        }
        $large = $deduped;

        // Kelompokkan ke baris berdasarkan kedekatan vertikal
        $rows = [];
        foreach ($large as $word) {
            $wCenter = $word['top'] + $word['height'] / 2;
            $placed  = false;

            foreach ($rows as &$row) {
                if (abs($wCenter - $row['center']) <= max($row['height'], $word['height']) * 0.8) {
                    $n = count($row['words']);
                    $row['center'] = ($row['center'] * $n + $wCenter) / ($n + 1);
                    $row['height'] = max($row['height'], $word['height']);
                    $row['left'] = min($row['left'], $word['left']);
                    $row['right'] = max($row['right'], $word['left'] + $word['width']);
                    $row['words'][] = $word;
                    $placed = true;
                    break;
                }
            }
            unset($row);

            if (! $placed) {
                $rows[] = [
                    'center' => $wCenter,
                    'height' => (float) $word['height'],
                    'left' => $word['left'],
                    'right' => $word['left'] + $word['width'],
                    'words' => [$word],
                ];
            }
        }

        // Urutkan baris: paling atas dulu
        usort($rows, fn ($a, $b) => $a['center'] <=> $b['center']);

        $cvHeadings = '/^(?:curriculum\s*vitae|daftar\s*riwayat(?:\s*hidup)?|riwayat\s*hidup|resume|biodata|profil[e]?'
            . '|data\s*pribadi|detail\s*data\s*pribadi|tentang\s*saya|about\s*me|personal\s*(?:data|info)'
            . '|pendidikan|pengalaman(?:\s*kerja)?|keahlian|keterampilan|skills?|contact|kontak|ringkasan)$/iu';

        $rowText = function (array $row): string {
            $rowWords = $row['words'];
            usort($rowWords, fn ($a, $b) => $a['left'] <=> $b['left']);

            return trim(implode(' ', array_column($rowWords, 'text')));
        };

        $rowCount = count($rows);
        for ($i = 0; $i < $rowCount; $i++) {
            $line = $rowText($rows[$i]);

            if (preg_match($cvHeadings, $line)) {
                continue;
            }

            // Coba gabungkan 2 baris nama bertumpuk di area atas (mis. "Galih" + "Mandira", "FITRI" + "ANNISA")
            if ($i + 1 < $rowCount && $rows[$i]['center'] < $maxTop * 0.4) {
                $next = $rows[$i + 1];
                $nextLine = $rowText($next);
                $maxH = max($rows[$i]['height'], $next['height']);
                $minH = min($rows[$i]['height'], $next['height']);
                $vGap = $next['center'] - $rows[$i]['center'];
                $hClose = abs($rows[$i]['left'] - $next['left']) <= $maxH * 4
                    || ($next['left'] <= $rows[$i]['right'] && $next['right'] >= $rows[$i]['left']);

                if ($minH > 0
                    && ($maxH / $minH) <= 1.5
                    && $vGap <= $maxH * 2.2
                    && $hClose
                    && ! str_contains($line, ' ')
                    && ! str_contains($nextLine, ' ')
                    && ! preg_match($cvHeadings, $nextLine)
                ) {
                    $combined = mb_convert_case($line . ' ' . $nextLine, MB_CASE_TITLE, 'UTF-8');
                    $name = $this->sanitizeName($combined);
                    if ($name !== null) {
                        return $name;
                    }
                }
            }

            // ALL CAPS diperbolehkan (umum di CV kreatif: "BUDI SANTOSO")
            $normalized = mb_convert_case($line, MB_CASE_TITLE, 'UTF-8');
            $name = $this->sanitizeName($normalized);

            if ($name !== null) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Validasi dan bersihkan nama orang dari OCR.
     * Nama valid: hanya huruf, spasi, titik (gelar), koma, apostrof.
     * Minimal 2 kata (ada spasi), panjang 3-80 karakter.
     */
    private function sanitizeName(string $raw): ?string
    {
        // Buang artefak angka/simbol ikon di awal (mis. "3 1 Ahmad Rudi S.H., M.H")
        $raw = preg_replace('/^(?:[\d\W_]{1,3}\s+)+/u', '', $raw);
        $raw = explode('|', $raw)[0];
        // Potong setelah koma hanya jika bukan gelar akademik (mis. ", S.H., M.H" dipertahankan).
        if (preg_match('/,\s*(?!\s*(?:S\.|M\.|A\.Md|Dr|Ir|Ph\.?D|SE|SH|ST|MM|MH)\b)/iu', $raw, $m, PREG_OFFSET_CAPTURE)) {
            $raw = substr($raw, 0, $m[0][1]);
        }
        $raw = trim($raw, " \t.,;:-");

        // Minimal hanya huruf, spasi, titik, koma, strip, apostrof
        if (! preg_match('/^[A-Za-z][A-Za-z .,\'\-]{2,79}$/', $raw)) {
            return null;
        }

        // Minimal 2 kata (nama depan + belakang atau nama + gelar) dan minimal ada 1 kata >= 3 huruf
        $words = preg_split('/\s+/', $raw);
        if (count($words) < 2 || count($words) > 6) {
            return null;
        }
        if (! array_filter($words, fn ($w) => mb_strlen(preg_replace('/[^A-Za-z]/', '', $w)) >= 3)) {
            return null;
        }

        // Jangan kembalikan kata yang jelas bukan nama orang / judul bagian CV / jabatan pekerjaan
        if (preg_match('/(?:curriculum|vitae|resume|biodata|riwayat|pendidikan|pengalaman|keahlian|keterampilan|kemampuan|permohonan|telepon|handphone|tanggal|alamat|jenis\s*kelamin|\bstatus\b|pernikahan|perkawinan|data\s*pribadi|detam\s*daa|surat\s*(?:izin|keterangan)|karyawati|karyawan|pelajar|magang|staf\b|staff\b|pramuniaga|administrasi|fresh\s*graduate|ringkasan|tentang\s*saya|about\s*me|informasi\s*teknologi|pengoperasian|bahasa)/iu', $raw)) {
            return null;
        }

        return mb_substr($raw, 0, 100);
    }


    /**
     * Tebak nomor HP / WhatsApp pelamar dari teks CV.
     */
    private function guessPhoneNumber(string $text): ?string
    {
        // 1) Nomor dengan label eksplisit: "Handphone / No. HP / Telp / WA / Phone : ..."
        if (preg_match('/(?:handphone|no\.?\s*hp|\bhp\b|telepon|telp|phone|\bwa\b|whatsapp|mobile|kontak)[ \t|]*[:.\-]?[ \t|]*([0-9+\s\-]{8,24})/iu', $text, $m)) {
            $clean = preg_replace('/[^\d+]/', '', $m[1]);
            // Perbaiki misread OCR ":08..." / "|08..." menjadi "108..." dan "+62..." menjadi "162..."
            if (preg_match('/^1(08[1-9]\d{7,11})$/', $clean, $fix)) {
                $clean = $fix[1];
            } elseif (preg_match('/^1(628\d{7,12})$/', $clean, $fix)) {
                $clean = '+' . $fix[1];
            }
            if (strlen($clean) >= 8 && strlen($clean) <= 16) {
                return $clean;
            }
        }

        // 2) Nomor HP standar Indonesia: 08xxx (10 - 13 digit) atau misread 108xxx setelah pemisah
        if (preg_match('/\b(08[1-9][0-9\s\-]{7,13})\b/', $text, $m)) {
            $clean = preg_replace('/[^\d]/', '', $m[1]);
            if (strlen($clean) >= 10 && strlen($clean) <= 13) {
                return $clean;
            }
        }

        // 3) Format internasional +62 xxx (termasuk +62-822..., +62 11003848, atau misread 162-8xx)
        if (preg_match('/(?<!\d)(\+?62[\s\-]?[1-9][0-9\s\-]{6,14})(?!\d)/', $text, $m)) {
            $clean = preg_replace('/[^\d+]/', '', $m[1]);
            if (! str_starts_with($clean, '+')) {
                $clean = '+' . $clean;
            }
            if (strlen($clean) >= 10 && strlen($clean) <= 16) {
                return $clean;
            }
        }

        if (preg_match('/(?<!\d)1(62[\s\-]?8[0-9\s\-]{7,13})(?!\d)/', $text, $m)) {
            $clean = '+' . preg_replace('/[^\d]/', '', $m[1]);
            if (strlen($clean) >= 11 && strlen($clean) <= 15) {
                return $clean;
            }
        }

        return null;
    }

    /**
     * Tebak alamat email pelamar dari teks CV.
     */
    private function guessEmail(string $text): ?string
    {
        // Cari pola email standar: user@domain.tld
        if (preg_match('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/', $text, $m)) {
            $email = trim(mb_strtolower($m[0]));
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return mb_substr($email, 0, 150);
            }
        }

        // Perbaiki spasi di sekitar '@' atau koma sebelum TLD pada baris berlabel email
        foreach (preg_split('/\R/u', $text) as $line) {
            if (! preg_match('/(?:e[\s\-]?mail|@|gmail|yahoo|hotmail|outlook)/iu', $line)) {
                continue;
            }
            $normalized = preg_replace('/\s*@\s*/', '@', $line);
            $normalized = preg_replace('/,(com|co\.id|id|net|org|ac\.id)\b/i', '.$1', $normalized);
            if (preg_match('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/', $normalized, $m)) {
                $email = trim(mb_strtolower($m[0]));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return mb_substr($email, 0, 150);
                }
            }
        }

        return null;
    }

    /**
     * Tebak alamat tempat tinggal pelamar dari baris teks CV.
     */
    private function guessAddress($lines, string $text): ?string
    {
        $lineList = $lines instanceof \Illuminate\Support\Collection ? $lines->values()->all() : array_values((array) $lines);
        $stopLabel = '/^(?:handphone|hp|no\.?\s*hp|telepon|telp|phone|wa|whatsapp|email|e[\s\-]?mail|status|agama|jenis\s*kelamin|tempat|tanggal|ttl|tinggi|berat|pendidikan|education|pengalaman|experience|keahlian|keterampilan|kemampuan|skills?|ringkasan|summary|profil|tentang|about|hobi|bahasa|organisasi|sertifikat|referensi|kontak|contact|www\.|http|\b(?:pt|cv)\b)/iu';

        // 1) Label eksplisit: "Alamat / Address / Domisili : ..." (termasuk baris lanjutan Kel./Kec./Kota)
        foreach ($lineList as $idx => $line) {
            if (preg_match('/(?:alamat|address|domisili|tempat\s*tinggal)[ \t|]*[:.\-]?[ \t|]*([^\n\r]{6,180})/iu', $line, $m)) {
                $addr = trim($m[1]);
                $addr = preg_replace('/\s*[,|]\s*(?:telepon|telp|email|hp|wa|agama|pendidikan|phone).*/iu', '', $addr);
                $addr = trim($addr, " \t.:;,-|");

                // Cek baris berikutnya jika masih merupakan kelanjutan alamat (Kel./Kec./Kota/Kode Pos)
                if (isset($lineList[$idx + 1])) {
                    $next = trim($lineList[$idx + 1], " \t.:;,-|");
                    if ($next !== ''
                        && ! preg_match($stopLabel, $next)
                        && ! preg_match('/\.(?:com|co\.id|id|net|org)\b/iu', $next)
                        && (preg_match('/^(?:kel\.?|kec\.?|kab\.?|kota|prov|rt\b|rw\b|desa|dusun|indonesia|\d{5}\b)/iu', $next) || mb_strlen($next) <= 28 && ! preg_match('/\d{4}/', $next))
                    ) {
                        $addr .= ', ' . $next;
                    }
                }

                if (mb_strlen($addr) >= 6) {
                    return mb_substr($addr, 0, 255);
                }
            }
        }

        // 2) Scan baris indikator alamat khas Indonesia/Inggris (Jl., Jalan, Gg., RT/RW, St., Kota, Indonesia)
        foreach ($lineList as $idx => $line) {
            $clean = preg_replace('/\s*(?:phone|telp|hp|wa|email)\s*[:.\-]?.*$/iu', '', $line);
            $clean = explode(' | ', $clean);
            foreach ($clean as $part) {
                $part = trim(preg_replace('/^(?:alamat|address)\s*[:.\-]?\s*/iu', '', $part));
                // Buang angka ikon 1 digit di depan nama kota (mis. "9 Medan, Indonesia")
                $part = preg_replace('/^\d\s+(?=[A-Z])/u', '', $part);
                $part = trim($part, " \t.:;,-|&");

                if (preg_match('/\b(?:jl\.?|jln\.?|jalan|gang|gg\.?|rt\s*\/?\s*rw|kel\.?|kelurahan|kec\.?|kecamatan|kab\.?|kabupaten|perum(?:ahan)?|komplek|blok|desa|dusun|st\.|street|ave\.?|avenue|road|rd\.?)\b/iu', $part)
                    || preg_match('/^[A-Za-z\s]{3,30},\s*Indonesia$/iu', $part)
                ) {
                    if (isset($lineList[$idx + 1])) {
                        $next = trim($lineList[$idx + 1], " \t.:;,-|");
                        if ($next !== ''
                            && ! preg_match($stopLabel, $next)
                            && ! preg_match('/\.(?:com|co\.id|id|net|org)\b/iu', $next)
                            && mb_strlen($next) <= 28
                            && ! preg_match('/\d{4}|@/', $next)
                        ) {
                            $part .= ', ' . $next;
                        }
                    }

                    if (mb_strlen($part) >= 8 && mb_strlen($part) <= 250) {
                        return $part;
                    }
                }
            }
        }

        return null;
    }

    private function guessNumber(string $text, string $category = 'faktur'): ?string
    {
        // ── KASUS 1: CV KARYAWAN ──
        // Nomor berkas CV TIDAK memakai nomor HP/WA.
        // Hanya baca NIK KTP resmi 16 digit jika tertera, selain itu kosongkan
        // agar otomatis digenerate nomor registrasi unik berbasis ID berkas.
        if ($category === 'cv-karyawan') {
            if (preg_match('/(?:nik|no\.?\s*ktp)\s*[:.\-]?\s*([0-9\s\-]{16,22})/iu', $text, $m)) {
                $clean = preg_replace('/[^\d]/', '', $m[1]);
                if (strlen($clean) === 16) {
                    return $clean;
                }
            }

            $nikClean = preg_replace('/[\s\-.]/', '', $text);
            if (preg_match('/\b(\d{16})\b/', $nikClean, $m)) {
                return $m[1];
            }

            return null;
        }

        // ── KASUS 2: FAKTUR (Cari Nomor Faktur / Invoice) ──
        // Pisahkan kolom per baris terlebih dahulu agar "Jl. Melati No. 12 | No: NP-2026-0231"
        // tetap mempertahankan kolom kanan yang berisi nomor faktur.
        $segments = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            $parts = array_map('trim', explode(' | ', $line));
            $count = count($parts);
            for ($i = 0; $i < $count; $i++) {
                $seg = $parts[$i];
                if (preg_match('/\b(?:blok|jl|jalan|lt|los|telp|tlp|rt|rw|npwp)\b/iu', $seg)) {
                    continue;
                }
                if (preg_match('/^(?:nomor|no\.?|invoice|inv\.?|faktur|nota(?:\s+nomor)?)$/iu', $seg) && isset($parts[$i + 1])) {
                    $segments[] = $seg . ' ' . $parts[$i + 1];
                    continue;
                }
                $segments[] = $seg;
            }
        }

        // Gunakan spasi horizontal saja ([ \t]) agar tidak melompat ke baris berikutnya.
        $pattern = '/\b(?:nomor|no\b\.?|invoice|inv\b\.?|faktur|nota(?:\s+nomor)?)(?:[ \t]+(?:faktur|invoice|nota|surat|nomor|pesanan|order))?[ \t]*[:.#\-]?[ \t]*([A-Z0-9][A-Z0-9\/\-\.]{2,})/iu';

        foreach ($segments as $seg) {
            // Hindari judul dokumen seperti "NOTA PENJUALAN", "NOTA KONTAN", dan baris HP/WA.
            if (preg_match('/\b(?:nota\s+(?:penjualan|kontan|pembelian|barang)|hp\/wa|whatsapp)\b/iu', $seg)) {
                continue;
            }

            if (preg_match_all($pattern, $seg, $matches)) {
                foreach ($matches[1] as $candidate) {
                    $candidate = rtrim($candidate, '.-/');
                    if (preg_match('/^(?:08\d{7,}|628\d{7,}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})$/', $candidate)) {
                        continue;
                    }
                    if (strlen($candidate) >= 3 && preg_match('/\d/', $candidate)) {
                        return mb_substr($candidate, 0, 100);
                    }
                }
            }
        }

        return null;
    }

    private function guessDate(string $text): ?string
    {
        $months = [
            'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6,
            'jul' => 7, 'agu' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10,
            'oct' => 10, 'nov' => 11, 'nop' => 11, 'des' => 12, 'dec' => 12, 'may' => 5,
        ];

        // Abaikan baris jatuh tempo saat mencari tanggal dokumen utama.
        $filtered = implode("\n", array_filter(
            preg_split('/\R/u', $text),
            fn ($line) => ! preg_match('/jatuh\s*tempo|due\s*date|batas\s*pembayaran/iu', $line)
        ));

        $minYear = 1980;
        $maxYear = (int) date('Y') + 5;

        // 12 Januari 2026 / 12 Jan 2026 / 20 Juli, 2026
        if (preg_match('/\b(\d{1,2})\s+([a-z]{3,9})[.,]?\s+(\d{4})\b/iu', $filtered, $m)) {
            $year = (int) $m[3];
            $month = $months[mb_strtolower(mb_substr($m[2], 0, 3))] ?? null;

            if ($month && $year >= $minYear && $year <= $maxYear && checkdate($month, (int) $m[1], $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $m[1]);
            }
        }

        // 2026-01-12
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $filtered, $m)) {
            $year = (int) $m[1];
            if ($year >= $minYear && $year <= $maxYear && checkdate((int) $m[2], (int) $m[3], $year)) {
                return "{$m[1]}-{$m[2]}-{$m[3]}";
            }
        }

        // 12/01/2026, 12-01-26, 12.01.2026 (urutan hari-bulan-tahun)
        if (preg_match_all('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})\b/', $filtered, $all, PREG_SET_ORDER)) {
            foreach ($all as $m) {
                $year = (int) $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3];

                if ($year >= $minYear && $year <= $maxYear && checkdate((int) $m[2], (int) $m[1], $year)) {
                    return Carbon::create($year, (int) $m[2], (int) $m[1])->format('Y-m-d');
                }
            }
        }

        return null;
    }

    private function guessDueDate(string $text): ?string
    {
        $lines = preg_split('/\R/u', $text);
        foreach ($lines as $i => $line) {
            if (! preg_match('/jatuh\s*tempo|due\s*date|batas\s*pembayaran/iu', $line)) {
                continue;
            }
            $snippet = $line . (isset($lines[$i + 1]) ? ' ' . $lines[$i + 1] : '');
            $months = [
                'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6,
                'jul' => 7, 'agu' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10,
                'oct' => 10, 'nov' => 11, 'nop' => 11, 'des' => 12, 'dec' => 12, 'may' => 5,
            ];
            if (preg_match('/\b(\d{1,2})\s+([a-z]{3,9})[.,]?\s+(\d{4})\b/iu', $snippet, $m)) {
                $month = $months[mb_strtolower(mb_substr($m[2], 0, 3))] ?? null;
                if ($month && checkdate($month, (int) $m[1], (int) $m[3])) {
                    return sprintf('%04d-%02d-%02d', $m[3], $month, $m[1]);
                }
            }
            if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $snippet, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return "{$m[1]}-{$m[2]}-{$m[3]}";
            }
            if (preg_match('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})\b/', $snippet, $m)) {
                $year = (int) $m[3] < 100 ? 2000 + (int) $m[3] : (int) $m[3];
                if (checkdate((int) $m[2], (int) $m[1], $year)) {
                    return Carbon::create($year, (int) $m[2], (int) $m[1])->format('Y-m-d');
                }
            }
        }

        return null;
    }

    private function guessTotal($lines): ?float
    {
        // Tingkat 1: "total / jumlah". Tingkat 2: "bayar / tagihan" (dipakai hanya jika tingkat 1 kosong,
        // karena uang yang dibayar bisa lebih besar dari total).
        $tiers = [
            '/grand\s*total|total|jumlah/iu',
            '/tagihan|bayar|amount/iu',
        ];

        foreach ($tiers as $keywords) {
            $candidates = [];

            foreach ($lines as $i => $line) {
                if (! preg_match($keywords, $line) || preg_match('/qty|item|\bkembali(?:an)?\b|banyak|sub\s*total/iu', $line)) {
                    continue;
                }

                $amounts = $this->extractAmounts($line);

                // Angka kadang jatuh di baris berikutnya; hanya dipakai kalau baris itu murni angka.
                if (! $amounts && isset($lines[$i + 1]) && ! preg_match('/\pL{3,}/u', $lines[$i + 1])) {
                    $amounts = $this->extractAmounts($lines[$i + 1]);
                }

                array_push($candidates, ...$amounts);
            }

            if ($candidates) {
                // Utamakan kandidat terakhir sesuai urutan baca, bukan otomatis nominal terbesar.
                // Nominal terbesar dapat berupa uang tunai atau kembalian, bukan total dokumen.
                return (float) end($candidates);
            }
        }

        // Cadangan: angka terbesar berformat ribuan (mis. 530.000) di seluruh teks,
        // abaikan baris identitas/kode seperti NPWP, NIK, ISBN, Telp, atau rekening.
        $all = [];

        foreach ($lines as $line) {
            if (preg_match('/\b(?:npwp|nik|isbn|telp|telepon|hp|wa|fax|rekening|no\.?\s*rek)\b|978-/iu', $line)) {
                continue;
            }

            preg_match_all('/\d{1,3}(?:[.,]\d{3})+/', $line, $m);

            foreach ($m[0] as $raw) {
                $value = $this->parseAmount($raw);

                if ($value >= 500 && $value < 10000000000) {
                    $all[] = $value;
                }
            }
        }

        return $all ? max($all) : null;
    }

    /**
     * Ekstrak rincian barang dari baris teks faktur/nota tanpa memanggil Tesseract ulang.
     *
     * @return array<int, array{item_name: string, quantity: int, unit_price: float}>
     */
    private function guessItems($lines): array
    {
        $lineList = $lines instanceof \Illuminate\Support\Collection ? $lines->values()->all() : array_values((array) $lines);
        $skipPattern = '/\b(?:sub\s*total|subtotal|grand\s*total|\btotal\b|\bjumlah\b|diskon|discount|\bppn\b|\bpajak\b|\btax\b|tunai|bayar|dibayar|kembali(?:an)?|uang\s*muka|\bdp\b|npwp|telp|telepon|\bhp\b|\bwa\b|nota\b|faktur|invoice|tanggal|\btgl\b|kasir|pelanggan|konsumen|pemesan|alamat|terima\s*kasih|hormat\s*kami|diterima|perhatian|nama\s*barang|harga\s*satuan|cara\s*bayar|tanda\s*terima)\b/iu';

        $items = [];
        $count = count($lineList);

        for ($i = 0; $i < $count; $i++) {
            $line = $lineList[$i];

            if (preg_match($skipPattern, $line)) {
                continue;
            }

            // Pola 1 (2 baris struk kasir): Baris i = Nama barang, Baris i+1 = "2 SLOP x 7.500 | 15.000"
            if (isset($lineList[$i + 1])
                && ! preg_match('/\d{1,3}(?:[.,]\d{3})+/', $line)
                && preg_match('/\pL{3,}/u', $line)
                && preg_match('/^(\d{1,4})\s*(?:[a-zA-Z]{1,12}\s+)?[x×\*]\s*([0-9][0-9.,]*)/iu', $lineList[$i + 1], $m)
            ) {
                $qty = max(1, (int) $m[1]);
                $price = $this->parseAmount($m[2]);
                $name = trim(preg_replace('/^\d+\s*\|\s*/', '', explode(' | ', $line)[0]), " \t.:;,-|");

                if ($price >= 100 && mb_strlen($name) >= 2 && ! preg_match($skipPattern, $name)) {
                    $items[] = [
                        'item_name' => mb_substr($name, 0, 255),
                        'quantity' => $qty,
                        'unit_price' => $price,
                    ];
                    $i++;
                    continue;
                }
            }

            // Pola 2 (1 baris tabel dipisah "|"): [qty |] nama_barang | [qty unit |] harga | [subtotal]
            if (! str_contains($line, '|')) {
                continue;
            }

            $cols = array_values(array_filter(array_map('trim', preg_split('/\s*\|\s*/', $line)), fn ($c) => $c !== ''));
            if (count($cols) < 2) {
                continue;
            }

            $amounts = [];
            $textCols = [];
            $qty = null;

            foreach ($cols as $idx => $col) {
                // Kolom pertama berupa angka kecil (1..999) = Qty
                if ($idx === 0 && preg_match('/^\d{1,3}$/', $col)) {
                    $qty = max(1, (int) $col);
                    continue;
                }
                // Kolom qty dengan satuan (mis. "5 pcs", "3 pak")
                if (preg_match('/^(\d{1,4})\s*(?:pcs|unit|pak|pack|buah|biji|dos|dosen|rim|slop|lusin|kg|gr|btl|botol|set|box|dus|roll|lembar|lbr)\b/iu', $col, $qm)) {
                    $qty = max(1, (int) $qm[1]);
                    continue;
                }

                // Kolom harga/nominal berformat ribuan atau Rp
                $cleanMoney = preg_replace('/^(?:rp|idr)\.?\s*/iu', '', $col);
                if (preg_match('/^\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{1,2})?$/', $cleanMoney)) {
                    $val = $this->parseAmount($cleanMoney);
                    if ($val >= 100) {
                        $amounts[] = $val;
                    }
                    continue;
                }

                if (preg_match('/\pL{3,}/u', $col)) {
                    $textCols[] = $col;
                }
            }

            if (! $textCols || ! $amounts) {
                continue;
            }

            // Lewati baris ISBN buku
            $itemName = trim(preg_replace('/^\d{3}-\d+-\d+-\d+-\d+\s*/', '', $textCols[0]), " \t.:;,-|");
            if (mb_strlen($itemName) < 3 || preg_match($skipPattern, $itemName) || preg_match('/^\d{3}-\d+/', $textCols[0])) {
                continue;
            }

            $unitPrice = (float) $amounts[0];
            $subtotal = count($amounts) >= 2 ? (float) end($amounts) : $unitPrice;

            if ($qty === null && $unitPrice > 0 && $subtotal >= $unitPrice) {
                $ratio = $subtotal / $unitPrice;
                if (abs($ratio - round($ratio)) < 0.01 && $ratio >= 1 && $ratio <= 1000) {
                    $qty = (int) round($ratio);
                }
            }

            $items[] = [
                'item_name' => mb_substr($itemName, 0, 255),
                'quantity' => $qty ?? 1,
                'unit_price' => $unitPrice,
            ];

            if (count($items) >= 50) {
                break;
            }
        }

        return $items;
    }

    /** @return float[] */
    private function extractAmounts(string $line, float $minAmount = 100): array
    {
        preg_match_all('/\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?/', $line, $m);

        return collect($m[0])
            ->map(fn ($raw) => $this->parseAmount($raw))
            ->filter(fn ($value) => $value >= $minAmount)
            ->values()
            ->all();
    }

    private function parseAmount(string $raw): float
    {
        // 1.250.000 / 1,250,000 / 1.250.000,50 / 12.50
        if (preg_match('/[.,](\d{1,2})$/', $raw, $decimal)) {
            $integer = preg_replace('/[.,]/', '', substr($raw, 0, -strlen($decimal[0])));

            return (float) ($integer . '.' . $decimal[1]);
        }

        return (float) preg_replace('/[.,]/', '', $raw);
    }
}