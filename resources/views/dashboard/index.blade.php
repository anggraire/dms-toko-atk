@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Pusat Arsip Dokumen')
@section('subheading', 'DMS SDM & Keuangan')

@php
    $categoriesMenu = [
        [
            'title'      => 'Folder CV Karyawan',
            'tag'        => 'Administrasi SDM & Pelamar',
            'desc'       => 'Pusat penyimpanan riwayat hidup (curriculum vitae), data pelamar, NIK, dan dokumen rekrutmen karyawan.',
            'slug'       => 'cv-karyawan',
            'count'      => $categories['cv-karyawan']->documents_count ?? $rekapCvCount ?? 0,
            'href'       => route('documents.index', ['category_slug' => 'cv-karyawan']),
            'uploadHref' => route('documents.create'),
            'color'      => 'emerald',
            'folderBg'   => 'from-emerald-600 via-emerald-500 to-teal-600',
            'badgeBg'    => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'path'       => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
        ],
        [
            'title'      => 'Folder Faktur Transaksi',
            'tag'        => 'Finansial & Pembelian',
            'desc'       => 'Pusat arsip faktur pembelian, invoice supplier toko, dan nota transaksi belanja.',
            'slug'       => 'faktur',
            'count'      => $categories['faktur']->documents_count ?? $rekapFakturCount ?? 0,
            'href'       => route('documents.index', ['category_slug' => 'faktur']),
            'uploadHref' => route('documents.create'),
            'color'      => 'blue',
            'folderBg'   => 'from-blue-600 via-blue-500 to-indigo-600',
            'badgeBg'    => 'bg-blue-50 text-blue-800 border-blue-200',
            'path'       => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z',
        ],
    ];
@endphp

@section('content')

{{-- ═══════════════════════════════════════════════════════════════
     SECTION 1 — Header Sambutan + Quick Action Buttons
═══════════════════════════════════════════════════════════════ --}}
<div class="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-center rounded-3xl border border-slate-200/90 bg-gradient-to-r from-white via-slate-50/60 to-white p-6 shadow-card">
    <div class="space-y-1">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-500 animate-pulse"></span>
                Sistem Aktif
            </span>
            <span class="text-xs text-slate-400 font-medium">·</span>
            <span class="text-xs font-semibold text-slate-500">DMS SDM &amp; Keuangan</span>
        </div>
        <h2 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">
            Pusat Arsip Digital CV Karyawan &amp; Faktur
        </h2>
        <p class="text-xs text-slate-500 max-w-xl leading-relaxed">
            Kelola berkas riwayat hidup pelamar kerja dan faktur transaksi toko Anda secara terstruktur, cepat, dan aman.
        </p>
    </div>

    {{-- 2 Aksi Cepat Utama --}}
    <div class="flex flex-wrap items-center gap-3 shrink-0">
        <a href="{{ route('documents.create') }}" 
           class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 px-4 py-3 text-xs font-bold text-white shadow-md shadow-emerald-600/20 transition-all hover:from-emerald-500 hover:to-teal-500 hover:shadow-lg hover:-translate-y-0.5">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            <span>+ Unggah CV Karyawan</span>
        </a>

        <a href="{{ route('documents.create') }}" 
           class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 px-4 py-3 text-xs font-bold text-white shadow-md shadow-blue-600/20 transition-all hover:from-blue-500 hover:to-indigo-500 hover:shadow-lg hover:-translate-y-0.5">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            <span>+ Unggah Faktur</span>
        </a>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     SECTION 2 — Quick KPI Stats Bar (Jelas Fungsinya)
═══════════════════════════════════════════════════════════════ --}}
<div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
    {{-- Total Berkas --}}
    <a href="{{ route('documents.index') }}" 
       class="stat-card group flex flex-col justify-between hover:border-slate-300">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Semua Berkas</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600 group-hover:bg-slate-900 group-hover:text-white transition-colors">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                </svg>
            </div>
        </div>
        <div class="mt-3">
            <p class="text-2xl font-black text-slate-900 leading-none">{{ $totalDocuments }}</p>
            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-slate-400 group-hover:text-brand-600 transition-colors">
                <span>Buka seluruh arsip</span>
                <span class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </div>
    </a>

    {{-- Berkas CV Karyawan --}}
    <a href="{{ route('documents.index', ['category_slug' => 'cv-karyawan']) }}" 
       class="stat-card group flex flex-col justify-between hover:border-emerald-300">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">CV Karyawan</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
            </div>
        </div>
        <div class="mt-3">
            <p class="text-2xl font-black text-emerald-950 leading-none">{{ $rekapCvCount }}</p>
            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-emerald-600">
                <span>Data pelamar &amp; SDM</span>
                <span class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </div>
    </a>

    {{-- Berkas Faktur --}}
    <a href="{{ route('documents.index', ['category_slug' => 'faktur']) }}" 
       class="stat-card group flex flex-col justify-between hover:border-blue-300">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Faktur Transaksi</span>
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                </svg>
            </div>
        </div>
        <div class="mt-3">
            <p class="text-2xl font-black text-blue-950 leading-none">{{ $rekapFakturCount }}</p>
            <p class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-blue-600">
                <span>Invoice &amp; nota belanja</span>
                <span class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
            </p>
        </div>
    </a>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     SECTION 3 — Folder / Category Grid (LARGE CARDS — DMS feel)
═══════════════════════════════════════════════════════════════ --}}
<div class="mb-8">
    <div class="mb-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/>
            </svg>
            <h3 class="text-base font-bold text-slate-900">Folder Kategori Dokumen</h3>
        </div>
        <a href="{{ route('documents.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline flex items-center gap-1">
            <span>Lihat semua</span>
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
            </svg>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        @foreach ($categoriesMenu as $menu)
        <div class="group relative flex flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-card transition-all duration-300 hover:-translate-y-1 hover:shadow-elevated hover:border-slate-300">

            {{-- Folder Tab Top Bar (Nuansa Map Berkas Fisik) --}}
            <div class="relative h-44 bg-gradient-to-br {{ $menu['folderBg'] }} p-6 flex flex-col justify-between overflow-hidden">
                {{-- Folder Tab Notch Corner --}}
                <div class="absolute top-0 left-0 h-4 w-28 rounded-br-2xl bg-white/20 backdrop-blur-sm"></div>

                {{-- Pola Garis Dekoratif Latar --}}
                <div class="absolute -right-10 -bottom-10 h-40 w-40 rounded-full bg-white/10 blur-xl pointer-events-none"></div>

                {{-- Header Folder: Tag & Count --}}
                <div class="relative flex items-center justify-between">
                    <span class="rounded-full bg-white/25 px-3 py-1 text-[11px] font-bold text-white backdrop-blur-md ring-1 ring-white/30">
                        {{ $menu['tag'] }}
                    </span>
                    <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-black text-slate-900 shadow-sm">
                        {{ $menu['count'] }} Berkas
                    </span>
                </div>

                {{-- Ilustrasi Berkas Map Tumpuk --}}
                <div class="relative flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/25 backdrop-blur-md ring-1 ring-white/40 shadow-lg text-white">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['path'] }}"/>
                        </svg>
                    </div>
                    <div class="text-white">
                        <h4 class="text-xl font-black tracking-tight leading-tight">
                            {{ $menu['title'] }}
                        </h4>
                        <p class="text-xs text-white/80 font-medium">Klik untuk menjelajahi seluruh arsip</p>
                    </div>
                </div>
            </div>

            {{-- Folder Body & Aksi Cepat --}}
            <div class="flex flex-1 flex-col p-6">
                <p class="text-xs text-slate-500 leading-relaxed min-h-[3rem]">
                    {{ $menu['desc'] }}
                </p>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                    <a href="{{ $menu['href'] }}"
                       class="btn-primary !py-2.5 !px-4 !text-xs font-bold w-full justify-center">
                        <span>Buka Folder &amp; Telusuri</span>
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════
     SECTION 4 — Dokumen Terbaru (Large Document Cards — UTAMA)
═══════════════════════════════════════════════════════════════ --}}
<div>
    <div class="mb-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <h3 class="text-base font-bold text-slate-900">Dokumen Terbaru</h3>
        </div>
        <a href="{{ route('documents.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline flex items-center gap-1">
            <span>Lihat semua arsip</span>
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
            </svg>
        </a>
    </div>

    @if ($documents->isEmpty())
        {{-- Empty state (styled as document area) --}}
        <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-white py-20 text-center">
            <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100">
                <svg class="h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                </svg>
            </div>
            <h4 class="mt-5 text-base font-bold text-slate-700">Arsip masih kosong</h4>
            <p class="mt-1 max-w-xs text-sm text-slate-400">
                Unggah CV karyawan atau faktur pertama Anda untuk memulai.
            </p>
            <a href="{{ route('documents.create') }}" class="btn-primary mt-6">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Unggah Dokumen Pertama
            </a>
        </div>
    @else
        {{-- LARGE Document Card Grid --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($documents as $doc)
                @php
                    $isPdf   = $doc->file_mime_type === 'application/pdf';
                    $isImage = str_starts_with($doc->file_mime_type ?? '', 'image/');
                    $isCv    = $doc->category?->slug === 'cv-karyawan';
                    $slug    = $doc->category?->slug ?? 'faktur';
                @endphp

                <a href="{{ route('documents.show', $doc->id) }}"
                   class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-card transition-all duration-200 hover:-translate-y-1 hover:shadow-elevated hover:border-slate-300">

                    {{-- Thumbnail Berkas Dokumen Terbaru --}}
                    <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100 flex items-center justify-center border-b border-slate-100">
                        @if ($isImage)
                            <img src="{{ route('documents.file', $doc->id) }}"
                                 alt="{{ $doc->title }}"
                                 loading="lazy"
                                 class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                        @elseif ($isPdf)
                            <div class="flex h-full w-full flex-col items-center justify-center p-4 {{ $isCv ? 'bg-gradient-to-b from-emerald-50/60 to-white' : 'bg-gradient-to-b from-blue-50/60 to-white' }}">
                                <div class="relative flex h-16 w-14 flex-col items-center justify-between rounded-lg bg-white p-2 shadow-md ring-1 ring-slate-300/70 transition-transform group-hover:scale-105">
                                    <div class="absolute right-0 top-0 h-0 w-0 border-b-[12px] border-l-[12px] border-b-transparent border-l-slate-200"></div>
                                    <svg class="h-7 w-7 {{ $isCv ? 'text-emerald-600' : 'text-blue-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $isCv ? 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z' : 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z' }}"/>
                                    </svg>
                                    <span class="rounded bg-red-100 px-1 py-0.2 text-[8px] font-black text-red-600 ring-1 ring-red-200">PDF</span>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                                </svg>
                            </div>
                        @endif

                        {{-- Badge Kategori di Pojok Thumbnail --}}
                        <div class="absolute top-2.5 left-2.5">
                            <span class="inline-flex items-center gap-1 rounded-lg px-2 py-0.5 text-[10px] font-bold shadow-sm backdrop-blur-md {{ $isCv ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white' }}">
                                {{ $isCv ? 'CV Karyawan' : 'Faktur' }}
                            </span>
                        </div>
                    </div>

                    {{-- Document Meta / Body --}}
                    <div class="flex flex-1 flex-col p-4">
                        {{-- Title --}}
                        <h4 class="line-clamp-1 text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors" title="{{ $doc->title }}">
                            {{ $doc->title }}
                        </h4>

                        {{-- Name / Supplier --}}
                        @if ($doc->entity_name)
                            <p class="mt-1 line-clamp-1 text-xs text-slate-500">
                                {{ $doc->entity_name }}
                            </p>
                        @else
                            <p class="mt-1 line-clamp-1 text-xs text-slate-400">
                                {{ $isCv ? 'Data Pelamar' : 'Faktur Toko' }}
                            </p>
                        @endif

                        {{-- Footer meta --}}
                        <div class="mt-3 flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-100 pt-2.5">
                            <span class="font-mono truncate">{{ $doc->document_number ?? '-' }}</span>
                            <span class="shrink-0">{{ $doc->document_date ? $doc->document_date->format('d/m/Y') : $doc->created_at->format('d/m/Y') }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
         

            {{-- "View More" tile --}}
            <a href="{{ route('documents.index') }}"
               class="group flex flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-slate-200 bg-white py-8 text-center transition-all hover:border-brand-300 hover:bg-brand-50/30">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 group-hover:bg-brand-100 group-hover:text-brand-600 transition-all">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-slate-600 group-hover:text-brand-700">Lihat Semua Arsip</p>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $totalDocuments }} berkas tersimpan</p>
                </div>
            </a>
        </div>
    @endif
</div>

{{-- ═══════════════════════════════════════════════════════════════
     SECTION 6 — Rekapitulasi Dokumen (Fitur Rekap di Dashboard)
═══════════════════════════════════════════════════════════════ --}}
<div class="mt-12 rounded-3xl border border-slate-200/90 bg-white p-6 shadow-card sm:p-8" id="section-rekap">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center border-b border-slate-100 pb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                    </svg>
                </span>
                <h3 class="text-lg font-extrabold text-slate-900">Rekapitulasi Dokumen</h3>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Ringkasan arsip CV karyawan dan faktur transaksi toko berdasarkan rentang tanggal.
            </p>
        </div>

        {{-- Export PDF Form --}}
        <form method="GET" action="{{ route('reports.export-pdf') }}" target="_blank">
            <input type="hidden" name="start_date" value="{{ request('start_date') }}">
            <input type="hidden" name="end_date" value="{{ request('end_date') }}">
            <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            <button type="submit" class="btn-secondary !py-2 !px-4 flex items-center gap-2 !text-xs font-semibold shadow-xs">
                <svg class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.656h10.5z"/>
                </svg>
                <span>Cetak / Ekspor PDF Rekap</span>
            </button>
        </form>
    </div>

    {{-- Ringkasan Kartu Rekap (CV vs Faktur vs Nilai) --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Arsip CV Karyawan</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-500 text-white text-xs font-bold">
                    CV
                </span>
            </div>
            <p class="mt-3 text-2xl font-black text-emerald-950">{{ $rekapCvCount }} <span class="text-xs font-normal text-emerald-700">berkas</span></p>
            <p class="mt-1 text-[11px] text-emerald-600">Dokumen riwayat hidup tersimpan</p>
        </div>

        <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800">Arsip Faktur</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-500 text-white text-xs font-bold">
                    INV
                </span>
            </div>
            <p class="mt-3 text-2xl font-black text-blue-950">{{ $rekapFakturCount }} <span class="text-xs font-normal text-blue-700">berkas</span></p>
            <p class="mt-1 text-[11px] text-blue-600">Faktur pembelian & nota supplier</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/70 p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Total Akumulasi Faktur</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">
                    Rp
                </span>
            </div>
            <p class="mt-3 text-2xl font-black text-slate-900 truncate">Rp {{ number_format($rekapFakturAmount, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Total nilai faktur dengan nominal</p>
        </div>
    </div>

    {{-- Filter Toolbar Rekap --}}
    <form method="GET" action="{{ route('dashboard') }}#section-rekap" class="mb-6 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
        <div class="grid gap-3 sm:grid-cols-12 items-end">
            <div class="sm:col-span-3">
                <label for="start_date" class="field-label text-xs">Dari Tanggal</label>
                <input id="start_date" name="start_date" type="date" value="{{ request('start_date') }}" class="field-input !py-2 text-xs">
            </div>

            <div class="sm:col-span-3">
                <label for="end_date" class="field-label text-xs">Sampai Tanggal</label>
                <input id="end_date" name="end_date" type="date" value="{{ request('end_date') }}" class="field-input !py-2 text-xs">
            </div>

            <div class="sm:col-span-3">
                <label for="category_id" class="field-label text-xs">Filter Kategori</label>
                <select id="category_id" name="category_id" class="field-input !py-2 text-xs">
                    <option value="">Semua Dokumen</option>
                    @foreach ($categoriesList as $cat)
                        <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3 flex items-center gap-2">
                <button type="submit" class="btn-primary w-full !py-2 text-xs font-semibold">
                    Tampilkan Rekap
                </button>
                <a href="{{ route('dashboard') }}#section-rekap" class="btn-secondary px-3 !py-2 text-slate-500" title="Reset filter">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>
            </div>
        </div>
    </form>

    {{-- Tabel Rekapitulasi Berkas --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3.5">Jenis</th>
                        <th class="px-4 py-3.5">Judul Dokumen</th>
                        <th class="px-4 py-3.5">Nama Kandidat / Supplier</th>
                        <th class="px-4 py-3.5">No. Dokumen / NIK / HP</th>
                        <th class="px-4 py-3.5">Tanggal</th>
                        <th class="px-4 py-3.5 text-right">Nominal</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rekapDocuments as $rekapDoc)
                        @php
                            $isCvDoc = $rekapDoc->category?->slug === 'cv-karyawan';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3">
                                @if ($isCvDoc)
                                    <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        CV Karyawan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 ring-1 ring-inset ring-blue-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                        Faktur
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-800">
                                <a href="{{ route('documents.show', $rekapDoc->id) }}" class="hover:text-brand-600 hover:underline">
                                    {{ $rekapDoc->title }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $rekapDoc->entity_name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500">
                                {{ $rekapDoc->document_number ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-slate-500">
                                {{ $rekapDoc->document_date ? $rekapDoc->document_date->format('d/m/Y') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-medium text-slate-700">
                                @if ($isCvDoc || $rekapDoc->total_amount <= 0)
                                    <span class="text-slate-400">—</span>
                                @else
                                    Rp {{ number_format($rekapDoc->total_amount, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('documents.show', $rekapDoc->id) }}" class="btn-secondary !py-1 !px-2.5 !text-[11px] font-semibold text-slate-600 hover:text-brand-600">
                                    Buka
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs">
                                Belum ada berkas rekapitulasi yang sesuai dengan periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Animate cards on load
    document.querySelectorAll('.shadow-card').forEach((el, i) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(12px)';
        el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        el.style.transitionDelay = (i * 30) + 'ms';
        requestAnimationFrame(() => requestAnimationFrame(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }));
    });
</script>
@endpush