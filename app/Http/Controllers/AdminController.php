<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EmailService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    /**
     * Super Admin - List all tenants.
     */
    public function tenants(Request $request)
    {
        $query = Tenant::withCount('users')
            ->with(['users' => function ($q) {
                $q->where('role', 'admin_tenant')->select('id', 'tenant_id', 'email', 'email_verified_at');
            }]);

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
            } elseif ($request->status === 'pending_activation') {
                $query->whereHas('users', fn($q) => $q->where('role', 'admin_tenant')->whereNull('email_verified_at'));
            }
        }

        $tenants = $query->orderByDesc('created_at')->paginate(15);

        // Stats
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::whereNull('settings->suspended_at')->count();
        $suspendedTenants = Tenant::whereNotNull('settings->suspended_at')->count();
        $pendingActivationTenants = Tenant::whereHas('users', fn($q) => $q->where('role', 'admin_tenant')->whereNull('email_verified_at'))->count();
        $totalUsers = User::whereNotNull('tenant_id')->count();

        return view('admin.tenants', compact(
            'tenants',
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'pendingActivationTenants',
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
     * Super Admin - Resend tenant activation email.
     */
    public function resendTenantActivation(Request $request, Tenant $tenant)
    {
        $admin = $tenant->users()->where('role', 'admin_tenant')->first();

        if (!$admin) {
            return back()->with('error', 'Admin perguruan tinggi tidak ditemukan.');
        }

        if ($admin->email_verified_at) {
            return back()->with('success', "Akun {$tenant->name} sudah aktif.");
        }

        try {
            EmailService::sendTenantActivation($tenant, $admin);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'tenant_activation_resent',
                'description' => "Super Admin resent activation link for tenant '{$tenant->name}' to {$admin->email}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return back()->with('success', "Link aktivasi berhasil dikirim ulang ke {$admin->email}.");
        } catch (\Throwable $e) {
            Log::error('Super Admin failed to resend tenant activation', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal mengirim email aktivasi. Periksa konfigurasi SMTP.');
        }
    }

    /**
     * Super Admin - Manually activate tenant admin email.
     */
    public function manualActivateTenant(Request $request, Tenant $tenant)
    {
        $updated = $tenant->users()
            ->where('role', 'admin_tenant')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);

        if ($updated === 0) {
            return back()->with('success', "Tenant {$tenant->name} sudah aktif sebelumnya.");
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'tenant_manual_activated',
            'description' => "Super Admin manually activated tenant '{$tenant->name}'",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Tenant {$tenant->name} berhasil diaktivasi secara manual.");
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
                fputcsv($file, ['ID', 'Kampus', 'Judul', 'Aduan', 'Kategori AI', 'Sentimen AI', 'Urgensi AI', 'Status', 'Pengirim', 'Tanggal']);
                $reports = Report::with(['user', 'tenant'])->orderByDesc('created_at')->get();
                foreach ($reports as $report) {
                    fputcsv($file, [
                        $report->id,
                        $report->tenant->name ?? '-',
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
