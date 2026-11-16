@extends('layouts.app')

@section('title', 'Verifikasi & Koreksi OCR')
@section('heading', 'Verifikasi Dokumen')
@section('subheading', 'Langkah 2: Pemeriksaan Hasil OCR')

@php
    $isImage = str_starts_with($document->file_mime_type, 'image/');
    $fileUrl = route('documents.file', $document->id);
    $autoOcr = $isImage && ! $document->ocr_text && ! $errors->any();
    $dateValue = fn ($field) => old($field, $document->{$field}?->format('Y-m-d'));
    $rows = old('items', $document->items->map(fn ($i) => [
        'item_name' => $i->item_name,
        'quantity' => $i->quantity,
        'unit_price' => (float) $i->unit_price,
    ])->all());
@endphp

@section('content')
    {{-- Header Banner Info --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">
                Bandingkan hasil pembacaan otomatis dengan berkas asli. Periksa metadata, sesuaikan rincian barang, pilih kategori arsip, lalu simpan.
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if (($pendingDraftsCount ?? 1) > 1)
                <span class="badge-brand font-bold !text-xs">Antrean: 1 dari {{ $pendingDraftsCount }} Berkas Draft</span>
            @endif
            <span class="badge-amber">Status: DRAFT</span>
        </div>
    </div>

    {{-- Interactive OCR Status Panel (Khusus Gambar) --}}
    @if ($isImage)
        <div class="card-base mb-6 overflow-hidden border-brand-200/80 bg-gradient-to-r from-brand-50/50 via-white to-brand-50/20 p-4.5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div id="ocr-icon-container" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-sm shadow-brand-500/30">
                        <svg id="ocr-icon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900">Mesin OCR (Optical Character Recognition)</h3>
                            <span id="ocr-badge-status" class="badge-slate !text-[10px]">Siap</span>
                        </div>
                        <p id="ocr-status" role="status" aria-live="polite" class="mt-0.5 text-xs text-slate-600">
                            @if ($document->ocr_text)
                                Teks berhasil diekstrak dan tersimpan. Klik "Pindai Ulang OCR" jika ingin menganalisis kembali.
                            @else
                                Menyiapkan analisis berkas gambar nota...
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="ocr-run" class="btn-secondary !py-2 !text-xs font-semibold">
                        <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                        </svg>
                        <span>Pindai Ulang OCR</span>
                    </button>
                </div>
            </div>

            <ul id="ocr-warnings" class="mt-3 hidden list-disc space-y-1 rounded-xl border border-amber-200 bg-amber-50/90 py-2.5 pl-8 pr-4 text-xs text-amber-900"></ul>
        </div>
    @endif

    {{-- Side-by-Side Dual Column Grid --}}
    <div class="grid gap-8 lg:grid-cols-12 items-start">

        {{-- Left Column: Dokumen Viewer (Sticky on Large Screens) --}}
        <section class="lg:col-span-5 lg:sticky lg:top-24 space-y-4" aria-label="Pratinjau Dokumen Asli">
            <div class="card-base overflow-hidden p-4">
                <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                            </svg>
                        </span>
                        <h2 class="text-sm font-bold text-slate-900">Dokumen Asli</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($isImage)
                            <button type="button" id="btn-open-lightbox" class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-1 text-xs font-bold text-brand-700 hover:bg-brand-100 transition-colors" title="Buka pratinjau resolusi tinggi layar penuh">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/>
                                </svg>
                                <span>Mode HD</span>
                            </button>
                        @endif
                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-700 hover:underline">
                            <span>Tab Baru</span>
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                            </svg>
                        </a>
                    </div>
                </div>

                {{-- Toolbar Zoom & Ketajaman (Khusus Gambar) --}}
                @if ($isImage)
                    <div class="mb-2.5 flex items-center justify-between rounded-xl bg-slate-100/90 px-3 py-1.5 text-xs text-slate-700">
                        <div class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                            <span>Skala:</span>
                            <span id="zoom-level-text" class="font-mono font-bold text-slate-900">100%</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" id="btn-zoom-out" class="rounded-lg p-1 text-slate-600 hover:bg-white hover:text-slate-900 transition-colors" title="Perkecil (-)">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12h-15"/>
                                </svg>
                            </button>
                            <button type="button" id="btn-zoom-reset" class="rounded-lg px-2 py-0.5 text-[11px] font-bold text-slate-600 hover:bg-white hover:text-slate-900 transition-colors" title="Kembalikan ke Ukuran Penuh">
                                Fit
                            </button>
                            <button type="button" id="btn-zoom-in" class="rounded-lg p-1 text-slate-600 hover:bg-white hover:text-slate-900 transition-colors" title="Perbesar Teks (+)">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                </svg>
                            </button>
                            <span class="mx-1 h-3.5 w-px bg-slate-300"></span>
                            <button type="button" id="btn-rotate" class="rounded-lg p-1 text-slate-600 hover:bg-white hover:text-slate-900 transition-colors" title="Putar 90 Derajat">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Interactive Image Viewport --}}
                <div id="image-viewport" class="relative overflow-hidden rounded-xl border border-slate-200/80 bg-slate-950 flex items-center justify-center min-h-[400px] max-h-[68vh] select-none">
                    @if ($isImage)
                        <img id="viewer-img" src="{{ $fileUrl }}" alt="Dokumen yang diunggah"
                             class="max-h-[68vh] w-auto max-w-full object-contain will-change-transform">

                        <div class="pointer-events-none absolute bottom-2 right-2 rounded-md bg-black/60 px-2.5 py-1 text-[10px] text-white/90 backdrop-blur-sm">
                            💡 Scroll untuk Zoom &bull; Drag untuk Geser
                        </div>
                    @else
                        <iframe src="{{ $fileUrl }}" title="Dokumen PDF" class="h-[68vh] w-full"></iframe>
                    @endif
                </div>
            </div>
        </section>

        {{-- Right Column: Verification & Data Correction Form --}}
        <section class="lg:col-span-7" aria-label="Form Koreksi Data Dokumen">
            <form id="verify-form" method="POST" action="{{ route('documents.verify.update', $document->id) }}" class="card-base p-6 sm:p-7 space-y-6" novalidate>
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-xs font-medium text-rose-800" role="alert">
                        <div class="flex items-center gap-2 font-bold text-rose-900 mb-1">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <span>Periksa isian form di bawah ini:</span>
                        </div>
                        <p>Ada beberapa kolom yang wajib diisi atau formatnya belum sesuai.</p>
                    </div>
                @endif

                {{-- ═══════════════════════════════════════════════════════
                     STEP 1: PILIHAN JENIS DOKUMEN (VISUAL SWITCHER)
                ═══════════════════════════════════════════════════════ --}}
                <div>
                    <label class="field-label !mb-2.5">Pilih Jenis Dokumen yang Diarsipkan <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-3.5">
                        {{-- Tombol CV Karyawan --}}
                        <button type="button" id="btn-type-cv"
                                class="type-btn group relative flex items-center gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 text-left transition-all hover:border-emerald-300">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-700">CV Karyawan</span>
                                    <span id="badge-detected-cv" class="hidden rounded-full bg-emerald-100 px-1.5 py-0.2 text-[9px] font-bold text-emerald-700">Terdeteksi OCR</span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500 leading-tight">Data pelamar, kontak, riwayat hidup</p>
                            </div>
                        </button>

                        {{-- Tombol Faktur --}}
                        <button type="button" id="btn-type-faktur"
                                class="type-btn group relative flex items-center gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 text-left transition-all hover:border-blue-300">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-200 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm font-extrabold text-slate-900 group-hover:text-blue-700">Faktur Transaksi</span>
                                    <span id="badge-detected-faktur" class="hidden rounded-full bg-blue-100 px-1.5 py-0.2 text-[9px] font-bold text-blue-700">Terdeteksi OCR</span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-slate-500 leading-tight">Invoice supplier, nota transaksi</p>
                            </div>
                        </button>
                    </div>

                    {{-- Dropdown Kategori Tersembunyi (Disinkronkan secara otomatis) --}}
                    <select id="category_id" name="category_id" required class="hidden">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" data-slug="{{ $category->slug }}" @selected((string) old('category_id', $document->category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                {{-- Banner Kontekstual Form --}}
                <div id="form-context-banner" class="rounded-2xl border p-4 transition-all">
                    {{-- Dinamis via JavaScript --}}
                </div>

                {{-- ═══════════════════════════════════════════════════════
                     STEP 2: FORM ISIAN ADAPTIF
                ═══════════════════════════════════════════════════════ --}}
                <div>
                    <label for="title" id="label-title" class="field-label">Judul Dokumen / Nama Arsip <span class="text-rose-500">*</span></label>
                    <input id="title" name="title" type="text" required value="{{ old('title', $document->title) }}"
                           placeholder="Contoh: CV - Ahmad Fauzi atau Faktur No. 102"
                           class="field-input @error('title') border-rose-400 @enderror">
                    @error('title') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="entity_name" id="label-entity_name" class="field-label !mb-0">Nama Karyawan / Pelamar</label>
                            <span id="badge-entity_name" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <input id="entity_name" name="entity_name" type="text" value="{{ old('entity_name', $document->entity_name) }}"
                               placeholder="Contoh: Ahmad Fauzi"
                               class="field-input @error('entity_name') border-rose-400 @enderror">
                        @error('entity_name') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="document_number" id="label-document_number" class="field-label !mb-0">Nomor Berkas / NIK</label>
                            <span id="badge-document_number" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <input id="document_number" name="document_number" type="text" value="{{ old('document_number', $document->document_number) }}"
                               placeholder="Contoh: CV-000123 atau NIK 16 digit (opsional)"
                               class="field-input font-mono @error('document_number') border-rose-400 @enderror">
                        <p id="hint-document_number" class="mt-1 text-[11px] text-slate-400">Kosongkan untuk membuat nomor arsip otomatis (unik)</p>
                        @error('document_number') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="document_date" id="label-document_date" class="field-label !mb-0">Tanggal Berkas Dibuat</label>
                            <span id="badge-document_date" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <input id="document_date" name="document_date" type="date" value="{{ $dateValue('document_date') }}"
                               class="field-input @error('document_date') border-rose-400 @enderror">
                        @error('document_date') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    {{-- Form Tambahan Khusus CV: Nomor HP, Email & Alamat --}}
                    <div id="cv-phone-container">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="phone_number" class="field-label !mb-0">No. HP / WhatsApp Pelamar</label>
                            <span id="badge-phone_number" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <input id="phone_number" name="phone_number" type="text" value="{{ old('phone_number', $document->phone_number) }}"
                               placeholder="Contoh: 081234567890"
                               class="field-input font-mono @error('phone_number') border-rose-400 @enderror">
                        @error('phone_number') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div id="cv-email-container">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="email" class="field-label !mb-0">Alamat Email Pelamar</label>
                            <span id="badge-email" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <input id="email" name="email" type="email" value="{{ old('email', $document->email) }}"
                               placeholder="Contoh: ahmad.fauzi@email.com"
                               class="field-input @error('email') border-rose-400 @enderror">
                        @error('email') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <div id="cv-address-container" class="sm:col-span-2">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="address" class="field-label !mb-0">Alamat Tempat Tinggal Pelamar</label>
                            <span id="badge-address" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <textarea id="address" name="address" rows="2"
                                  placeholder="Contoh: Jl. Merdeka No. 45, RT 02 / RW 05, Kel. Sukamaju, Kota Kediri"
                                  class="field-input @error('address') border-rose-400 @enderror">{{ old('address', $document->address) }}</textarea>
                        @error('address') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    {{-- Jatuh Tempo (HANYA MUNCUL DI FAKTUR) --}}
                    <div id="due-date-container">
                        <label for="due_date" class="field-label">Tanggal Jatuh Tempo</label>
                        <input id="due_date" name="due_date" type="date" value="{{ $dateValue('due_date') }}"
                               class="field-input @error('due_date') border-rose-400 @enderror">
                        <p class="mt-1 text-[11px] text-slate-400">Batas akhir pembayaran tagihan faktur</p>
                        @error('due_date') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    {{-- Tingkat Kepentingan --}}
                    <div id="importance-container">
                        <label for="importance_level" class="field-label">Tingkat Kerahasiaan / Kepentingan</label>
                        <select id="importance_level" name="importance_level" class="field-input">
                            @foreach (['biasa' => 'Biasa (Standar Arsip)', 'penting' => 'Penting (Prioritas)', 'rahasia' => 'Rahasia (Khusus Pemilik)'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('importance_level', $document->importance_level) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════════════
                     BAGIAN FINANSIAL (HANYA AKTIF SAAT FAKTUR DIPILIH)
                ═══════════════════════════════════════════════════════ --}}
                <div id="faktur-financial-group" class="space-y-6 pt-2 border-t border-slate-100">
                    <input type="hidden" id="payment_status" name="payment_status" value="{{ old('payment_status', $document->payment_status ?? 'n/a') }}">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="total_amount" class="field-label !mb-0">Total Nilai Faktur (Rp)</label>
                            <span id="badge-total_amount" class="hidden text-[10px] font-bold text-brand-600 bg-brand-50 px-1.5 py-0.5 rounded">OCR Otomatis</span>
                        </div>
                        <input id="total_amount" name="total_amount" type="number" min="0" step="any" 
                               value="{{ old('total_amount', $document->total_amount > 0 ? (float) $document->total_amount : '') }}"
                               placeholder="0"
                               class="field-input font-mono font-bold text-slate-900 @error('total_amount') border-rose-400 @enderror">
                        <p class="mt-1 text-[11px] text-slate-400">Nominal rupiah transaksi faktur pembelian.</p>
                        @error('total_amount') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    {{-- Invoice Items Breakdown Section --}}
                    <fieldset class="pt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <legend class="text-xs font-bold uppercase tracking-wider text-slate-700">Rincian Barang Faktur</legend>
                                <p class="text-[11px] text-slate-500">Opsional: Catat barang individual untuk faktur pembelian</p>
                            </div>
                            <button type="button" id="add-item" class="btn-secondary !py-1.5 !px-3 !text-xs font-semibold">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                </svg>
                                <span>Tambah Baris</span>
                            </button>
                        </div>

                        <div id="items" class="space-y-2">
                            @foreach ($rows as $index => $row)
                                @include('documents._item-row', ['index' => $index, 'row' => $row])
                            @endforeach
                        </div>
                        @error('items.*.item_name') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        @error('items.*.quantity') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                        @error('items.*.unit_price') <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </fieldset>
                </div>

                {{-- Action Submit Footer --}}
                <div class="flex items-center justify-between border-t border-slate-100 pt-6">
                    <a href="{{ route('documents.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary !px-7 !py-3 shadow-lg shadow-brand-600/25">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                        <span>Simpan Permanen ke Arsip</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Template Row for Client-side Add Item --}}
    <template id="item-template">
        @include('documents._item-row', ['index' => '__INDEX__', 'row' => ['item_name' => '', 'quantity' => 1, 'unit_price' => '']])
    </template>
@endsection

@push('scripts')
<script>
    (function () {
        const list = document.getElementById('items');
        const template = document.getElementById('item-template');
        let counter = Date.now();

        document.getElementById('add-item').addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', counter++);
            list.insertAdjacentHTML('beforeend', html);
            list.lastElementChild.querySelector('input').focus();
        });

        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-item]');
            if (button) button.closest('[data-item-row]').remove();
        });
    })();

    // ─── Image Viewer: Canvas Sharpen + Zoom/Pan yang stabil ──────────────────────
    (function () {
        const viewport  = document.getElementById('image-viewport');
        const img       = document.getElementById('viewer-img');
        const canvas    = document.getElementById('viewer-canvas');
        const badge     = document.getElementById('enhance-badge');
        const zoomText  = document.getElementById('zoom-level-text');

        if (!viewport || !img) return;

        // ── State ──────────────────────────────────────────────────────────────
        let sc       = 1;      // current scale
        let tx       = 0;      // pan X (screen pixels, NOT scaled)
        let ty       = 0;      // pan Y (screen pixels, NOT scaled)
        let rot      = 0;      // rotation degrees
        let dragging = false;
        let dragX    = 0;
        let dragY    = 0;

        // Elemen aktif: canvas jika tersedia, fallback ke img
        const el = () => (canvas && canvas.style.display !== 'none') ? canvas : img;

        // ── Transform: urutan BENAR → translate dulu (screen-space), lalu scale ──
        function commit() {
            el().style.transform = `translate(${tx}px, ${ty}px) rotate(${rot}deg) scale(${sc})`;
            if (zoomText) zoomText.textContent = Math.round(sc * 100) + '%';
        }

        function reset() { sc = 1; tx = 0; ty = 0; rot = 0; commit(); }

        // ── Zoom menuju titik kursor (cursor-centered zoom) ───────────────────
        function zoomTo(newSc, cursorClientX, cursorClientY) {
            newSc = Math.min(10, Math.max(0.2, newSc));

            // Titik kursor relatif terhadap tengah viewport
            const vr   = viewport.getBoundingClientRect();
            const cx   = cursorClientX - vr.left - vr.width  / 2;
            const cy   = cursorClientY - vr.top  - vr.height / 2;

            // Sesuaikan pan agar titik di bawah kursor tidak bergerak
            tx = cx + (tx - cx) * (newSc / sc);
            ty = cy + (ty - cy) * (newSc / sc);
            sc = newSc;
            commit();
        }

        // ── Tombol toolbar ────────────────────────────────────────────────────
        document.getElementById('btn-zoom-in')   ?.addEventListener('click', () => zoomTo(sc * 1.3));
        document.getElementById('btn-zoom-out')  ?.addEventListener('click', () => zoomTo(sc / 1.3));
        document.getElementById('btn-zoom-reset')?.addEventListener('click', reset);
        document.getElementById('btn-rotate')    ?.addEventListener('click', () => { rot = (rot + 90) % 360; commit(); });

        document.getElementById('btn-open-lightbox')?.addEventListener('click', () => {
            const src = el().tagName === 'CANVAS' ? el().toDataURL('image/png') : el().src;
            const w = window.open('', '_blank', 'width=1280,height=960,scrollbars=yes');
            w?.document.write(`<html><body style="margin:0;background:#111;display:flex;align-items:center;justify-content:center;min-height:100vh"><img src="${src}" style="max-width:100%;height:auto;" title="Klik kanan → Simpan gambar"></body></html>`);
        });

        // ── Scroll wheel zoom (cursor-centered) ───────────────────────────────
        viewport.addEventListener('wheel', (e) => {
            e.preventDefault();
            const factor = e.deltaY < 0 ? 1.15 : 0.87;
            zoomTo(sc * factor, e.clientX, e.clientY);
        }, { passive: false });

        // ── Drag Pan (screen-space delta — tidak perlu dibagi scale) ──────────
        viewport.addEventListener('mousedown', (e) => {
            e.preventDefault();
            dragging = true;
            dragX = e.clientX;
            dragY = e.clientY;
            viewport.style.cursor = 'grabbing';
        });

        window.addEventListener('mousemove', (e) => {
            if (!dragging) return;
            tx += e.clientX - dragX;   // delta langsung dalam screen pixels
            ty += e.clientY - dragY;
            dragX = e.clientX;
            dragY = e.clientY;
            el().style.transform = `translate(${tx}px, ${ty}px) rotate(${rot}deg) scale(${sc})`;
        });

        window.addEventListener('mouseup', () => {
            dragging = false;
            viewport.style.cursor = '';
        });

        // ── Touch pinch-to-zoom & drag (mobile) ───────────────────────────────
        let lastTouchDist = null;
        let lastTouchMidX = null;
        let lastTouchMidY = null;

        viewport.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                dragging = true;
                dragX = e.touches[0].clientX;
                dragY = e.touches[0].clientY;
            }
            if (e.touches.length === 2) {
                dragging = false;
                const dx = e.touches[1].clientX - e.touches[0].clientX;
                const dy = e.touches[1].clientY - e.touches[0].clientY;
                lastTouchDist = Math.hypot(dx, dy);
                lastTouchMidX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                lastTouchMidY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
            }
        }, { passive: true });

        viewport.addEventListener('touchmove', (e) => {
            e.preventDefault();
            if (e.touches.length === 1 && dragging) {
                tx += e.touches[0].clientX - dragX;
                ty += e.touches[0].clientY - dragY;
                dragX = e.touches[0].clientX;
                dragY = e.touches[0].clientY;
                el().style.transform = `translate(${tx}px, ${ty}px) rotate(${rot}deg) scale(${sc})`;
            }
            if (e.touches.length === 2 && lastTouchDist !== null) {
                const dx   = e.touches[1].clientX - e.touches[0].clientX;
                const dy   = e.touches[1].clientY - e.touches[0].clientY;
                const dist = Math.hypot(dx, dy);
                const midX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                const midY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                zoomTo(sc * (dist / lastTouchDist), midX, midY);
                lastTouchDist = dist;
                lastTouchMidX = midX;
                lastTouchMidY = midY;
            }
        }, { passive: false });

        viewport.addEventListener('touchend', () => {
            dragging = false;
            lastTouchDist = null;
        }, { passive: true });

        // ── Canvas Hi-DPI Render: gambar diperbesar sesuai ukuran tampilan nyata ──
        // Strategi: ukur viewport display size → render canvas di ukuran itu × DPR
        // Hasilnya: 1 piksel canvas = 1 piksel fisik layar → tidak ada blur resize
        function sharpenKernel(ctx, w, h) {
            try {
                const src = ctx.getImageData(0, 0, w, h);
                const dst = ctx.createImageData(w, h);
                const s = src.data, d = dst.data;
                // Unsharp mask 3×3: edge-enhance tanpa noise berlebihan
                const k = [0, -1, 0, -1, 5, -1, 0, -1, 0];
                for (let y = 0; y < h; y++) {
                    for (let x = 0; x < w; x++) {
                        let r = 0, g = 0, b = 0;
                        for (let ky = 0; ky < 3; ky++) {
                            for (let kx = 0; kx < 3; kx++) {
                                const px = Math.min(Math.max(x + kx - 1, 0), w - 1);
                                const py = Math.min(Math.max(y + ky - 1, 0), h - 1);
                                const i  = (py * w + px) * 4;
                                const kv = k[ky * 3 + kx];
                                r += s[i] * kv; g += s[i+1] * kv; b += s[i+2] * kv;
                            }
                        }
                        const oi = (y * w + x) * 4;
                        d[oi]   = Math.min(255, Math.max(0, r));
                        d[oi+1] = Math.min(255, Math.max(0, g));
                        d[oi+2] = Math.min(255, Math.max(0, b));
                        d[oi+3] = s[oi+3];
                    }
                }
                ctx.putImageData(dst, 0, 0);
            } catch (_) { /* CORS / tainted canvas — skip */ }
        }

        function renderHiDpi(natW, natH) {
            if (!canvas || !natW || !natH) return;

            // ① Ukuran display aktual elemen img di layar (CSS pixels)
            //    Gunakan img karena masih display:block sebelum diganti canvas
            const dispW = img.offsetWidth  || img.clientWidth  || natW;
            const dispH = img.offsetHeight || img.clientHeight || natH;

            // ② Device Pixel Ratio: 1 pada layar biasa, 2 pada Retina/4K, dst.
            const dpr = Math.min(window.devicePixelRatio || 1, 3);

            // ③ Ukuran canvas fisik = tampilan × DPR, capped di 4096 agar tidak OOM
            const physW = Math.min(Math.round(dispW * dpr), 4096);
            const physH = Math.min(Math.round(dispH * dpr), 4096);

            // ④ Skala: hitung ratio agar gambar asli mengisi canvas fisik
            //    gunakan 'contain' (tidak crop) — sama seperti object-contain
            const ratioW = physW / natW;
            const ratioH = physH / natH;
            const ratio  = Math.min(ratioW, ratioH);         // contain
            const drawW  = Math.round(natW * ratio);
            const drawH  = Math.round(natH * ratio);
            const offX   = Math.round((physW - drawW) / 2);
            const offY   = Math.round((physH - drawH) / 2);

            // ⑤ Upscale progresif 2x agar tidak langsung dari resolusi rendah ke besar
            //    (direct bilinear dari 400→1200+ menghasilkan blur, stepwise lebih tajam)
            let stepCanvas = document.createElement('canvas');
            stepCanvas.width  = natW;
            stepCanvas.height = natH;
            const sc0 = stepCanvas.getContext('2d');
            sc0.imageSmoothingEnabled = true;
            sc0.imageSmoothingQuality = 'high';
            sc0.drawImage(img, 0, 0, natW, natH);

            let curW = natW, curH = natH;
            const targetW = drawW, targetH = drawH;
            while (curW < targetW * 0.6 || curH < targetH * 0.6) {
                const nW = Math.min(curW * 2, targetW);
                const nH = Math.min(curH * 2, targetH);
                const stepC = document.createElement('canvas');
                stepC.width = nW; stepC.height = nH;
                const sCtx = stepC.getContext('2d');
                sCtx.imageSmoothingEnabled = true;
                sCtx.imageSmoothingQuality = 'high';
                sCtx.drawImage(stepCanvas, 0, 0, nW, nH);
                stepCanvas = stepC; curW = nW; curH = nH;
            }

            // ⑥ Render ke canvas utama dengan background hitam (sama seperti viewport bg)
            canvas.width  = physW;
            canvas.height = physH;
            // CSS size = tampilan logical (bukan fisik) → browser tidak perlu scale lagi
            canvas.style.width  = dispW + 'px';
            canvas.style.height = dispH + 'px';

            const ctx = canvas.getContext('2d');
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            ctx.fillStyle = '#030712'; // slate-950 sama dengan bg viewport
            ctx.fillRect(0, 0, physW, physH);
            ctx.drawImage(stepCanvas, offX, offY, drawW, drawH);

            // ⑦ Sharpen hanya jika gambar asli kecil (upscaling agresif → perlu tajam)
            if (natW < 900 || natH < 900) {
                sharpenKernel(ctx, physW, physH);
            }

            // ⑧ Ganti img dengan canvas (class identik agar transform/pan tetap jalan)
            canvas.className = img.className;
            // Override width/height CSS yang tadi di-set oleh step ⑥
            canvas.style.width  = dispW + 'px';
            canvas.style.height = dispH + 'px';
            canvas.style.maxHeight = '';  // lepas max-h dari className supaya tidak conflik
            img.style.display = 'none';
            canvas.style.display = 'block';
            if (badge) badge.classList.remove('hidden');
        }

        function enhance(natW, natH) {
            // Tunggu sampai img ter-render di DOM agar offsetWidth valid
            if (img.offsetWidth === 0) {
                // Belum di-layout — coba lagi setelah paint
                requestAnimationFrame(() => enhance(natW, natH));
                return;
            }
            renderHiDpi(natW, natH);
        }

        if (img.complete && img.naturalWidth > 0) {
            enhance(img.naturalWidth, img.naturalHeight);
        } else {
            img.addEventListener('load', () => enhance(img.naturalWidth, img.naturalHeight));
        }
    })();
</script>
@endpush

@if ($isImage)
@push('scripts')
<script>
    (function () {
        const form = document.getElementById('verify-form');
        const runButton = document.getElementById('ocr-run');
        const statusEl = document.getElementById('ocr-status');
        const badgeStatus = document.getElementById('ocr-badge-status');
        const warningsEl = document.getElementById('ocr-warnings');
        const token = form.querySelector('input[name="_token"]').value;
        const url = @json(route('documents.ocr', $document->id));

        const labels = {
            title: 'Judul Dokumen',
            category_id: 'Kategori Dokumen',
            entity_name: 'Nama Karyawan / Supplier',
            phone_number: 'No. HP Pelamar',
            email: 'Email Pelamar',
            address: 'Alamat Pelamar',
            document_number: 'Nomor Dokumen / Berkas',
            document_date: 'Tanggal Dokumen',
            total_amount: 'Total Nominal',
        };

        const categorySelect = form.elements['category_id'];
        const btnTypeCv = document.getElementById('btn-type-cv');
        const btnTypeFaktur = document.getElementById('btn-type-faktur');
        const banner = document.getElementById('form-context-banner');
        const dueDateContainer = document.getElementById('due-date-container');
        const cvPhoneContainer = document.getElementById('cv-phone-container');
        const cvEmailContainer = document.getElementById('cv-email-container');
        const cvAddressContainer = document.getElementById('cv-address-container');
        const fakturFinancialGroup = document.getElementById('faktur-financial-group');
        const labelTitle = document.getElementById('label-title');
        const labelEntity = document.getElementById('label-entity_name');
        const labelDocNumber = document.getElementById('label-document_number');
        const labelDocDate = document.getElementById('label-document_date');

        function setCategoryBySlug(targetSlug) {
            if (!categorySelect) return;
            for (let i = 0; i < categorySelect.options.length; i++) {
                const opt = categorySelect.options[i];
                const slug = opt.getAttribute('data-slug') || '';
                const text = opt.textContent.toLowerCase();
                if (slug === targetSlug || (targetSlug === 'cv-karyawan' && text.includes('cv')) || (targetSlug === 'faktur' && text.includes('faktur'))) {
                    categorySelect.selectedIndex = i;
                    break;
                }
            }
            syncCategoryUi();
        }

        if (btnTypeCv) {
            btnTypeCv.addEventListener('click', () => setCategoryBySlug('cv-karyawan'));
        }
        if (btnTypeFaktur) {
            btnTypeFaktur.addEventListener('click', () => setCategoryBySlug('faktur'));
        }

        function syncCategoryUi() {
            if (!categorySelect) return;
            const selectedOpt = categorySelect.options[categorySelect.selectedIndex];
            const slug = selectedOpt ? selectedOpt.getAttribute('data-slug') : '';
            const isCv = slug === 'cv-karyawan' || (selectedOpt && selectedOpt.textContent.toLowerCase().includes('cv'));

            if (isCv) {
                // Style tombol aktif CV
                if (btnTypeCv) {
                    btnTypeCv.className = 'type-btn relative flex items-center gap-3 rounded-2xl border-2 border-emerald-500 bg-emerald-50/50 p-4 text-left shadow-sm ring-2 ring-emerald-500/20';
                }
                if (btnTypeFaktur) {
                    btnTypeFaktur.className = 'type-btn relative flex items-center gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 text-left opacity-60 hover:opacity-100 hover:border-slate-300 transition-all';
                }

                // Banner CV
                if (banner) {
                    banner.className = 'rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 flex items-start gap-3 text-xs text-emerald-900';
                    banner.innerHTML = `
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500 text-white font-bold text-xs">CV</div>
                        <div>
                            <p class="font-bold text-emerald-950">Formulir Khusus: Arsip CV Karyawan</p>
                            <p class="mt-0.5 text-emerald-700">Diselaraskan untuk administrasi data pelamar kerja. Seluruh kolom keuangan dan tagihan dihilangkan.</p>
                        </div>
                    `;
                }

                // Sembunyikan bagian keuangan & tagihan, tampilkan kontak/alamat CV
                if (fakturFinancialGroup) fakturFinancialGroup.classList.add('hidden');
                if (dueDateContainer) dueDateContainer.classList.add('hidden');
                if (cvPhoneContainer) cvPhoneContainer.classList.remove('hidden');
                if (cvEmailContainer) cvEmailContainer.classList.remove('hidden');
                if (cvAddressContainer) cvAddressContainer.classList.remove('hidden');

                // Label & Placeholder khusus CV
                if (labelTitle) labelTitle.innerHTML = 'Judul Berkas CV <span class="text-rose-500">*</span>';
                if (labelEntity) labelEntity.textContent = 'Nama Lengkap Pelamar / Karyawan';
                if (labelDocNumber) labelDocNumber.textContent = 'Nomor Berkas CV / NIK (Opsional)';
                if (labelDocDate) labelDocDate.textContent = 'Tanggal Berkas Dibuat';

                if (form.elements['title'] && !form.elements['title'].value) {
                    form.elements['title'].placeholder = 'Contoh: CV - Ahmad Fauzi';
                }
                if (form.elements['entity_name']) form.elements['entity_name'].placeholder = 'Contoh: Ahmad Fauzi, S.Kom';
                if (form.elements['document_number']) form.elements['document_number'].placeholder = 'Kosongkan untuk otomatis (misal: CV-{{ sprintf("%06d", $document->id) }})';

                // Set field keuangan ke 0 / N/A
                if (form.elements['total_amount']) form.elements['total_amount'].value = '0';
                if (form.elements['payment_status']) form.elements['payment_status'].value = 'n/a';
            } else {
                // Style tombol aktif Faktur
                if (btnTypeFaktur) {
                    btnTypeFaktur.className = 'type-btn relative flex items-center gap-3 rounded-2xl border-2 border-blue-500 bg-blue-50/50 p-4 text-left shadow-sm ring-2 ring-blue-500/20';
                }
                if (btnTypeCv) {
                    btnTypeCv.className = 'type-btn relative flex items-center gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 text-left opacity-60 hover:opacity-100 hover:border-slate-300 transition-all';
                }

                // Banner Faktur
                if (banner) {
                    banner.className = 'rounded-2xl border border-blue-200 bg-blue-50/70 p-4 flex items-start gap-3 text-xs text-blue-900';
                    banner.innerHTML = `
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-blue-500 text-white font-bold text-xs">INV</div>
                        <div>
                            <p class="font-bold text-blue-950">Formulir Khusus: Arsip Faktur &amp; Transaksi</p>
                            <p class="mt-0.5 text-blue-700">Mencatat nomor faktur, nama rekanan/supplier, nominal tagihan, dan rincian transaksi.</p>
                        </div>
                    `;
                }

                // Tampilkan bagian keuangan, sembunyikan kontak khusus CV
                if (fakturFinancialGroup) fakturFinancialGroup.classList.remove('hidden');
                if (dueDateContainer) dueDateContainer.classList.remove('hidden');
                if (cvPhoneContainer) cvPhoneContainer.classList.add('hidden');
                if (cvEmailContainer) cvEmailContainer.classList.add('hidden');
                if (cvAddressContainer) cvAddressContainer.classList.add('hidden');

                // Label & Placeholder khusus Faktur
                if (labelTitle) labelTitle.innerHTML = 'Judul Dokumen / Nama Faktur <span class="text-rose-500">*</span>';
                if (labelEntity) labelEntity.textContent = 'Nama Perusahaan / Supplier / Toko';
                if (labelDocNumber) labelDocNumber.textContent = 'Nomor Faktur / Invoice';
                if (labelDocDate) labelDocDate.textContent = 'Tanggal Faktur';

                if (form.elements['title'] && !form.elements['title'].value) {
                    form.elements['title'].placeholder = 'Contoh: Faktur Pembelian Kertas & Tinta';
                }
                if (form.elements['entity_name']) form.elements['entity_name'].placeholder = 'Contoh: PT. Sinar Dunia Perkasa';
                if (form.elements['document_number']) form.elements['document_number'].placeholder = 'Contoh: INV-2026/10/089';
            }
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', syncCategoryUi);
            syncCategoryUi();
        }

        const dirty = new Set();
        Object.keys(labels).forEach((name) => {
            const el = form.elements[name];
            if (!el) return;
            const markDirty = () => {
                dirty.add(name);
                el.classList.remove('ring-2', 'ring-brand-400');
            };
            el.addEventListener('input', markDirty);
            el.addEventListener('change', markDirty);
        });

        function showWarnings(list) {
            warningsEl.replaceChildren();
            list.forEach((message) => {
                const li = document.createElement('li');
                li.textContent = message;
                warningsEl.appendChild(li);
            });
            warningsEl.classList.toggle('hidden', list.length === 0);
        }

        function applyFields(fields) {
            const filled = [];

            // Jika OCR mendeteksi jenis kategori, aktifkan mode yang sesuai
            if (fields.category_slug) {
                setCategoryBySlug(fields.category_slug);
                const badgeCv = document.getElementById('badge-detected-cv');
                const badgeFaktur = document.getElementById('badge-detected-faktur');
                if (fields.category_slug === 'cv-karyawan') {
                    if (badgeCv) badgeCv.classList.remove('hidden');
                    if (badgeFaktur) badgeFaktur.classList.add('hidden');
                } else if (fields.category_slug === 'faktur') {
                    if (badgeFaktur) badgeFaktur.classList.remove('hidden');
                    if (badgeCv) badgeCv.classList.add('hidden');
                }
            }

            Object.keys(labels).forEach((name) => {
                const value = fields[name];
                const el = form.elements[name];
                const badge = document.getElementById('badge-' + name);
                if (!el || value === null || value === undefined || dirty.has(name)) return;
                el.value = value;
                el.classList.add('ring-2', 'ring-brand-400');
                if (badge) badge.classList.remove('hidden');
                filled.push(labels[name]);
            });

            syncCategoryUi();
            return filled;
        }

        async function runOcr() {
            runButton.disabled = true;
            runButton.classList.add('opacity-60', 'cursor-not-allowed');
            badgeStatus.textContent = 'Memindai...';
            badgeStatus.className = 'badge-amber animate-pulse !text-[10px]';
            statusEl.textContent = 'Memproses dokumen dengan Tesseract OCR... Mohon tunggu 5 - 15 detik.';
            showWarnings([]);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                });

                let data = null;
                try { data = await response.json(); } catch (_) {}

                if (!response.ok || !data || !data.ok) {
                    throw new Error((data && data.message) || 'Proses OCR gagal dijalankan.');
                }

                const filled = applyFields(data.fields || {});
                showWarnings(data.warnings || []);

                badgeStatus.textContent = 'Selesai';
                badgeStatus.className = 'badge-emerald !text-[10px]';

                if (filled.length) {
                    statusEl.textContent = 'Berhasil diekstrak otomatis: ' + filled.join(', ') + '.';
                } else {
                    statusEl.textContent = 'OCR selesai. Tidak ada teks spesifik yang terbaca, silakan isi data manual.';
                }
            } catch (error) {
                badgeStatus.textContent = 'Gagal';
                badgeStatus.className = 'badge-rose !text-[10px]';
                statusEl.textContent = error.message;
            } finally {
                runButton.disabled = false;
                runButton.classList.remove('opacity-60', 'cursor-not-allowed');
            }
        }

        runButton.addEventListener('click', runOcr);
        @if ($autoOcr)
        runOcr();
        @endif
    })();
</script>
@endpush
@endif