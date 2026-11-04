<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PdfExportController extends Controller
{
    /**
     * Generate student report card PDF.
     */
    public function studentReportCard(User $user)
    {
        $authUser = auth()->user();
        
        // Authorization: must be same tenant
        if (!$authUser->isSuperAdmin() && $authUser->tenant_id !== $user->tenant_id) {
            abort(403);
        }

        // Only allow for students
        if (!$user->isMahasiswa()) {
            return back()->with('error', 'Raport hanya tersedia untuk mahasiswa.');
        }

        // Get student's reports
        $reports = Report::where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get reports mentioning this student (by other users)
        $reportsAbout = Report::where('tenant_id', $user->tenant_id)
            ->where('content', 'like', '%' . $user->name . '%')
            ->where('user_id', '!=', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate statistics
        $stats = [
            'total_reports' => $reports->count(),
            'reports_about' => $reportsAbout->count(),
            'by_category' => $reportsAbout->groupBy('category')->map->count(),
            'by_classification' => $reportsAbout->groupBy(fn($r) => $r->getClassification() ?? 'netral')->map->count(),
        ];

        $tenant = $user->tenant;

        $pdf = Pdf::loadView('pdf.student-report-card', compact('user', 'reports', 'reportsAbout', 'stats', 'tenant'));
        
        $filename = 'raport_' . str_replace(' ', '_', strtolower($user->name)) . '_' . date('Y-m-d') . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Generate lecturer report card PDF.
     */
    public function lecturerReportCard(User $user)
    {
        $authUser = auth()->user();
        
        // Authorization: must be same tenant
        if (!$authUser->isSuperAdmin() && $authUser->tenant_id !== $user->tenant_id) {
            abort(403);
        }

        // Only allow for lecturers/staff
        if (!in_array($user->role, ['dosen', 'staf_kemahasiswaan'])) {
            return back()->with('error', 'Raport hanya tersedia untuk dosen/staf.');
        }

        // Get reports where lecturer is accused
        $reportsAbout = Report::whereHas('accusedUsers', function ($q) use ($user) {
            $q->where('users.id', $user->id);
        })
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate statistics
        $stats = [
            'reports_about' => $reportsAbout->count(),
            'by_category' => $reportsAbout->groupBy('category')->map->count(),
            'by_classification' => $reportsAbout->groupBy(fn($r) => $r->getClassification() ?? 'netral')->map->count(),
        ];

        $tenant = $user->tenant;

        $pdf = Pdf::loadView('pdf.lecturer-report-card', compact('user', 'reportsAbout', 'stats', 'tenant'));
        
        $filename = 'raport_dosen_' . str_replace(' ', '_', strtolower($user->name)) . '_' . date('Y-m-d') . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Generate monthly/semester summary PDF.
     */
    public function monthlySummary(Request $request)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $tenant = $user->tenant;

        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);
        $type = $request->get('type', 'monthly'); // monthly or semester

        if ($type === 'semester') {
            // Determine semester: 1 (Jan-Jun) or 2 (Jul-Dec)
            $semester = $month <= 6 ? 1 : 2;
            $startDate = Carbon::create($year, $semester === 1 ? 1 : 7, 1)->startOfDay();
            $endDate = Carbon::create($year, $semester === 1 ? 6 : 12, 1)->endOfMonth();
            $periodLabel = "Semester " . $semester . " " . $year;
        } else {
            $startDate = Carbon::create($year, $month, 1)->startOfDay();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth();
            $periodLabel = $startDate->translatedFormat('F Y');
        }

        // Get reports in period
        $reports = Report::where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        // Statistics
        $stats = [
            'total' => $reports->count(),
            'by_category' => $reports->groupBy('category')->map->count(),
            'by_status' => $reports->groupBy('status')->map->count(),
            'by_classification' => $reports->groupBy(fn($r) => $r->getClassification() ?? 'netral')->map->count(),
            'completed' => $reports->where('status', 'selesai')->count(),
            'pending' => $reports->whereIn('status', ['dikirim', 'diproses'])->count(),
        ];

        // Top categories
        $topCategories = $reports->groupBy('category')
            ->map(fn($g) => $g->count())
            ->sortDesc()
            ->take(5);

        $pdf = Pdf::loadView('pdf.monthly-summary', compact(
            'tenant', 'reports', 'stats', 'topCategories', 'periodLabel', 'startDate', 'endDate', 'type'
        ));
        
        $filename = 'ringkasan_' . $type . '_' . date('Y-m-d') . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Generate analytics dashboard PDF for meetings.
     */
    public function analyticsDashboard()
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $tenant = $user->tenant;

        // Get basic stats (similar to AnalyticsController)
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        
        $totalReports = Report::where('tenant_id', $tenantId)->count();
        $thisMonthReports = Report::where('tenant_id', $tenantId)
            ->where('created_at', '>=', $startOfMonth)
            ->count();
        $pendingReports = Report::where('tenant_id', $tenantId)
            ->whereIn('status', ['dikirim', 'diproses'])
            ->count();
        $completedReports = Report::where('tenant_id', $tenantId)
            ->where('status', 'selesai')
            ->count();
        $totalUsers = User::where('tenant_id', $tenantId)->count();

        // Reports by category
        $reportsByCategory = Report::where('tenant_id', $tenantId)
            ->select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->get()
            ->pluck('total', 'category');

        // Reports by status
        $reportsByStatus = Report::where('tenant_id', $tenantId)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status');

        // Classification stats
        $classificationStats = Report::where('tenant_id', $tenantId)
            ->select(
                DB::raw('COALESCE(manual_sentiment, ai_sentiment, "netral") as classification'),
                DB::raw('count(*) as total')
            )
            ->groupBy('classification')
            ->get()
            ->pluck('total', 'classification');

        // Monthly trend (last 6 months)
        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $startOfMonth = $date->copy()->startOfMonth();
            $endOfMonth = $date->copy()->endOfMonth();
            
            $count = Report::where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->count();
            
            $monthlyTrend[] = [
                'month' => $date->translatedFormat('M Y'),
                'count' => $count,
            ];
        }

        // Top reporters
        $topReporters = Report::where('reports.tenant_id', $tenantId)
            ->join('users', 'reports.user_id', '=', 'users.id')
            ->select('users.name', 'users.role', DB::raw('count(*) as total'))
            ->groupBy('users.id', 'users.name', 'users.role')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $stats = compact(
            'totalReports', 'thisMonthReports', 'pendingReports', 'completedReports', 'totalUsers'
        );

        $pdf = Pdf::loadView('pdf.analytics-dashboard', compact(
            'tenant', 'stats', 'reportsByCategory', 'reportsByStatus', 
            'classificationStats', 'monthlyTrend', 'topReporters'
        ));
        
        $filename = 'dashboard_analytics_' . date('Y-m-d') . '.pdf';
        
        return $pdf->download($filename);
    }
}
