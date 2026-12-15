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

@if (($draftCount ?? 0) > 0)
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50/90 px-5 py-3.5 text-amber-950 shadow-sm">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
            </span>
            <div>
                <p class="text-xs font-extrabold text-amber-950">Ada {{ $draftCount }} Berkas Draft Belum Diverifikasi</p>
                <p class="text-[11px] text-amber-800">Berkas ini sudah diunggah namun belum disimpan permanen ke arsip.</p>
            </div>
        </div>
        <a href="{{ route('documents.index', ['status' => 'draft']) }}"
           class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-amber-700 transition-colors">
            <span>Lihat &amp; Selesaikan Draft</span>
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
            </svg>
        </a>
    </div>
@endif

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
        {{-- Tampilan Baris Dokumen Terbaru (Optimasi Performa 1000+ Data) --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="border-b border-slate-200/80 bg-slate-50/75 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-5 pr-3">Kategori</th>
                            <th scope="col" class="px-3 py-3.5">Judul Berkas</th>
                            <th scope="col" class="px-3 py-3.5">Pelamar / Rekanan</th>
                            <th scope="col" class="px-3 py-3.5">Nomor Berkas</th>
                            <th scope="col" class="px-3 py-3.5">Tanggal</th>
                            <th scope="col" class="py-3.5 pl-3 pr-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($documents as $doc)
                            @php
                                $isPdf = $doc->file_mime_type === 'application/pdf';
                                $isCv  = $doc->category?->slug === 'cv-karyawan';
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors group">
                                <td class="whitespace-nowrap py-3.5 pl-5 pr-3">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $isCv ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $isCv ? 'bg-emerald-500' : 'bg-blue-500' }}"></span>
                                        {{ $isCv ? 'CV Karyawan' : 'Faktur' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase shrink-0 {{ $isPdf ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $isPdf ? 'PDF' : 'IMG' }}
                                        </span>
                                        <a href="{{ route('documents.show', $doc->id) }}" class="font-bold text-slate-900 hover:text-brand-600 line-clamp-1 transition-colors" title="{{ $doc->title }}">
                                            {{ $doc->title }}
                                        </a>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">
                                    {{ $doc->entity_name ?? ($isCv ? 'Pelamar Kerja' : 'Penerbit Faktur') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 font-mono text-xs text-slate-500">
                                    {{ $doc->document_number ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-500">
                                    {{ $doc->document_date ? $doc->document_date->format('d/m/Y') : $doc->created_at->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('documents.show', $doc->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-brand-600 hover:text-white transition-colors">
                                            <span>Buka</span>
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                                            </svg>
                                        </a>
                                        @if(auth()->user()->isPemilik())
                                            <form method="POST" action="{{ route('documents.destroy', $doc->id) }}" class="inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus dokumen &quot;{{ addslashes($doc->title) }}&quot; secara permanen?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors" title="Hapus Dokumen">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3 flex items-center justify-between text-xs text-slate-500">
                <span>Menampilkan 8 berkas terbaru</span>
                <a href="{{ route('documents.index') }}" class="font-bold text-brand-600 hover:text-brand-700 hover:underline flex items-center gap-1">
                    <span>Lihat seluruh arsip ({{ $totalDocuments }})</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                    </svg>
                </a>
            </div>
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
                                <div class="flex items-center justify-center gap-1">
                                    <a href="{{ route('documents.show', $rekapDoc->id) }}" class="btn-secondary !py-1 !px-2.5 !text-[11px] font-semibold text-slate-600 hover:text-brand-600">
                                        Buka
                                    </a>
                                    @if(auth()->user()->isPemilik())
                                        <form method="POST" action="{{ route('documents.destroy', $rekapDoc->id) }}" class="inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus dokumen &quot;{{ addslashes($rekapDoc->title) }}&quot; secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors" title="Hapus Dokumen">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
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