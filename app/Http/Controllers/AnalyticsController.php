<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Display the analytics dashboard.
     */
    public function index()
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;

        // Get basic stats
        $stats = $this->getBasicStats($tenantId);
        
        // Get reports by category
        $reportsByCategory = $this->getReportsByCategory($tenantId);
        
        // Get reports by status
        $reportsByStatus = $this->getReportsByStatus($tenantId);
        
        // Get reports trend (last 6 months)
        $reportsTrend = $this->getReportsTrend($tenantId);
        
        // Get classification distribution
        $classificationStats = $this->getClassificationStats($tenantId);
        
        // Get top reporters
        $topReporters = $this->getTopReporters($tenantId);

        return view('analytics.index', compact(
            'stats',
            'reportsByCategory',
            'reportsByStatus',
            'reportsTrend',
            'classificationStats',
            'topReporters'
        ));
    }

    /**
     * Get basic statistics.
     */
    private function getBasicStats($tenantId)
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        $totalReports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())->count();
        $thisMonthReports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->where('created_at', '>=', $startOfMonth)
            ->count();
        $lastMonthReports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
            ->count();

        $pendingReports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->whereIn('status', ['dikirim', 'diproses'])
            ->count();

        $completedReports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->where('status', 'selesai')
            ->count();

        $totalUsers = User::where('tenant_id', $tenantId)->count();
        
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $avgQuery = 'AVG(julianday(updated_at) - julianday(created_at)) as avg_days';
        } elseif ($driver === 'pgsql') {
            $avgQuery = 'AVG(EXTRACT(EPOCH FROM (updated_at - created_at)) / 86400) as avg_days';
        } else {
            $avgQuery = 'AVG(DATEDIFF(updated_at, created_at)) as avg_days';
        }

        $avgResolutionDays = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->where('status', 'selesai')
            ->whereNotNull('updated_at')
            ->selectRaw($avgQuery)
            ->value('avg_days') ?? 0;

        $monthChange = $lastMonthReports > 0 
            ? round((($thisMonthReports - $lastMonthReports) / $lastMonthReports) * 100) 
            : 0;

        return [
            'total_reports' => $totalReports,
            'this_month_reports' => $thisMonthReports,
            'month_change' => $monthChange,
            'pending_reports' => $pendingReports,
            'completed_reports' => $completedReports,
            'total_users' => $totalUsers,
            'avg_resolution_days' => round($avgResolutionDays, 1),
        ];
    }

    /**
     * Get reports grouped by category.
     */
    private function getReportsByCategory($tenantId)
    {
        $reports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->select(DB::raw('LOWER(COALESCE(manual_category, ai_category, category)) as final_category'), DB::raw('count(*) as total'))
            ->groupBy('final_category')
            ->orderByDesc('total')
            ->get();
            
        $total = $reports->sum('total');
        if($total == 0) return [];

        $stats = [];
        $topReports = $reports->take(5);
        foreach($topReports as $item) {
            $stats[$item->final_category] = $item->total;
        }

        $otherCount = $reports->slice(5)->sum('total');
        if ($otherCount > 0) {
            if (isset($stats['lainnya'])) {
                $stats['lainnya'] += $otherCount;
            } else {
                $stats['lainnya'] = $otherCount;
            }
        }

        if (isset($stats['lainnya'])) {
            $lainnya = $stats['lainnya'];
            unset($stats['lainnya']);
            $stats['lainnya'] = $lainnya;
        }

        return $stats;
    }

    /**
     * Get reports grouped by status.
     */
    private function getReportsByStatus($tenantId)
    {
        return Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status')
            ->toArray();
    }

    /**
     * Get reports trend for last 6 months.
     */
    private function getReportsTrend($tenantId)
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $months[$date->format('Y-m')] = [
                'label' => $date->translatedFormat('M Y'),
                'count' => 0,
            ];
        }

        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $selectMonth = "strftime('%Y-%m', created_at) as month";
        } elseif ($driver === 'pgsql') {
            $selectMonth = "to_char(created_at, 'YYYY-MM') as month";
        } else {
            $selectMonth = "DATE_FORMAT(created_at, '%Y-%m') as month";
        }

        $reports = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->where('created_at', '>=', Carbon::now()->subMonths(6))
            ->select(DB::raw($selectMonth), DB::raw('count(*) as total'))
            ->groupBy('month')
            ->get();

        foreach ($reports as $report) {
            if (isset($months[$report->month])) {
                $months[$report->month]['count'] = $report->total;
            }
        }

        return $months;
    }

    /**
     * Get classification statistics.
     */
    private function getClassificationStats($tenantId)
    {
        $classifications = Report::where('tenant_id', $tenantId)->visibleTo(auth()->user())
            ->select(
                DB::raw('COALESCE(manual_sentiment, ai_sentiment, "netral") as classification'),
                DB::raw('count(*) as total')
            )
            ->groupBy('classification')
            ->get()
            ->pluck('total', 'classification')
            ->toArray();

        return [
            'positif' => $classifications['positif'] ?? 0,
            'negatif' => $classifications['negatif'] ?? 0,
            'netral' => $classifications['netral'] ?? 0,
        ];
    }

    /**
     * Get top reporters (users with most reports).
     */
    private function getTopReporters($tenantId)
    {
        return Report::where('reports.tenant_id', $tenantId)
            ->join('users', 'reports.user_id', '=', 'users.id')
            ->select('users.name', 'users.role', DB::raw('count(*) as total'))
            ->groupBy('users.id', 'users.name', 'users.role')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Export analytics data.
     */
    public function export(Request $request)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        
        $reports = Report::with('user')
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'laporan_analytics_' . date('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($reports) {
            $file = fopen('php://output', 'w');
            // UTF-8 BOM
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Headers
            fputcsv($file, ['ID', 'Judul', 'Aduan', 'Kategori AI', 'Sentimen AI', 'Urgensi AI', 'Status', 'Pengirim', 'Tanggal']);
            
            foreach ($reports as $report) {
                fputcsv($file, [
                    $report->id,
                    $report->title,
                    $report->content,
                    $report->ai_category ?? $report->category,
                    $report->ai_sentiment ?? '-',
                    $report->ai_urgency ?? $report->urgency ?? '-',
                    $report->status,
                    $report->user->name ?? '-',
                    $report->created_at->format('d/m/Y H:i'),
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
