<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        // Mengambil dokumen terbaru dengan select kolom spesifik (performa tinggi untuk 1000+ data)
        $documents = Document::with(['category:id,name,slug'])
            ->where('status', '!=', Document::STATUS_DRAFT)
            ->latest('document_date')
            ->latest('id')
            ->take(8)
            ->get(['id', 'title', 'document_number', 'entity_name', 'document_date', 'category_id', 'file_mime_type', 'file_size', 'created_at']);

        // Statistik ringkas untuk dashboard
        $totalDocuments = Document::where('status', '!=', Document::STATUS_DRAFT)->count();
        $totalAmountSum = Document::where('status', '!=', Document::STATUS_DRAFT)->sum('total_amount');

        // Ambil data kategori beserta jumlah dokumen tersimpan
        $categoriesList = Category::orderBy('name')->get(['id', 'name', 'slug']);
        $categories = Category::withCount(['documents' => function ($q) {
            $q->where('status', '!=', Document::STATUS_DRAFT);
        }])->get()->keyBy('slug');

        // ═══════════════════════════════════════════════════════════════
        // REKAPITULASI DOKUMEN (FITUR REKAP DI DASHBOARD)
        // ═══════════════════════════════════════════════════════════════
        $rekapQuery = Document::with(['category:id,name,slug'])
            ->where('status', '!=', Document::STATUS_DRAFT);

        if ($startDate = $request->input('start_date')) {
            $rekapQuery->whereDate('document_date', '>=', $startDate);
        }

        if ($endDate = $request->input('end_date')) {
            $rekapQuery->whereDate('document_date', '<=', $endDate);
        }

        if ($categoryId = $request->input('category_id')) {
            $rekapQuery->where('category_id', $categoryId);
        }

        $rekapDocuments = $rekapQuery->latest('document_date')
            ->take(20)
            ->get(['id', 'title', 'document_number', 'entity_name', 'document_date', 'category_id', 'total_amount', 'created_at']);

        // Ringkasan Rekap
        $cvCategory = $categories->get('cv-karyawan');
        $fakturCategory = $categories->get('faktur');

        $cvTotalCount = $cvCategory?->documents_count ?? 0;
        $fakturTotalCount = $fakturCategory?->documents_count ?? 0;
        $fakturTotalAmount = $fakturCategory
            ? Document::where('category_id', $fakturCategory->id)->where('status', '!=', Document::STATUS_DRAFT)->sum('total_amount')
            : 0;

        $draftQuery = Document::where('status', Document::STATUS_DRAFT);
        if (! $request->user()->isPemilik()) {
            $draftQuery->where('created_by', $request->user()->id);
        }
        $draftCount = $draftQuery->count();

        return view('dashboard.index', [
            'documents' => $documents,
            'totalDocuments' => $totalDocuments,
            'totalAmountSum' => $totalAmountSum,
            'categories' => $categories,
            'categoriesList' => $categoriesList,
            'draftCount' => $draftCount,
            // Rekap Data
            'rekapDocuments' => $rekapDocuments,
            'rekapCvCount' => $cvTotalCount,
            'rekapFakturCount' => $fakturTotalCount,
            'rekapFakturAmount' => $fakturTotalAmount,
        ]);
    }
}