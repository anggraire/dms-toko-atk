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

            // Pass 1 (gray): cukup untuk CV dan sebagian besar Faktur cetak.
            $grayWords = $this->tesseract->words($grayPath, $psm);
            $allWords = $grayWords;
            $text = implode("\n", $this->linesFromWords($grayWords));

            $category = $this->guessCategory($text);
            $variants = ['gray' => $grayPath, 'red' => $grayPath, 'stamp' => null];

            // Pass 2 (red): hanya Faktur untuk membantu tabel / tinta berwarna
            if ($category === 'faktur') {
                $color = $this->preprocessor->color($absolutePath);

                if ($color) {
                    $temp = array_merge($temp, $color['temp']);
                    $variants['red'] = $color['red'];
                    $variants['stamp'] = $color['stamp'];

                    $redWords = $this->tesseract->words($color['red'], $psm);
                    $allWords = array_merge($grayWords, $redWords);
                    $text = implode("\n", $this->mergeLines(
                        $this->linesFromWords($grayWords),
                        $this->linesFromWords($redWords)
                    ));
                }
            }

            $fields = $this->parse($text, $category, $allWords);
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

        foreach (array_slice($hits, 0, 3) as $hit) {
            foreach (array_unique([$variants['red'], $variants['gray']]) as $image) {
                $raw = $this->readZoneRightOf($image, $hit, '0123456789.,');
                $amounts = $raw ? $this->extractAmounts($raw) : [];

                if ($amounts) {
                    // Untuk zona di kanan label, nilai terakhir lebih sering merupakan nominal utuh.
                    return (float) end($amounts);
                }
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
            $raw = $this->readZoneRightOf($variants['red'], $hit, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789/-.');

            foreach (preg_split('/\R/', (string) $raw) as $line) {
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

        return $raw;
    }

    /**
     * Potong area di kanan sebuah kata (satu baris ke atas dan bawah), perbesar,
     * lalu OCR dengan whitelist karakter.
     */
    private function readZoneRightOf(string $image, array $word, string $whitelist): ?string
    {
        $size = @getimagesize($image);

        if (! $size) {
            return null;
        }

        $x = $word['left'] + $word['width'];
        // Tulisan tangan sering naik/turun dari garis cetak, jadi zonanya lebih tinggi dari kata kuncinya.
        $y = max(0, $word['top'] - (int) round($word['height'] * 1.8));
        $crop = $this->preprocessor->crop($image, $x, $y, $size[0] - $x, (int) round($word['height'] * 5));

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
        $totalAmount = $isCv ? 0.0 : $this->guessTotal($lines);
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
            'total_amount' => $totalAmount,
            'payment_status' => 'n/a',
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
        if (preg_match('/curriculum\s*vitae|riwayat\s*hidup|\bresume\b|biodata/iu', $text)) {
            $cv += 3;
        }

        if (preg_match('/faktur|invoice|\binv\b|\bnota\b|kwitansi|tagihan/iu', $text)) {
            $faktur += 3;
        }

        // Penanda pendukung (masing-masing +1).
        $cvSignals = [
            '/pendidikan|education/iu',
            '/lamaran\s*kerja|surat\s*lamaran|job\s*application/iu',
            '/pengalaman|experience/iu',
            '/keahlian|\bskills?\b|kemampuan/iu',
            '/tanggal\s*lahir|tempat[,\s]+tanggal|\bttl\b|date\s*of\s*birth|\bdob\b/iu',
            '/jenis\s*kelamin|gender|status\s*perkawinan|\bagama\b/iu',
            '/data\s*pribadi|informasi\s*kontak|personal\s*(?:data|information|details)|tentang\s*saya|\bprofil\b/iu',
            '/universitas|\b(?:sma|smk|smp|s1|s2|d3)\b|\bipk\b|\bgpa\b/iu',
            '/organisasi|pelatihan|sertifikat|referensi/iu',
        ];

        $fakturSignals = [
            '/\b(?:qty|jumlah|total|sub\s*total|grand\s*total)\b/iu',
            '/\b(?:harga|price|satuan)\b/iu',
            '/\b(?:ppn|pajak|tax|diskon)\b/iu',
            '/\b(?:rp|idr)\.?\s*\d/iu',
            '/\d{1,3}(?:\.\d{3})+/',
            '/\b(?:lunas|paid|belum\s*lunas)\b/iu',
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

            // A0) Font-size heuristic: nama di CV kreatif hampir selalu teks terbesar
            //     (tinggi piksel kata >> median). Ini yang paling andal untuk CV bergambar/sidebar.
            if ($words) {
                $fontName = $this->guessNameByFontSize($words);
                if ($fontName !== null) {
                    return $fontName;
                }
            }

            // A) Label eksplisit: "Nama Lengkap / Full Name / Nama :"
            //    Ini yang paling andal karena ada konteks jelas.
            $labelPatterns = [
                '/(?:nama\s*lengkap|full\s*name)\s*[:.|\-]{0,2}\s*([A-Za-z][A-Za-z\s.\',]{2,60})/iu',
                '/(?:^|\n)\s*nama\s*[:.|\-]{0,2}\s*([A-Za-z][A-Za-z\s.\',]{2,60})/ium',
                '/(?:pelamar|kandidat|applicant)\s*[:.|\-]{0,2}\s*([A-Za-z][A-Za-z\s.\',]{2,50})/iu',
            ];
            foreach ($labelPatterns as $pat) {
                if (preg_match($pat, $text, $match)) {
                    $name = $this->sanitizeName(trim($match[1]));
                    if ($name !== null) {
                        return $name;
                    }
                }
            }

            // B) Scan baris 1-10: lewati header/judul, ambil baris "nama orang"
            $skipPattern = '/^(?:curriculum\s*vitae|daftar\s*riwayat\s*hidup|resume|biodata'
                . '|profil[e]?|data\s*pribadi|personal\s*(?:data|info(?:rmation)?|detail)'
                . '|tentang\s*saya|about\s*me'
                . '|pendidikan|pengalaman|keahlian|skills?|referensi'
                . '|organisasi|pelatihan|sertifikat'
                . '|permohonan|surat\s*lamaran|aplikasi\s*kerja'
                . '|kepada|yth\.?|perihal|hal\s*[:.] )/iu';

            foreach ($lines->take(10) as $line) {
                if (preg_match($skipPattern, $line)) {
                    continue;
                }
                // Lewati baris yang jelas bukan nama orang
                if (preg_match('/\d{4,}|[@#&*()\[\]]|(?:jl\b|rt\/?rw|telp|telepon|email|hp\b|wa\b|instagram|linkedin)/iu', $line)) {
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
        // Ambil kolom paling kiri saja (kolom lain dipisah " | "), lalu buang "Tgl. ..." yang ikut terbaca.
        $line = explode(' | ', $line)[0];
        $line = preg_replace('/\s+(?:tgl|tanggal)\b.*$/iu', '', $line);
        $clean = trim(preg_replace('/^[^\pL\pN]+|[^\pL\pN.)]+$/u', '', $line));

        return $clean !== '' ? mb_substr($clean, 0, 255) : null;
    }


    /**
     * Deteksi nama dari data kata Tesseract menggunakan ukuran font (tinggi piksel).
     *
     * Strategi:
     *   - Hitung median tinggi kata di halaman.
     *   - Kata dengan tinggi > 1.4× median = kemungkinan judul/nama besar.
     *   - Kelompokkan kata-kata besar yang berdekatan secara horizontal ke satu baris.
     *   - Ambil kelompok terbesar teratas, validasi sebagai nama orang.
     *
     * Efektif untuk:
     *   - CV Kreatif: nama dicetak besar di header / sidebar kiri.
     *   - CV ATS: nama di baris pertama dengan font lebih besar dari isi.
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

        // Hitung median tinggi kata
        $heights = array_column($words, 'height');
        sort($heights);
        $median = $heights[(int) (count($heights) / 2)];

        // Kata "besar" = tinggi > 1.4× median dan hanya huruf (bukan angka/simbol)
        $large = array_values(array_filter(
            $words,
            fn ($w) => $w['height'] > $median * 1.4
                && preg_match('/^[\pL\s.\',\-]+$/u', $w['text'])
                && mb_strlen($w['text']) >= 2
        ));

        if (! $large) {
            return null;
        }

        // Urutkan: atas → bawah, kiri → kanan
        usort($large, fn ($a, $b) => $a['top'] <=> $b['top'] ?: $a['left'] <=> $b['left']);

        // Kelompokkan ke baris berdasarkan kedekatan vertikal
        $rows = [];
        foreach ($large as $word) {
            $wCenter = $word['top'] + $word['height'] / 2;
            $placed  = false;

            foreach ($rows as &$row) {
                // Baris sama jika pusat vertical dalam 1× tinggi kata
                if (abs($wCenter - $row['center']) <= max($row['height'], $word['height']) * 0.8) {
                    $n           = count($row['words']);
                    $row['center'] = ($row['center'] * $n + $wCenter) / ($n + 1);
                    $row['height'] = max($row['height'], $word['height']);
                    $row['words'][] = $word;
                    $placed = true;
                    break;
                }
            }
            unset($row);

            if (! $placed) {
                $rows[] = ['center' => $wCenter, 'height' => (float) $word['height'], 'words' => [$word]];
            }
        }

        // Urutkan baris: paling atas dulu
        usort($rows, fn ($a, $b) => $a['center'] <=> $b['center']);

        // Cari baris pertama yang terlihat seperti nama (bukan heading seperti "CURRICULUM VITAE")
        $cvHeadings = '/^(?:curriculum\s*vitae|daftar\s*riwayat|resume|biodata|profil[e]?'
            . '|data\s*pribadi|tentang\s*saya|about\s*me|personal\s*(?:data|info)'
            . '|pendidikan|pengalaman|keahlian|skills?|contact|kontak)$/iu';

        foreach ($rows as $row) {
            // Susun kata dalam baris (kiri ke kanan)
            $rowWords = $row['words'];
            usort($rowWords, fn ($a, $b) => $a['left'] <=> $b['left']);
            $line = implode(' ', array_column($rowWords, 'text'));
            $line = trim($line);

            // Lewati heading dokumen
            if (preg_match($cvHeadings, $line)) {
                continue;
            }

            // Validasi sebagai nama: hanya huruf, spasi, titik, koma, strip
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
        // Potong setelah kata non-nama pertama (mis. "Budi Santoso, Tempat Lahir ...")
        $raw = preg_replace('/[,|].*$/iu', '', $raw);
        $raw = explode('|', $raw)[0];
        $raw = trim($raw);

        // Minimal hanya huruf, spasi, titik, koma, strip, apostrof
        if (! preg_match('/^[A-Za-z][A-Za-z .,\'\-]{2,79}$/', $raw)) {
            return null;
        }

        // Minimal 2 kata (nama depan + belakang atau nama + gelar)
        if (! str_contains($raw, ' ')) {
            return null;
        }

        // Jangan kembalikan kata yang jelas bukan nama orang
        if (preg_match('/(?:curriculum|vitae|resume|biodata|pendidikan|pengalaman|keahlian|permohonan|telepon|tanggal|alamat)/iu', $raw)) {
            return null;
        }

        return mb_substr(trim($raw), 0, 100);
    }


    /**
     * Tebak nomor HP / WhatsApp pelamar dari teks CV.
     */
    private function guessPhoneNumber(string $text): ?string
    {
        // 1) Nomor dengan label eksplisit: "No. HP / Telp / WA / Phone : ..."
        if (preg_match('/(?:telepon|telp|no\.?\s*hp|phone|wa|whatsapp|mobile|kontak)\s*[:.\-]?\s*([0-9+\s\-]{9,22})/iu', $text, $m)) {
            $clean = preg_replace('/[^\d+]/', '', $m[1]);
            if (strlen($clean) >= 9 && strlen($clean) <= 16) {
                return $clean;
            }
        }

        // 2) Nomor HP standar Indonesia: 08xxx (10 - 13 digit)
        if (preg_match('/\b(08[1-9][0-9\s\-]{7,13})\b/', $text, $m)) {
            $clean = preg_replace('/[^\d]/', '', $m[1]);
            if (strlen($clean) >= 10 && strlen($clean) <= 13) {
                return $clean;
            }
        }

        // 3) Format internasional +62 8xxx / 62 8xxx
        if (preg_match('/(?<!\d)(\+?62[\s\-]?8[0-9\s\-]{8,14})(?!\d)/', $text, $m)) {
            $clean = preg_replace('/[^\d+]/', '', $m[1]);
            if (strlen($clean) >= 11 && strlen($clean) <= 15) {
                return $clean;
            }
        }

        return null;
    }

    /**
     * Tebak alamat tempat tinggal pelamar dari baris teks CV.
     */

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

        return null;
    }

    private function guessAddress($lines, string $text): ?string
    {
        // 1) Label eksplisit: "Alamat / Address / Domisili : ..."
        if (preg_match('/(?:alamat|address|domisili|tempat\s*tinggal)\s*[:.\-]?\s*([^\n\r]{8,150})/iu', $text, $m)) {
            $addr = trim($m[1]);
            // Buang jika setelahnya ada kata label lain
            $addr = preg_replace('/\s*[,|]\s*(?:telepon|email|hp|wa|agama|pendidikan).*/iu', '', $addr);
            $addr = trim($addr, " 	.:;,-|");
            if (mb_strlen($addr) >= 6) {
                return mb_substr($addr, 0, 255);
            }
        }

        // 2) Scan baris yang memuat indikator alamat khas Indonesia (Jl., Jalan, RT/RW, Kec., Kab., Kel.)
        foreach ($lines as $line) {
            if (preg_match('/\b(?:jl\.?|jalan|gang|gg\.?|rt\s*\/?\s*rw|kelurahan|kecamatan|kabupaten|kota)\b/iu', $line)) {
                // Abaikan jika terlalu pendek atau berupa header
                $clean = trim(preg_replace('/^(?:alamat|address)\s*[:.\-]?\s*/iu', '', $line));
                $clean = trim($clean, " 	.:;,-|");
                if (mb_strlen($clean) >= 8 && mb_strlen($clean) <= 250) {
                    return $clean;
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
        $pattern = '/\b(?:nomor|no\b\.?|invoice|inv\b\.?|faktur)(?:\s+(?:faktur|invoice|nota|surat))?[\s|]*[:.#\-]?[\s|]*([A-Z0-9][A-Z0-9\/\-\.]{2,})/iu';

        // "No. 77" pada alamat (Blok/Jl./Telp) bukan nomor dokumen.
        $textLines = implode("\n", array_filter(
            preg_split('/\R/u', $text),
            fn ($line) => ! preg_match('/\b(?:blok|jl|jalan|lt|los|telp|tlp|rt|rw)\b/iu', $line)
        ));

        if (preg_match_all($pattern, $textLines, $matches)) {
            foreach ($matches[1] as $candidate) {
                $candidate = rtrim($candidate, '.-/');

                if (strlen($candidate) >= 3 && preg_match('/\d/', $candidate)) {
                    return mb_substr($candidate, 0, 100);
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
            'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12, 'may' => 5,
        ];

        // 12 Januari 2026 / 12 Jan 2026
        if (preg_match('/\b(\d{1,2})\s+([a-z]{3,9})\.?\s+(\d{4})\b/iu', $text, $m)) {
            $month = $months[mb_strtolower(mb_substr($m[2], 0, 3))] ?? null;

            if ($month && checkdate($month, (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', $m[3], $month, $m[1]);
            }
        }

        // 2026-01-12
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $text, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }

        // 12/01/2026, 12-01-26, 12.01.2026 (urutan hari-bulan-tahun)
        if (preg_match_all('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})\b/', $text, $all, PREG_SET_ORDER)) {
            foreach ($all as $m) {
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

        // Cadangan: angka terbesar berformat ribuan (mis. 530.000) di seluruh teks.
        $all = [];

        foreach ($lines as $line) {
            preg_match_all('/\d{1,3}(?:[.,]\d{3})+/', $line, $m);

            foreach ($m[0] as $raw) {
                $value = $this->parseAmount($raw);

                if ($value >= 100 && $value < 10000000000) {
                    $all[] = $value;
                }
            }
        }

        return $all ? max($all) : null;
    }

    /** @return float[] */
    private function extractAmounts(string $line): array
    {
        preg_match_all('/\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?/', $line, $m);

        return collect($m[0])
            ->map(fn ($raw) => $this->parseAmount($raw))
            ->filter(fn ($value) => $value >= 100)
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