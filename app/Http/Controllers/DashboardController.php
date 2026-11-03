<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Document;
use App\Services\ReminderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ReminderService $reminderService)
    {
    }

    public function index(Request $request): View
    {
        // Mengambil dokumen terbaru yang sudah tersimpan / diarsipkan
        $documents = Document::with(['category', 'creator'])
            ->where('status', '!=', Document::STATUS_DRAFT)
            ->latest()
            ->take(8)
            ->get();

        // Statistik ringkas untuk dashboard
        $totalDocuments = Document::where('status', '!=', Document::STATUS_DRAFT)->count();
        $totalAmountSum = Document::where('status', '!=', Document::STATUS_DRAFT)->sum('total_amount');
        
        // Dokumen tagihan belum lunas
        $unpaidCount = Document::where('payment_status', 'belum_lunas')->count();

        // Pengingat tagihan mendekati & lewat jatuh tempo (ReminderService)
        $dueSoonDocuments = $this->reminderService->getDueSoon(7, 5);
        $overdueCount = $this->reminderService->countOverdue();

        // Ambil data kategori beserta jumlah dokumen tersimpan
        $categoriesList = Category::orderBy('name')->get();
        $categories = Category::withCount(['documents' => function ($q) {
            $q->where('status', '!=', Document::STATUS_DRAFT);
        }])->get()->keyBy('slug');

        // ═══════════════════════════════════════════════════════════════
        // REKAPITULASI DOKUMEN (FITUR REKAP DI DASHBOARD)
        // ═══════════════════════════════════════════════════════════════
        $rekapQuery = Document::with(['category', 'creator'])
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

        $rekapDocuments = $rekapQuery->latest('document_date')->take(20)->get();

        // Ringkasan Rekap
        $cvCategory = $categories->get('cv-karyawan');
        $fakturCategory = $categories->get('faktur');

        $cvTotalCount = $cvCategory?->documents_count ?? Document::whereHas('category', fn($q) => $q->where('slug', 'cv-karyawan'))->where('status', '!=', Document::STATUS_DRAFT)->count();
        $fakturTotalCount = $fakturCategory?->documents_count ?? Document::whereHas('category', fn($q) => $q->where('slug', 'faktur'))->where('status', '!=', Document::STATUS_DRAFT)->count();
        $fakturTotalAmount = Document::whereHas('category', fn($q) => $q->where('slug', 'faktur'))->where('status', '!=', Document::STATUS_DRAFT)->sum('total_amount');

        return view('dashboard.index', [
            'documents' => $documents,
            'totalDocuments' => $totalDocuments,
            'totalAmountSum' => $totalAmountSum,
            'unpaidCount' => $unpaidCount,
            'dueSoonDocuments' => $dueSoonDocuments,
            'overdueCount' => $overdueCount,
            'categories' => $categories,
            'categoriesList' => $categoriesList,
            // Rekap Data
            'rekapDocuments' => $rekapDocuments,
            'rekapCvCount' => $cvTotalCount,
            'rekapFakturCount' => $fakturTotalCount,
            'rekapFakturAmount' => $fakturTotalAmount,
        ]);
    }
}