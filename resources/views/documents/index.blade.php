@extends('layouts.app')

@section('title', 'Daftar Dokumen')
@section('heading', 'Arsip Dokumen')
@section('subheading', 'CV Karyawan & Faktur')

@section('content')

{{-- ─── Tab Filter Cepat (Single-Click Filtering) ───────────────────── --}}
<div class="mb-5 flex flex-wrap items-center gap-2">
    {{-- Tab Semua --}}
    <a href="{{ route('documents.index') }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ !request('category_slug') && !request('category_id') && request('status') !== 'draft' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200/90 hover:bg-slate-50' }}">
        <span>Semua Berkas</span>
        @if(request('status') !== 'draft' && !request('category_slug') && !request('category_id'))
            <span class="rounded-full bg-slate-200/40 px-2 py-0.5 text-[10px]">{{ $documents->total() }}</span>
        @endif
    </a>

    {{-- Tab CV Karyawan --}}
    <a href="{{ route('documents.index', ['category_slug' => 'cv-karyawan']) }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ request('category_slug') === 'cv-karyawan' && request('status') !== 'draft' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20 ring-2 ring-emerald-500/30' : 'bg-white text-emerald-800 border border-emerald-200 hover:bg-emerald-50/50' }}">
        <span class="h-2 w-2 rounded-full {{ request('category_slug') === 'cv-karyawan' && request('status') !== 'draft' ? 'bg-white' : 'bg-emerald-500' }}"></span>
        <span>CV Karyawan</span>
    </a>

    {{-- Tab Faktur --}}
    <a href="{{ route('documents.index', ['category_slug' => 'faktur']) }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ request('category_slug') === 'faktur' && request('status') !== 'draft' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20 ring-2 ring-blue-500/30' : 'bg-white text-blue-800 border border-blue-200 hover:bg-blue-50/50' }}">
        <span class="h-2 w-2 rounded-full {{ request('category_slug') === 'faktur' && request('status') !== 'draft' ? 'bg-white' : 'bg-blue-500' }}"></span>
        <span>Faktur Transaksi</span>
    </a>

    {{-- Tab Draft (Belum Diverifikasi) --}}
    <a href="{{ route('documents.index', ['status' => 'draft']) }}"
       class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition-all {{ request('status') === 'draft' ? 'bg-amber-600 text-white shadow-md shadow-amber-600/20 ring-2 ring-amber-500/30' : 'bg-white text-amber-800 border border-amber-200 hover:bg-amber-50/50' }}">
        <span class="h-2 w-2 rounded-full {{ request('status') === 'draft' ? 'bg-white' : 'bg-amber-500' }}"></span>
        <span>Draft (Belum Disimpan)</span>
        @if (($draftCount ?? 0) > 0)
            <span class="rounded-full {{ request('status') === 'draft' ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-800' }} px-2 py-0.5 text-[10px]">{{ $draftCount }}</span>
        @endif
    </a>
</div>

{{-- ─── Filter & Search Toolbar ─────────────────────────────────────── --}}
<div class="card-base mb-6 p-4">
    <form method="GET" action="{{ route('documents.index') }}" class="grid gap-3 sm:grid-cols-12 items-end">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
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

    {{-- ── Tampilan Baris Dokumen (Optimasi Performa 1000+ Data) ────────── --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-card">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="border-b border-slate-200/80 bg-slate-50/75 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="py-3.5 pl-5 pr-3">Kategori</th>
                        <th scope="col" class="px-3 py-3.5">Judul Dokumen</th>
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
                            {{-- Kategori --}}
                            <td class="whitespace-nowrap py-3.5 pl-5 pr-3">
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold {{ $isCv ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $isCv ? 'bg-emerald-500' : 'bg-blue-500' }}"></span>
                                    {{ $isCv ? 'CV Karyawan' : 'Faktur' }}
                                </span>
                            </td>

                            {{-- Judul & Format --}}
                            <td class="px-3 py-3.5">
                                <div class="flex items-center gap-2">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase shrink-0 {{ $isPdf ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $isPdf ? 'PDF' : 'IMG' }}
                                    </span>
                                    <a href="{{ $doc->isDraft() ? route('documents.verify', $doc->id) : route('documents.show', $doc->id) }}" class="font-bold text-slate-900 hover:text-brand-600 line-clamp-1 transition-colors" title="{{ $doc->title }}">
                                        {{ $doc->title }}
                                    </a>
                                    @if ($doc->isDraft())
                                        <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 shrink-0">DRAFT</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Pelamar / Rekanan --}}
                            <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-600">
                                {{ $doc->entity_name ?? ($isCv ? 'Pelamar Kerja' : 'Penerbit Faktur') }}
                            </td>

                            {{-- Nomor Berkas --}}
                            <td class="whitespace-nowrap px-3 py-3.5 font-mono text-xs text-slate-500">
                                {{ $doc->document_number ?? '-' }}
                            </td>

                            {{-- Tanggal --}}
                            <td class="whitespace-nowrap px-3 py-3.5 text-xs text-slate-500">
                                {{ $doc->document_date ? $doc->document_date->format('d/m/Y') : $doc->created_at->format('d/m/Y') }}
                            </td>

                            {{-- Aksi --}}
                            <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if ($doc->isDraft())
                                        <a href="{{ route('documents.verify', $doc->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-2.5 py-1 text-xs font-semibold text-white hover:bg-amber-600 transition-colors">
                                            <span>Verifikasi</span>
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                                            </svg>
                                        </a>
                                        <form method="POST" action="{{ route('documents.verify.discard', $doc->id) }}" class="inline"
                                              onsubmit="return confirm('Batalkan dan hapus draft &quot;{{ addslashes($doc->title) }}&quot; secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors" title="Hapus Draft">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('documents.show', $doc->id) }}"
                                           class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-brand-600 hover:text-white transition-colors">
                                            <span>Buka</span>
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                                            </svg>
                                        </a>
                                        @if(auth()->user()->isPemilik())
                                            <a href="{{ route('documents.edit', $doc->id) }}"
                                               class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors" title="Edit Dokumen">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                                                </svg>
                                            </a>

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
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if ($documents->hasPages())
        <div class="mt-8 flex justify-center">
            {{ $documents->links() }}
        </div>
    @endif
@endif

@endsection