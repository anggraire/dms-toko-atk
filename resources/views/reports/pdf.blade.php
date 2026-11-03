<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Dokumen (CV & Faktur)</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #333; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #334155; padding-bottom: 12px; }
        .header h2 { margin: 0 0 5px 0; font-size: 16px; color: #0f172a; }
        .header p { margin: 0; font-size: 11px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-size: 10px; text-transform: uppercase; color: #475569; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 2px 5px; font-size: 9px; font-weight: bold; border-radius: 3px; }
        .badge-cv { background-color: #d1fae5; color: #065f46; }
        .badge-faktur { background-color: #dbeafe; color: #1e40af; }
        .total-row { font-weight: bold; background-color: #f8fafc; }
    </style>
</head>
<body>
    <div class="header">
        <h2>LAPORAN REKAPITULASI DOKUMEN (CV KARYAWAN &amp; FAKTUR)</h2>
        <p>Periode: {{ $startDate ?? 'Semua' }} s/d {{ $endDate ?? 'Semua' }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Kategori</th>
                <th>Judul Dokumen</th>
                <th>No. Dokumen / NIK / Kontak</th>
                <th>Nama Kandidat / Supplier</th>
                <th style="width: 12%;">Tanggal</th>
                <th class="text-right" style="width: 15%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($documents as $doc)
                @php
                    $isCv = $doc->category?->slug === 'cv-karyawan';
                @endphp
                <tr>
                    <td>
                        @if ($isCv)
                            <span class="badge badge-cv">CV Karyawan</span>
                        @else
                            <span class="badge badge-faktur">Faktur</span>
                        @endif
                    </td>
                    <td><strong>{{ $doc->title }}</strong></td>
                    <td>{{ $doc->document_number ?? '-' }}</td>
                    <td>{{ $doc->entity_name ?? '-' }}</td>
                    <td>{{ $doc->document_date ? $doc->document_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-right">
                        @if ($isCv || $doc->total_amount <= 0)
                            -
                        @else
                            Rp {{ number_format($doc->total_amount, 0, ',', '.') }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 15px; color: #94a3b8;">
                        Tidak ada berkas yang ditemukan pada periode ini.
                    </td>
                </tr>
            @endforelse
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL AKUMULASI FAKTUR</td>
                <td class="text-right">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
