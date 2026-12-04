<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Super Admin - List all tenants.
     */
    public function tenants(Request $request)
    {
        $query = Tenant::withCount('users');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('institution_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'suspended') {
                $query->whereNotNull('settings->suspended_at');
            } elseif ($request->status === 'active') {
                $query->whereNull('settings->suspended_at');
            }
        }

        $tenants = $query->orderByDesc('created_at')->paginate(15);

        // Stats
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::whereNull('settings->suspended_at')->count();
        $suspendedTenants = Tenant::whereNotNull('settings->suspended_at')->count();
        $totalUsers = User::whereNotNull('tenant_id')->count();

        return view('admin.tenants', compact(
            'tenants',
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'totalUsers'
        ));
    }

    /**
     * Super Admin - View tenant details.
     */
    public function tenantDetail(Tenant $tenant)
    {
        $tenant->load(['users']);

        $reportsCount = Report::where('tenant_id', $tenant->id)->count();
        $recentReports = Report::where('tenant_id', $tenant->id)
            ->latest()
            ->take(5)
            ->get();

        return view('admin.tenant-detail', compact(
            'tenant',
            'reportsCount',
            'recentReports'
        ));
    }

    /**
     * Super Admin - Toggle tenant status (suspend/activate).
     */
    public function toggleTenantStatus(Request $request, Tenant $tenant)
    {
        $action = $request->input('action');

        if ($action === 'suspend') {
            $tenant->settings = array_merge($tenant->settings ?? [], [
                'suspended_at' => now()->toISOString(),
                'suspended_reason' => $request->input('reason', 'Account suspended by administrator'),
            ]);
            $tenant->save();

            // Log the action
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'tenant_suspended',
                'description' => "Tenant '{$tenant->name}' suspended. Reason: " . ($request->input('reason') ?? 'No reason provided'),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('success', "Kampus {$tenant->name} berhasil dinonaktifkan.");
        }

        if ($action === 'activate') {
            $settings = $tenant->settings ?? [];
            unset($settings['suspended_at'], $settings['suspended_reason'], $settings['previous_status']);
            $tenant->settings = $settings;
            $tenant->save();

            // Log the action
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'tenant_activated',
                'description' => "Tenant '{$tenant->name}' reactivated",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('success', "Kampus {$tenant->name} berhasil diaktifkan kembali.");
        }

        return back()->with('error', 'Aksi tidak valid.');
    }

    /**
     * Super Admin - Audit logs.
     */
    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderByDesc('created_at')->paginate(20);

        $actions = AuditLog::select('action')
            ->distinct()
            ->pluck('action');

        return view('admin.audit-logs', compact('logs', 'actions'));
    }

    /**
     * Super Admin - Backup & Security page.
     */
    public function backup()
    {
        // Get system stats
        $stats = [
            'total_tenants' => Tenant::count(),
            'total_users' => User::count(),
            'total_reports' => Report::count(),
            'database_size' => $this->getDatabaseSize(),
            'last_backup' => null, // Would be from backup system
        ];

        return view('admin.backup', compact('stats'));
    }

    /**
     * Get database size (MySQL).
     */
    private function getDatabaseSize(): string
    {
        try {
            $database = config('database.connections.mysql.database');
            $result = DB::select("
                SELECT SUM(data_length + index_length) as size
                FROM information_schema.tables
                WHERE table_schema = ?
            ", [$database]);
            
            $bytes = $result[0]->size ?? 0;
            return $this->formatBytes($bytes);
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    private function formatBytes($bytes): string
    {
        if ($bytes === 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes, 1024));
        return round($bytes / pow(1024, $i), 2) . ' ' . $units[$i];
    }

    /**
     * Super Admin - Platform analytics dashboard.
     */
    public function analytics()
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // Basic stats
        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::whereNull('settings->suspended_at')->count(),
            'suspended_tenants' => Tenant::whereNotNull('settings->suspended_at')->count(),
            'total_users' => User::count(),
            'total_reports' => Report::count(),
            'this_month_reports' => Report::where('created_at', '>=', $startOfMonth)->count(),
            'last_month_reports' => Report::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count(),
            'total_cases' => \App\Models\StudentCase::count(),
            'open_cases' => \App\Models\StudentCase::where('status', 'open')->count(),
        ];

        // Reports by category (all tenants)
        $reportsByCategory = Report::select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->get()
            ->pluck('total', 'category')
            ->toArray();

        // Reports by status (all tenants)
        $reportsByStatus = Report::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status')
            ->toArray();

        // 6-month trend
        $reportsTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $count = Report::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $reportsTrend[] = [
                'label' => $date->format('M Y'),
                'count' => $count,
            ];
        }

        // Top tenants by reports
        $topTenants = Tenant::withCount('users')
            ->get()
            ->map(function ($tenant) {
                $tenant->reports_count = Report::where('tenant_id', $tenant->id)->count();
                $tenant->cases_count = \App\Models\StudentCase::where('tenant_id', $tenant->id)->count();
                return $tenant;
            })
            ->sortByDesc('reports_count')
            ->take(10);

        // Recent reports across platform
        $recentReports = Report::with(['user', 'tenant'])
            ->latest()
            ->take(10)
            ->get();

        return view('admin.analytics', compact(
            'stats',
            'reportsByCategory',
            'reportsByStatus',
            'reportsTrend',
            'topTenants',
            'recentReports'
        ));
    }

    /**
     * Super Admin - View all student cases across tenants.
     */
    public function allStudentCases(Request $request)
    {
        $query = \App\Models\StudentCase::with(['student', 'handler', 'tenant']);

        // Filter by tenant
        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('case_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhereHas('student', fn($q) => $q->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('tenant', fn($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        $cases = $query->latest()->paginate(15);
        $tenants = Tenant::orderBy('name')->get();

        // Stats
        $totalCases = \App\Models\StudentCase::count();
        $openCases = \App\Models\StudentCase::where('status', 'open')->count();
        $inProgressCases = \App\Models\StudentCase::where('status', 'in_progress')->count();
        $resolvedCases = \App\Models\StudentCase::whereIn('status', ['resolved', 'closed'])->count();

        return view('admin.student-cases', compact(
            'cases', 
            'tenants', 
            'totalCases', 
            'openCases', 
            'inProgressCases', 
            'resolvedCases'
        ));
    }

    /**
     * Super Admin - Export data to CSV.
     */
    public function exportCsv(Request $request, $type)
    {
        $filename = "export_{$type}_" . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($type) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($type === 'tenants') {
                fputcsv($file, ['ID', 'Nama', 'Kode PT', 'Email', 'Telepon', 'Kota', 'Status', 'Jumlah User', 'Jumlah Aduan', 'Terdaftar']);
                $tenants = Tenant::withCount('users')->get();
                foreach ($tenants as $tenant) {
                    $reportsCount = Report::where('tenant_id', $tenant->id)->count();
                    fputcsv($file, [
                        $tenant->id,
                        $tenant->name,
                        $tenant->institution_code,
                        $tenant->email,
                        $tenant->phone,
                        $tenant->city,
                        $tenant->isSuspended() ? 'suspended' : 'active',
                        $tenant->users_count,
                        $reportsCount,
                        $tenant->created_at->format('d/m/Y'),
                    ]);
                }
            } elseif ($type === 'reports') {
                fputcsv($file, ['ID', 'Kampus', 'Judul', 'Kategori', 'Status', 'Klasifikasi', 'Pengirim', 'Tanggal']);
                $reports = Report::with(['user', 'tenant'])->orderByDesc('created_at')->get();
                foreach ($reports as $report) {
                    fputcsv($file, [
                        $report->id,
                        $report->tenant->name ?? '-',
                        $report->title,
                        $report->category,
                        $report->status,
                        $report->getClassification(),
                        $report->user->name ?? '-',
                        $report->created_at->format('d/m/Y H:i'),
                    ]);
                }
            } elseif ($type === 'cases') {
                fputcsv($file, ['Nomor Kasus', 'Kampus', 'Mahasiswa', 'Judul', 'Prioritas', 'Status', 'Konselor', 'Tanggal']);
                $cases = \App\Models\StudentCase::with(['student', 'handler', 'tenant'])->orderByDesc('created_at')->get();
                foreach ($cases as $case) {
                    fputcsv($file, [
                        $case->case_number,
                        $case->tenant->name ?? '-',
                        $case->student->name ?? '-',
                        $case->title,
                        $case->priority_label,
                        $case->status_label,
                        $case->handler->name ?? '-',
                        $case->created_at->format('d/m/Y'),
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Super Admin - Export platform report to PDF.
     */
    public function exportPdf()
    {
        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::whereNull('settings->suspended_at')->count(),
            'total_users' => User::count(),
            'total_reports' => Report::count(),
            'total_cases' => \App\Models\StudentCase::count(),
        ];

        $topTenants = Tenant::withCount('users')
            ->get()
            ->map(function ($tenant) {
                $tenant->reports_count = Report::where('tenant_id', $tenant->id)->count();
                return $tenant;
            })
            ->sortByDesc('reports_count')
            ->take(10);

        $reportsByCategory = Report::select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->get()
            ->pluck('total', 'category')
            ->toArray();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.platform-report', compact(
            'stats',
            'topTenants',
            'reportsByCategory'
        ));

        return $pdf->download('laporan_platform_' . date('Y-m-d') . '.pdf');
    }
}
