<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Category;
use App\Models\Document;
use App\Services\AuditLogger;
use App\Services\OcrEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DocumentController extends Controller
{
    private const DISK = 'private';

    public function __construct(private OcrEngineService $ocr)
    {
    }

    public function index(Request $request): View
    {
        // Select kolom spesifik (menghindari load teks ocr yang besar, optimasi performa 1000+ data)
        $query = Document::with(['category:id,name,slug'])
            ->select([
                'id',
                'title',
                'document_number',
                'entity_name',
                'phone_number',
                'email',
                'address',
                'document_date',
                'category_id',
                'file_mime_type',
                'file_size',
                'total_amount',
                'created_at',
                'status',
            ]);

        // Filter status (default: selain draft)
        $status = $request->input('status');
        if ($status === Document::STATUS_DRAFT) {
            $query->where('status', Document::STATUS_DRAFT);
            if (! $request->user()->isPemilik()) {
                $query->where('created_by', $request->user()->id);
            }
        } elseif ($status && $status !== 'all') {
            $query->where('status', $status);
        } elseif ($status !== 'all') {
            $query->where('status', '!=', Document::STATUS_DRAFT);
        } elseif (! $request->user()->isPemilik()) {
            $query->where(function ($q) use ($request) {
                $q->where('status', '!=', Document::STATUS_DRAFT)
                  ->orWhere('created_by', $request->user()->id);
            });
        }

        // Filter pencarian berdasarkan judul, nomor dokumen, atau supplier/pelamar
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('document_number', 'like', "%{$search}%")
                  ->orWhere('entity_name', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan kategori (category_id atau category_slug)
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        } elseif ($categorySlug = $request->input('category_slug')) {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        $documents = $query->latest('document_date')->latest('id')->paginate(25)->withQueryString();
        $categories = Category::orderBy('name')->get(['id', 'name', 'slug']);

        $draftQuery = Document::where('status', Document::STATUS_DRAFT);
        if (! $request->user()->isPemilik()) {
            $draftQuery->where('created_by', $request->user()->id);
        }
        $draftCount = $draftQuery->count();

        return view('documents.index', [
            'documents' => $documents,
            'categories' => $categories,
            'draftCount' => $draftCount,
            'activeStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('documents.create');
    }

    /** 
     * Simpan file: Mendukung single file maupun multiple (drag & drop massal).
     * Berkas disimpan cepat sebagai DRAFT, lalu diarahkan ke form verifikasi untuk cek data sebelum submit.
     */
    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $files = $request->file('documents');
        if (! $files && $request->hasFile('document')) {
            $files = [$request->file('document')];
        }

        if (empty($files)) {
            return back()->with('error', 'Pilih minimal satu berkas dokumen.');
        }

        $defaultCategories = Category::all()->keyBy('slug');
        $createdDocuments = [];

        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $path = $file->store('documents', self::DISK);
            $rawTitle = Str::limit(pathinfo($originalName, PATHINFO_FILENAME), 255, '');

            // Deteksi cepat jenis kategori dari nama berkas tanpa membebani server
            $categorySlug = 'cv-karyawan';
            if (preg_match('/faktur|inv|nota|kwitansi|receipt|tagihan|pembelian|supplier/i', $originalName)) {
                $categorySlug = 'faktur';
            } elseif (preg_match('/cv|resume|curriculum|pelamar|lamaran|karyawan/i', $originalName)) {
                $categorySlug = 'cv-karyawan';
            }

            $catId = $defaultCategories[$categorySlug]->id ?? $defaultCategories->first()?->id;

            $document = Document::create([
                'title' => $rawTitle,
                'status' => Document::STATUS_DRAFT,
                'file_path' => $path,
                'file_mime_type' => $mime,
                'file_size' => $file->getSize(),
                'category_id' => $catId,
                'entity_name' => null,
                'document_number' => null,
                'document_date' => now()->toDateString(),
                'total_amount' => 0,
                'payment_status' => 'n/a',
                'importance_level' => 'biasa',
                'ocr_text' => null,
                'created_by' => $request->user()->id,
            ]);

            AuditLogger::log('upload', $document->id, "Mengunggah berkas \"{$originalName}\"");
            $createdDocuments[] = $document;
        }

        // Arahkan selalu ke form cek data (verifikasi) sebelum submit permanen
        $firstDoc = $createdDocuments[0];
        $totalUploaded = count($createdDocuments);

        $redirect = redirect()->route('documents.verify', $firstDoc->id);

        if ($totalUploaded > 1) {
            $redirect->with('status', "Berhasil mengunggah {$totalUploaded} berkas. Silakan periksa data berkas pertama sebelum disimpan.");
        } else {
            $redirect->with('status', 'Berkas berhasil diunggah. Silakan periksa data sebelum disimpan ke arsip.');
        }

        return $redirect;
    }

    /**
     * Jalankan OCR lokal dan kembalikan hasilnya sebagai JSON untuk mengisi form verifikasi.
     */
    public function ocr(int $id): JsonResponse
    {
        @set_time_limit(180);

        $document = Document::findOrFail($id);
        $this->authorizeAccess($document);

        if (! $this->ocr->canRead($document->file_mime_type)) {
            return response()->json([
                'ok' => false,
                'message' => 'File PDF tidak dibaca otomatis. Isi data dokumen secara manual.',
            ], 422);
        }

        try {
            $result = $this->ocr->analyze(Storage::disk(self::DISK)->path($document->file_path));
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'message' => 'OCR gagal dijalankan. Isi data dokumen secara manual.',
            ], 500);
        }

        $fields = $result['fields'];

        // Cocokkan slug kategori hasil tebakan OCR ke ID kategori di database
        if (! empty($fields['category_slug'])) {
            $category = Category::where('slug', $fields['category_slug'])->first();
            if ($category) {
                $fields['category_id'] = $category->id;
            }
        }

        // Muat ulang status terbaru dari DB untuk mencegah race condition:
        // jika user sudah menekan "Simpan Permanen" sebelum OCR selesai,
        // jangan timpa data yang sudah diverifikasi dan disimpan user.
        $document->refresh();
        if ($document->isDraft()) {
            $items = $fields['items'] ?? [];
            $fillableFields = array_filter(
                array_diff_key($fields, ['items' => true, 'category_slug' => true]),
                fn ($value) => $value !== null
            );

            DB::transaction(function () use ($document, $result, $fillableFields, $items) {
                $document->update(array_merge(
                    ['ocr_text' => $result['text']],
                    $fillableFields
                ));

                if (! empty($items) && $document->items()->count() === 0) {
                    $document->items()->createMany($items);
                }
            });
        }

        AuditLogger::log('ocr', $document->id, 'Menjalankan OCR pada dokumen');

        return response()->json([
            'ok' => true,
            'text' => $result['text'],
            'fields' => $fields,
            'sources' => $result['sources'],
            'warnings' => $result['warnings'],
        ]);
    }

    public function verify(int $id): View
    {
        $document = Document::with('items')->findOrFail($id);
        $this->authorizeAccess($document);

        $pendingDraftsCount = Document::where('status', Document::STATUS_DRAFT)
            ->where('created_by', auth()->id())
            ->count();

        return view('documents.verify', [
            'document' => $document,
            'categories' => Category::orderBy('name')->get(),
            'pendingDraftsCount' => $pendingDraftsCount,
        ]);
    }

    public function updateDraft(UpdateDocumentRequest $request, int $id): RedirectResponse
    {
        $document = Document::findOrFail($id);
        $this->authorizeAccess($document);

        $data = $request->validated();

        $items = collect($data['items'] ?? [])
            ->filter(fn ($item) => filled($item['item_name'] ?? null))
            ->map(fn ($item) => [
                'item_name' => $item['item_name'],
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'unit_price' => (float) ($item['unit_price'] ?? 0),
            ])
            ->values();

        unset($data['items']);

        $total = $data['total_amount'] ?? null;
        if (($total === null || (float) $total === 0.0) && $items->isNotEmpty()) {
            $total = $items->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
        }

        $data['payment_status'] = $data['payment_status'] ?? 'n/a';

        // Jika nomor dokumen tidak diisi atau jika kategori CV tidak memiliki NIK,
        // gunakan nomor berkas unik berbasis primary key ID dokumen (contoh: CV-000042)
        $category = Category::find($data['category_id'] ?? $document->category_id);
        if (blank($data['document_number'] ?? null)) {
            $data['document_number'] = $document->generateArchiveNumber($category);
        }

        DB::transaction(function () use ($document, $data, $items, $total) {
            $document->update(array_merge($data, [
                'total_amount' => $total ?? 0,
                'status' => Document::STATUS_TERSIMPAN,
            ]));

            $document->items()->delete();

            if ($items->isNotEmpty()) {
                $document->items()->createMany($items->all());
            }
        });

        AuditLogger::log('save', $document->id, "Menyimpan dokumen \"{$document->title}\" setelah verifikasi");

        // Periksa apakah masih ada berkas draft lain yang menunggu verifikasi (misal dari multiple upload)
        $nextDraft = Document::where('status', Document::STATUS_DRAFT)
            ->where('created_by', $request->user()->id)
            ->where('id', '!=', $document->id)
            ->oldest('id')
            ->first();

        if ($nextDraft) {
            return redirect()
                ->route('documents.verify', $nextDraft->id)
                ->with('status', "Dokumen \"{$document->title}\" berhasil disimpan ke arsip. Lanjut memeriksa berkas berikutnya: {$nextDraft->title}.");
        }

        return redirect()
            ->route('documents.show', $document->id)
            ->with('status', 'Dokumen berhasil diverifikasi dan disimpan ke arsip.');
    }

    /** Batalkan dan hapus dokumen yang masih berstatus draft agar tidak menumpuk di database. */
    public function discardDraft(Request $request, int $id): RedirectResponse
    {
        $document = Document::findOrFail($id);
        $this->authorizeAccess($document);

        abort_unless(
            $request->user()->isPemilik() || $document->created_by === $request->user()->id,
            403,
            'Anda tidak memiliki izin untuk membatalkan draft ini.'
        );

        $title = $document->title;

        if (Storage::disk(self::DISK)->exists($document->file_path)) {
            Storage::disk(self::DISK)->delete($document->file_path);
        }

        $document->delete();

        AuditLogger::log('delete', null, "Membatalkan dan menghapus draft dokumen \"{$title}\"");

        $nextDraft = Document::where('status', Document::STATUS_DRAFT)
            ->where('created_by', $request->user()->id)
            ->oldest('id')
            ->first();

        if ($nextDraft) {
            return redirect()
                ->route('documents.verify', $nextDraft->id)
                ->with('status', "Draft \"{$title}\" dibatalkan. Lanjut ke draft berikutnya: {$nextDraft->title}.");
        }

        return redirect()
            ->route('documents.index')
            ->with('status', "Draft \"{$title}\" berhasil dibatalkan dan dihapus.");
    }

    public function show(int $id): View
    {
        $document = Document::with(['category', 'creator', 'items'])->findOrFail($id);
        $this->authorizeAccess($document);

        return view('documents.show', ['document' => $document]);
    }

    public function streamFile(Request $request, int $id): Response
    {
        $document = Document::findOrFail($id);
        $this->authorizeAccess($document);

        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($document->file_path), 404, 'File tidak ditemukan.');

        if ($request->boolean('download')) {
            $name = Str::slug($document->title) ?: 'dokumen';
            $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);

            return $disk->download($document->file_path, $name . '.' . $extension);
        }

        return $disk->response($document->file_path);
    }

    /** Form edit dokumen khusus Pemilik sesuai PRD */
    public function edit(int $id): View
    {
        $this->authorizePemilik();

        $document = Document::with('items')->findOrFail($id);
        $this->authorizeAccess($document);

        return view('documents.edit', [
            'document' => $document,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /** Update data dokumen khusus Pemilik sesuai PRD */
    public function update(UpdateDocumentRequest $request, int $id): RedirectResponse
    {
        $this->authorizePemilik();

        $document = Document::findOrFail($id);
        $this->authorizeAccess($document);

        $data = $request->validated();

        $items = collect($data['items'] ?? [])
            ->filter(fn ($item) => filled($item['item_name'] ?? null))
            ->map(fn ($item) => [
                'item_name' => $item['item_name'],
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'unit_price' => (float) ($item['unit_price'] ?? 0),
            ])
            ->values();

        unset($data['items']);

        $total = $data['total_amount'] ?? null;
        if (($total === null || (float) $total === 0.0) && $items->isNotEmpty()) {
            $total = $items->sum(fn ($item) => $item['quantity'] * $item['unit_price']);
        }

        $data['payment_status'] = $data['payment_status'] ?? 'n/a';

        // Jika nomor dokumen tidak diisi atau jika kategori CV tidak memiliki NIK,
        // gunakan nomor berkas unik berbasis primary key ID dokumen (contoh: CV-000042)
        $category = Category::find($data['category_id'] ?? $document->category_id);
        if (blank($data['document_number'] ?? null)) {
            $data['document_number'] = $document->generateArchiveNumber($category);
        }

        DB::transaction(function () use ($document, $data, $items, $total) {
            $payload = array_merge($data, [
                'total_amount' => $total ?? 0,
            ]);

            if ($document->isDraft()) {
                $payload['status'] = Document::STATUS_TERSIMPAN;
            }

            $document->update($payload);

            $document->items()->delete();

            if ($items->isNotEmpty()) {
                $document->items()->createMany($items->all());
            }
        });

        AuditLogger::log('edit', $document->id, "Memperbarui data dokumen \"{$document->title}\"");

        return redirect()
            ->route('documents.show', $document->id)
            ->with('status', 'Data dokumen berhasil diperbarui.');
    }

    /** Hapus dokumen beserta file fisiknya khusus Pemilik sesuai PRD */
    public function destroy(int $id): RedirectResponse
    {
        $this->authorizePemilik();

        $document = Document::findOrFail($id);
        $this->authorizeAccess($document);

        $title = $document->title;

        if (Storage::disk(self::DISK)->exists($document->file_path)) {
            Storage::disk(self::DISK)->delete($document->file_path);
        }

        $document->delete();

        AuditLogger::log('delete', null, "Menghapus dokumen \"{$title}\" beserta berkas fisiknya");

        return redirect()
            ->route('documents.index')
            ->with('status', "Dokumen \"{$title}\" berhasil dihapus.");
    }

    /** Dokumen "rahasia" hanya bisa dibuka Pemilik dan pengunggahnya. */
    private function authorizeAccess(Document $document): void
    {
        $user = auth()->user();

        abort_if(
            $document->importance_level === 'rahasia' && ! $user->isPemilik() && $document->created_by !== $user->id,
            403,
            'Dokumen ini bersifat rahasia.'
        );
    }

    /** Memastikan hanya pengguna dengan role Pemilik yang dapat memanipulasi dokumen. */
    private function authorizePemilik(): void
    {
        abort_if(! auth()->user()->isPemilik(), 403, 'Akses ditolak. Fitur ini khusus untuk Pemilik.');
    }
}