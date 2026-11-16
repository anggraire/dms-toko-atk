@extends('layouts.app')

@section('title', 'Unggah Dokumen Baru')
@section('heading', 'Unggah Berkas Baru')
@section('subheading', 'Arsip Digital CV Karyawan & Faktur Transaksi')

@section('content')
    <div class="mx-auto max-w-3xl">
        {{-- Stepper Progress Indicator --}}
        <div class="mb-8 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-600 text-sm font-bold text-white shadow-md shadow-brand-500/20">1</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Unggah Berkas</h3>
                    <p class="text-xs text-slate-500 font-medium">Single / Multiple Drag &amp; Drop</p>
                </div>
            </div>
            <div class="h-0.5 w-12 bg-slate-200 sm:w-20"></div>
            <div class="flex items-center gap-3 opacity-60">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-600">2</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Pemindaian OCR</h3>
                    <p class="text-xs text-slate-500 font-medium">Ekstraksi otomatis</p>
                </div>
            </div>
            <div class="h-0.5 w-12 bg-slate-200 sm:w-20"></div>
            <div class="flex items-center gap-3 opacity-60">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-600">3</span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Penyimpanan</h3>
                    <p class="text-xs text-slate-500 font-medium">Arsip tersimpan rapi</p>
                </div>
            </div>
        </div>

        {{-- Upload Container Card --}}
        <div class="card-base p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-lg font-bold text-slate-900">Pilih atau Tarik Berkas ke Sini</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Mendukung unggah satu berkas atau banyak berkas sekaligus (multiple upload). Sistem otomatis membaca dan mengelompokkan sebagai <strong>CV Karyawan</strong> atau <strong>Faktur</strong>.
                </p>
            </div>

            <form id="upload-form" method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" novalidate>
                @csrf

                {{-- Drag and Drop Upload Zone --}}
                <div id="drop-zone"
                     class="group relative flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-8 sm:p-10 text-center transition-all hover:border-brand-500 hover:bg-brand-50/20 cursor-pointer">
                    
                    {{-- Hidden Native File Input with multiple attribute --}}
                    <input id="documents-input" name="documents[]" type="file"
                           accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf"
                           multiple
                           class="absolute inset-0 h-full w-full cursor-pointer opacity-0">

                    <div id="drop-icon-box" class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white text-brand-600 shadow-md ring-1 ring-slate-200/80 transition-all group-hover:scale-110 group-hover:bg-brand-600 group-hover:text-white">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z"/>
                        </svg>
                    </div>

                    <h3 class="mt-4 text-base font-bold text-slate-900">
                        <span class="text-brand-600 group-hover:underline">Klik untuk memilih berkas</span> atau seret (drag &amp; drop) ke area ini
                    </h3>
                    <p class="mt-1.5 text-xs text-slate-500">
                        Bisa pilih <strong>satu atau banyak berkas</strong> sekaligus &bull; Format: <span class="font-semibold text-slate-700">JPG, PNG, WEBP, PDF</span> (Maks. 10 MB/berkas)
                    </p>

                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <span class="badge-emerald !text-[11px]">✨ Deteksi Otomatis CV / Faktur</span>
                        <span class="badge-blue !text-[11px]">⚡ Mendukung Multiple Upload</span>
                        <span class="badge-slate !text-[11px]">🔒 Arsip Terenkripsi Aman</span>
                    </div>
                </div>

                {{-- Errors Notification --}}
                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50/80 p-4 text-xs text-rose-800">
                        <div class="flex items-center gap-2 font-bold text-rose-900 mb-1">
                            <svg class="h-4 w-4 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <span>Gagal mengunggah berkas:</span>
                        </div>
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $msg)
                                <li>{{ is_array($msg) ? implode(', ', $msg) : $msg }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Selected Files Queue Container --}}
                <div id="file-queue-section" class="mt-6 hidden">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                        <div class="flex items-center gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Berkas Terpilih</h3>
                            <span id="queue-count-badge" class="badge-brand font-mono font-bold !text-[11px]">0 Berkas</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span id="queue-total-size" class="text-xs font-medium text-slate-500">Total: 0 KB</span>
                            <button type="button" id="clear-all-btn" class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline">
                                Bersihkan Semua
                            </button>
                        </div>
                    </div>

                    {{-- List of selected files --}}
                    <div id="files-list" class="mt-3 max-h-72 overflow-y-auto space-y-2 pr-1 divide-y divide-slate-100">
                        {{-- Injected dynamically via JS --}}
                    </div>

                    {{-- Batch notice if multiple files --}}
                    <div id="batch-notice" class="mt-4 hidden rounded-xl border border-blue-200 bg-blue-50/70 p-3 text-xs text-blue-900 flex items-start gap-2.5">
                        <svg class="h-4 w-4 shrink-0 text-blue-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                        </svg>
                        <div>
                            <strong class="font-bold">Mode Unggah Massal:</strong>
                            <p class="mt-0.5 text-blue-800">Berkas akan diunggah dengan cepat dan Anda dapat memeriksa dan memverifikasi data berkas pada form sebelum disimpan permanen ke arsip.</p>
                        </div>
                    </div>
                </div>

                {{-- Action Submit Footer --}}
                <div class="mt-8 flex items-center justify-between border-t border-slate-100 pt-6">
                    <a href="{{ route('documents.index') }}" class="btn-secondary">Batal</a>
                    <button id="submit-btn" type="submit" disabled class="btn-primary !px-6 opacity-50 cursor-not-allowed">
                        <svg id="submit-icon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                        </svg>
                        <span id="submit-text">Pilih Berkas Terlebih Dahulu</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Pop-up Peringatan Format Berkas Tidak Valid --}}
    <div id="format-error-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm transition-opacity" role="dialog" aria-modal="true">
        <div class="relative w-full max-w-md transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all sm:p-7">
            {{-- Icon Peringatan --}}
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 mb-4 ring-8 ring-rose-50">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
            </div>

            <div class="text-center">
                <h3 class="text-base font-extrabold text-slate-900">Format Berkas Tidak Didukung</h3>
                <p class="mt-2 text-xs text-slate-600 leading-relaxed">
                    Sistem hanya menerima dokumen berformat <strong class="text-slate-900">JPG, JPEG, PNG, WEBP</strong>, atau <strong class="text-slate-900">PDF</strong> (Maksimal 10 MB per berkas).
                </p>
            </div>

            {{-- Daftar berkas yang ditolak --}}
            <div id="rejected-files-box" class="mt-4 rounded-xl border border-rose-200 bg-rose-50/80 p-3 text-left">
                <p class="text-[11px] font-bold text-rose-900 mb-1">Berkas berikut tidak dapat diunggah:</p>
                <ul id="rejected-files-list" class="max-h-28 overflow-y-auto list-disc pl-4 text-[11px] text-rose-700 space-y-0.5">
                    {{-- Dinamis via JS --}}
                </ul>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="button" id="close-format-modal" class="btn-primary w-full justify-center !py-2.5 !text-xs font-bold">
                    Mengerti &amp; Pilih Ulang
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const dropZone = document.getElementById('drop-zone');
        const input = document.getElementById('documents-input');
        const queueSection = document.getElementById('file-queue-section');
        const filesList = document.getElementById('files-list');
        const countBadge = document.getElementById('queue-count-badge');
        const totalSizeText = document.getElementById('queue-total-size');
        const clearAllBtn = document.getElementById('clear-all-btn');
        const batchNotice = document.getElementById('batch-notice');
        const form = document.getElementById('upload-form');
        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        const formatModal = document.getElementById('format-error-modal');
        const rejectedFilesList = document.getElementById('rejected-files-list');
        const closeFormatModalBtn = document.getElementById('close-format-modal');

        // Allowed MIME types and extensions
        const allowedExtensions = ['.jpg', '.jpeg', '.png', '.webp', '.pdf'];
        const allowedMimePrefixes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        const maxSizeBytes = 10 * 1024 * 1024; // 10 MB

        function isFileValid(file) {
            const ext = '.' + (file.name.split('.').pop() || '').toLowerCase();
            const hasValidExt = allowedExtensions.includes(ext);
            const hasValidMime = file.type ? (allowedMimePrefixes.includes(file.type) || file.type.startsWith('image/')) : hasValidExt;
            const hasValidSize = file.size > 0 && file.size <= maxSizeBytes;

            let errorReason = null;
            if (!hasValidExt && !hasValidMime) {
                errorReason = 'Format berkas "' + ext + '" tidak didukung';
            } else if (file.size > maxSizeBytes) {
                errorReason = 'Ukuran melebihi batas (maks. 10 MB)';
            }

            return { valid: !errorReason, reason: errorReason };
        }

        function showFormatWarningPopup(invalidFiles) {
            if (!invalidFiles.length) return;
            rejectedFilesList.innerHTML = '';
            invalidFiles.forEach(item => {
                const li = document.createElement('li');
                li.innerHTML = `<span class="font-bold text-rose-950">${item.file.name}</span> &mdash; <span class="italic text-rose-600">${item.reason}</span>`;
                rejectedFilesList.appendChild(li);
            });
            formatModal.classList.remove('hidden');
        }

        closeFormatModalBtn.addEventListener('click', () => {
            formatModal.classList.add('hidden');
        });

        // Close modal on backdrop click
        formatModal.addEventListener('click', (e) => {
            if (e.target === formatModal) {
                formatModal.classList.add('hidden');
            }
        });

        // Maintain an array of File objects using DataTransfer
        let selectedFiles = [];

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        }

        function updateNativeInput() {
            const dt = new DataTransfer();
            selectedFiles.forEach(file => dt.items.add(file));
            input.files = dt.files;
            renderFileList();
        }

        function addFiles(newFiles) {
            const maxFiles = 50;
            const existingNames = new Set(selectedFiles.map(f => f.name + '_' + f.size));
            const invalidList = [];

            for (let i = 0; i < newFiles.length; i++) {
                const file = newFiles[i];

                // Validasi format dan ukuran berkas
                const check = isFileValid(file);
                if (!check.valid) {
                    invalidList.push({ file, reason: check.reason });
                    continue; // Tolak berkas yang tidak sesuai format
                }

                if (selectedFiles.length >= maxFiles) {
                    alert('Maksimal ' + maxFiles + ' berkas dalam sekali unggah.');
                    break;
                }
                const key = file.name + '_' + file.size;
                if (!existingNames.has(key)) {
                    selectedFiles.push(file);
                    existingNames.add(key);
                }
            }

            // Tampilkan pop up jika ada berkas yang formatnya ditolak
            if (invalidList.length > 0) {
                showFormatWarningPopup(invalidList);
            }

            updateNativeInput();
        }

        function removeFile(index) {
            selectedFiles.splice(index, 1);
            updateNativeInput();
        }

        function clearAll() {
            selectedFiles = [];
            updateNativeInput();
        }

        function renderFileList() {
            filesList.innerHTML = '';
            const count = selectedFiles.length;

            if (count === 0) {
                queueSection.classList.add('hidden');
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                submitText.textContent = 'Pilih Berkas Terlebih Dahulu';
                return;
            }

            queueSection.classList.remove('hidden');
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');

            let totalBytes = 0;
            selectedFiles.forEach(f => totalBytes += f.size);

            countBadge.textContent = count + ' Berkas';
            totalSizeText.textContent = 'Total: ' + formatBytes(totalBytes);

            if (count === 1) {
                batchNotice.classList.add('hidden');
                submitText.textContent = 'Lanjut ke Form Cek Data';
            } else {
                batchNotice.classList.remove('hidden');
                submitText.textContent = 'Unggah & Cek Data (' + count + ' Berkas)';
            }

            selectedFiles.forEach((file, idx) => {
                const isImage = file.type.startsWith('image/');
                const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl hover:bg-slate-50 transition-colors';

                const iconHtml = isPdf
                    ? `<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-700 font-mono text-[10px] font-black">PDF</div>`
                    : (isImage
                        ? `<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 font-mono text-[10px] font-black">IMG</div>`
                        : `<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700 font-mono text-[10px] font-black">DOC</div>`
                    );

                row.innerHTML = `
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        ${iconHtml}
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold text-slate-800" title="${file.name}">${file.name}</p>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span class="text-[11px] text-slate-500 font-medium">${formatBytes(file.size)}</span>
                                <span class="inline-block h-1 w-1 rounded-full bg-slate-300"></span>
                                <span class="text-[10px] ${isImage ? 'text-emerald-600 font-semibold' : 'text-slate-500'}">
                                    ${isImage ? '✨ OCR Otomatis' : 'Dokumen PDF'}
                                </span>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-remove-item p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus berkas ini">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                `;

                row.querySelector('.btn-remove-item').addEventListener('click', (e) => {
                    e.stopPropagation();
                    removeFile(idx);
                });

                filesList.appendChild(row);
            });
        }

        // Drag and drop event listeners
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.add('border-brand-500', 'bg-brand-50/40', 'scale-[1.01]');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('border-brand-500', 'bg-brand-50/40', 'scale-[1.01]');
            });
        });

        dropZone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                addFiles(e.dataTransfer.files);
            }
        });

        input.addEventListener('change', () => {
            if (input.files && input.files.length > 0) {
                addFiles(input.files);
            }
        });

        clearAllBtn.addEventListener('click', clearAll);

        // Form submit spinner
        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
            submitBtn.innerHTML = `
                <svg class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Memproses Berkas…</span>
            `;
        });
    })();
</script>
@endpush
