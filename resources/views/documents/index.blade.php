@extends('layouts.app')

@section('title', 'Daftar Dokumen')
@section('heading', 'Arsip Dokumen')
@section('subheading', 'CV Karyawan & Faktur')

@section('content')

{{-- ─── Tab Filter Cepat (Single-Click Filtering) ───────────────────── --}}
<div class="mb-5 flex flex-wrap items-center gap-2">
    {{-- Tab Semua --}}
    <a href="{{ route('documents.index') }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ !request('category_slug') && !request('category_id') ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200/90 hover:bg-slate-50' }}">
        <span>Semua Berkas</span>
        <span class="rounded-full bg-slate-200/40 px-2 py-0.5 text-[10px]">{{ $documents->total() }}</span>
    </a>

    {{-- Tab CV Karyawan --}}
    <a href="{{ route('documents.index', ['category_slug' => 'cv-karyawan']) }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ request('category_slug') === 'cv-karyawan' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20 ring-2 ring-emerald-500/30' : 'bg-white text-emerald-800 border border-emerald-200 hover:bg-emerald-50/50' }}">
        <span class="h-2 w-2 rounded-full {{ request('category_slug') === 'cv-karyawan' ? 'bg-white' : 'bg-emerald-500' }}"></span>
        <span>CV Karyawan</span>
    </a>

    {{-- Tab Faktur --}}
    <a href="{{ route('documents.index', ['category_slug' => 'faktur']) }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ request('category_slug') === 'faktur' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20 ring-2 ring-blue-500/30' : 'bg-white text-blue-800 border border-blue-200 hover:bg-blue-50/50' }}">
        <span class="h-2 w-2 rounded-full {{ request('category_slug') === 'faktur' ? 'bg-white' : 'bg-blue-500' }}"></span>
        <span>Faktur Transaksi</span>
    </a>
</div>

{{-- ─── Filter & Search Toolbar ─────────────────────────────────────── --}}
<div class="card-base mb-6 p-4">
    <form method="GET" action="{{ route('documents.index') }}" class="grid gap-3 sm:grid-cols-12 items-end">
        <div class="sm:col-span-7">
            <label for="search" class="field-label">Cari Arsip</label>
            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                </div>
                <input id="search" name="search" type="text" value="{{ request('search') }}"
                       placeholder="Cari nama pelamar, nomor berkas, atau supplier..."
                       class="field-input !pl-10">
            </div>
        </div>

        <div class="sm:col-span-3">
            <label for="category_id" class="field-label">Kategori</label>
            <select id="category_id" name="category_id" class="field-input">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id || request('category_slug') == $cat->slug)>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="sm:col-span-2 flex items-center gap-2">
            <button type="submit" class="btn-primary w-full !py-2.5">Terapkan</button>
            @if(request()->hasAny(['search','category_id','category_slug']))
                <a href="{{ route('documents.index') }}"
                   class="btn-secondary !p-2.5 shrink-0" title="Reset filter">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>
            @endif
        </div>
    </form>

    {{-- Active Filter Chips --}}
    @if(request()->hasAny(['search','category_id','category_slug']))
        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
            <span class="text-xs font-semibold text-slate-500">Filter aktif:</span>
            @if(request('search'))
                <span class="badge-slate">Pencarian: "{{ request('search') }}"</span>
            @endif
            @if(request('category_id') || request('category_slug'))
                @php
                    $activeCat = request('category_id')
                        ? $categories->firstWhere('id', request('category_id'))
                        : $categories->firstWhere('slug', request('category_slug'));
                @endphp
                @if($activeCat)
                    <span class="{{ $activeCat->slug === 'cv-karyawan' ? 'badge-emerald' : 'badge-slate' }} font-bold">
                        📁 {{ $activeCat->name }}
                    </span>
                @endif
            @endif
            <a href="{{ route('documents.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Hapus semua</a>
        </div>
    @endif
</div>

{{-- ─── Document Card Grid ────────────────────────────────────────────── --}}
@if ($documents->isEmpty())
    <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-white py-20 text-center">
        <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100">
            <svg class="h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
            </svg>
        </div>
        <h3 class="mt-5 text-base font-bold text-slate-700">Tidak ada dokumen yang sesuai</h3>
        <p class="mt-1 max-w-sm text-sm text-slate-400">
            Coba ubah kata kunci pencarian, ganti filter, atau unggah dokumen baru.
        </p>
        <div class="mt-6 flex justify-center gap-3">
            @if(request()->hasAny(['search','category_id','category_slug']))
                <a href="{{ route('documents.index') }}" class="btn-secondary">Reset Filter</a>
            @endif
            <a href="{{ route('documents.create') }}" class="btn-primary">Unggah Dokumen</a>
        </div>
    </div>
@else
    {{-- Result count --}}
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-slate-500">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ $documents->firstItem() }}–{{ $documents->lastItem() }}</span>
            dari <span class="font-semibold text-slate-700">{{ $documents->total() }}</span> dokumen
        </p>
    </div>

    {{-- ── 1 Card per Berkas: Thumbnail + Keterangan Singkat ────────────── --}}
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($documents as $doc)
            @php
                $isPdf   = $doc->file_mime_type === 'application/pdf';
                $isImage = str_starts_with($doc->file_mime_type ?? '', 'image/');
                $isCv    = $doc->category?->slug === 'cv-karyawan';
            @endphp

            <a href="{{ route('documents.show', $doc->id) }}"
               class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-card transition-all duration-200 hover:-translate-y-1 hover:shadow-elevated hover:border-slate-300">

                {{-- Thumbnail Area --}}
                <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100 flex items-center justify-center border-b border-slate-100">
                    @if ($isImage)
                        <img src="{{ route('documents.file', $doc->id) }}"
                             alt="{{ $doc->title }}"
                             loading="lazy"
                             class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                    @elseif ($isPdf)
                        <div class="flex h-full w-full flex-col items-center justify-center p-4 {{ $isCv ? 'bg-gradient-to-b from-emerald-50/60 to-white' : 'bg-gradient-to-b from-blue-50/60 to-white' }}">
                            <div class="relative flex h-20 w-16 flex-col items-center justify-between rounded-lg bg-white p-2.5 shadow-md ring-1 ring-slate-300/70 transition-transform group-hover:scale-105">
                                <div class="absolute right-0 top-0 h-0 w-0 border-b-[14px] border-l-[14px] border-b-transparent border-l-slate-200"></div>
                                <svg class="h-8 w-8 {{ $isCv ? 'text-emerald-600' : 'text-blue-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $isCv ? 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z' : 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z' }}"/>
                                </svg>
                                <span class="rounded bg-red-100 px-1.5 py-0.5 text-[9px] font-black text-red-600 ring-1 ring-red-200">PDF</span>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-col items-center gap-2 text-slate-400">
                            <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                            </svg>
                        </div>
                    @endif

                    {{-- Badge Kategori --}}
                    <div class="absolute top-2.5 left-2.5">
                        <span class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold shadow-sm {{ $isCv ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white' }}">
                            {{ $isCv ? 'CV Karyawan' : 'Faktur' }}
                        </span>
                    </div>
                </div>

                {{-- Keterangan Singkat Berkas --}}
                <div class="flex flex-1 flex-col p-4">
                    {{-- Judul --}}
                    <h4 class="line-clamp-1 text-sm font-bold text-slate-900 group-hover:text-brand-600 transition-colors" title="{{ $doc->title }}">
                        {{ $doc->title }}
                    </h4>

                    {{-- Nama Entitas / Pelamar / Supplier --}}
                    @if ($doc->entity_name)
                        <p class="mt-1 line-clamp-1 text-xs text-slate-500">
                            {{ $doc->entity_name }}
                        </p>
                    @else
                        <p class="mt-1 line-clamp-1 text-xs text-slate-400">
                            {{ $isCv ? 'Data Pelamar' : 'Faktur Toko' }}
                        </p>
                    @endif

                    {{-- Nomor & Tanggal Berkas --}}
                    <div class="mt-3 flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-100 pt-2.5">
                        <span class="font-mono truncate">{{ $doc->document_number ?? '-' }}</span>
                        <span class="shrink-0">{{ $doc->document_date ? $doc->document_date->format('d/m/Y') : $doc->created_at->format('d/m/Y') }}</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if ($documents->hasPages())
        <div class="mt-8 flex justify-center">
            {{ $documents->links() }}
        </div>
    @endif
@endif

@endsection