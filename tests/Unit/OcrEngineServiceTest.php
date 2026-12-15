<?php

namespace Tests\Unit;

use App\Services\ImagePreprocessingService;
use App\Services\OcrEngineService;
use App\Services\TesseractClient;
use Tests\TestCase;

class OcrEngineServiceTest extends TestCase
{
    private OcrEngineService $ocr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ocr = new OcrEngineService(
            $this->createMock(ImagePreprocessingService::class),
            $this->createMock(TesseractClient::class),
        );
    }

    public function test_parses_cv_with_pipe_separated_label_and_multiline_address_and_ocr_phone(): void
    {
        $text = <<<'TEXT'
CURRICULUM VITAE
DATA PRIBADI
Nama | Indra Febri Suseno
Tempat, Tanggal Lahir | Air Batu, 09 Februari 1991
Jenis Kelamin | Laki-Laki
Agama | Islam
Alamat | Jalan Rawang Timur Iv B/4
Kel. Rawang Timur, Kec. Padang Selatan
Handphone | 1085263839596
E Mail | indrafebrisuseno@yahoo.com
DATA PENDIDIKAN
UNIVERSITAS PUTRA INDONESIA Padang
2013
TEXT;

        $fields = $this->ocr->parse($text);

        $this->assertSame('cv-karyawan', $fields['category_slug']);
        $this->assertSame('Indra Febri Suseno', $fields['entity_name']);
        $this->assertSame('CV - Indra Febri Suseno', $fields['title']);
        $this->assertSame('085263839596', $fields['phone_number']);
        $this->assertSame('indrafebrisuseno@yahoo.com', $fields['email']);
        $this->assertSame('Jalan Rawang Timur Iv B/4, Kel. Rawang Timur, Kec. Padang Selatan', $fields['address']);
        $this->assertNull($fields['due_date']);
        $this->assertSame([], $fields['items']);
    }

    public function test_parses_cv_with_stacked_large_font_name_and_international_phone_ocr_glitch(): void
    {
        $text = <<<'TEXT'
Galih | 9 Medan, Indonesia
Mandira | 162-822 123456789
galih.mandira@email.com
PRAMUNIAGA
RINGKASAN
PENGALAMAN KERJA
PT Melati Ritel, Medan
TEXT;

        $words = [
            ['text' => 'Galih', 'left' => 100, 'top' => 80, 'width' => 120, 'height' => 45, 'conf' => 95.0],
            ['text' => 'Mandira', 'left' => 100, 'top' => 135, 'width' => 160, 'height' => 45, 'conf' => 95.0],
            ['text' => 'PRAMUNIAGA', 'left' => 100, 'top' => 200, 'width' => 100, 'height' => 16, 'conf' => 90.0],
            ['text' => 'RINGKASAN', 'left' => 100, 'top' => 250, 'width' => 100, 'height' => 16, 'conf' => 90.0],
            ['text' => 'PENGALAMAN', 'left' => 100, 'top' => 300, 'width' => 120, 'height' => 16, 'conf' => 90.0],
            ['text' => 'KERJA', 'left' => 230, 'top' => 300, 'width' => 60, 'height' => 16, 'conf' => 90.0],
        ];

        $fields = $this->ocr->parse($text, null, $words);

        $this->assertSame('cv-karyawan', $fields['category_slug']);
        $this->assertSame('Galih Mandira', $fields['entity_name']);
        $this->assertSame('+62822123456789', $fields['phone_number']);
        $this->assertSame('galih.mandira@email.com', $fields['email']);
        $this->assertSame('Medan, Indonesia', $fields['address']);
    }

    public function test_parses_cv_without_overwriting_address_with_next_section_header(): void
    {
        $text = <<<'TEXT'
PUTRI BANGSA
Social Media Strategist
Jakarta, Indonesia Phone: 0821234567890 Email: putribangsa@email.com
SUMMARY
EXPERIENCE
PT SELALU MAJU Jakarta, Indonesia
TEXT;

        $fields = $this->ocr->parse($text);

        $this->assertSame('cv-karyawan', $fields['category_slug']);
        $this->assertSame('0821234567890', $fields['phone_number']);
        $this->assertSame('putribangsa@email.com', $fields['email']);
        $this->assertSame('Jakarta, Indonesia', $fields['address']);
    }

    public function test_parses_faktur_with_number_on_address_row_due_date_and_items(): void
    {
        $text = <<<'TEXT'
Toko Berkah Jaya | NOTA PENJUALAN
Jl. Melati No. 12 0812-3456-7890 | No: NP-2026-0231
Tanggal: 20 Juli 2026
Jatuh Tempo: 20 Agustus 2026
Gula pasir 1 kg | 5 pcs | Rp16.000 | Rp80.000
Minyak goreng 2 L | 3 pcs | Rp38.000 | Rp114.000
Tepung terigu 1 kg | Rp13.000 | Rp52.000
Total keseluruhan | Rp246.000
TEXT;

        $fields = $this->ocr->parse($text);

        $this->assertSame('faktur', $fields['category_slug']);
        $this->assertSame('Toko Berkah Jaya', $fields['entity_name']);
        $this->assertSame('NP-2026-0231', $fields['document_number']);
        $this->assertSame('Faktur No. NP-2026-0231', $fields['title']);
        $this->assertSame('2026-07-20', $fields['document_date']);
        $this->assertSame('2026-08-20', $fields['due_date']);
        $this->assertSame(246000.0, $fields['total_amount']);
        $this->assertCount(3, $fields['items']);
        $this->assertSame([
            ['item_name' => 'Gula pasir 1 kg', 'quantity' => 5, 'unit_price' => 16000.0],
            ['item_name' => 'Minyak goreng 2 L', 'quantity' => 3, 'unit_price' => 38000.0],
            ['item_name' => 'Tepung terigu 1 kg', 'quantity' => 4, 'unit_price' => 13000.0],
        ], $fields['items']);
    }

    public function test_ignores_npwp_and_phone_numbers_when_parsing_faktur_total_and_number(): void
    {
        $text = <<<'TEXT'
TOKO KITAB & BUKU
Nota Nomor | HP/WA 085863407971 08991150702
NPWP 02.765.434.2.701.000
Tanggal: 09 Januari 2025
PROPOSAL IJOP | 150.000 | 150.000
DIBAYAR | 150.000
TEXT;

        $fields = $this->ocr->parse($text);

        $this->assertSame('faktur', $fields['category_slug']);
        $this->assertNull($fields['document_number']);
        $this->assertSame('2025-01-09', $fields['document_date']);
        $this->assertSame(150000.0, $fields['total_amount']);
        $this->assertCount(1, $fields['items']);
        $this->assertSame('PROPOSAL IJOP', $fields['items'][0]['item_name']);
    }
}
