<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Show the main dashboard.
     */
    public function index()
    {
        $user = auth()->user();
        
        // Check if subscription is expired - show expired view with role-appropriate content
        if (session('subscription_expired')) {
            return view('dashboard.expired', [
                'reason' => session('subscription_expired_reason', 'subscription_expired'),
                'isAdmin' => $user->role === 'admin_tenant',
            ]);
        }
        
        $stats = $this->getStats($user);
        $recentReports = $this->getRecentReports($user);

        // Analytics Data (Only for Admins/Management)
        $reportTrends = [];
        $categoryStats = [];
        $pendingUsersCount = 0;

        if ($user->hasAnyRole(['super_admin', 'admin_tenant', 'pimpinan', 'staf_kemahasiswaan'])) {
            $reportTrends = $this->getReportTrends($user);
            $categoryStats = $this->getCategoryStats($user);
        }

        if ($user->hasAnyRole(['admin_tenant'])) {
            $pendingUsersCount = User::where('tenant_id', $user->tenant_id)
                ->where('is_approved', false)
                ->count();
        }

        return view('dashboard.index', compact('stats', 'recentReports', 'reportTrends', 'categoryStats', 'pendingUsersCount'));
    }

    /**
     * Get statistics based on user role.
     */
    protected function getStats(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                'total_reports' => Report::count(),
                'new_reports' => Report::where('created_at', '>=', now()->startOfMonth())->count(),
                'pending_reports' => Report::where('status', 'dikirim')->count(),
                'completed_reports' => Report::where('status', 'selesai')->count(),
                'total_users' => Tenant::count(),
            ];
        }

        $tenantId = $user->tenant_id;

        if ($user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan'])) {
            return [
                'total_reports' => Report::where('tenant_id', $tenantId)->count(),
                'new_reports' => Report::where('tenant_id', $tenantId)
                    ->where('created_at', '>=', now()->startOfWeek())->count(),
                'pending_reports' => Report::where('tenant_id', $tenantId)
                    ->where('status', 'dikirim')->count(),
                'completed_reports' => Report::where('tenant_id', $tenantId)
                    ->where('status', 'selesai')->count(),
                'total_users' => User::where('tenant_id', $tenantId)->count(),
            ];
        }

        // For lecturers and students - show their own reports
        return [
            'total_reports' => Report::where('user_id', $user->id)->count(),
            'new_reports' => Report::where('user_id', $user->id)
                ->where('created_at', '>=', now()->startOfWeek())->count(),
            'pending_reports' => Report::where('user_id', $user->id)
                ->whereIn('status', ['dikirim', 'diproses'])->count(),
            'completed_reports' => Report::where('user_id', $user->id)
                ->where('status', 'selesai')->count(),
            'total_users' => 0,
        ];
    }

    /**
     * Get report trends for the last 6 months.
     */
    protected function getReportTrends(User $user): array
    {
        $query = Report::query();

        // Filter based on role
        if ($user->isSuperAdmin()) {
            // SuperAdmin sees all
        } elseif ($user->tenant_id) {
            // All tenant users (Admin, Staff, Lecturer, Student) see Tenant-Wide Trends
            $query->where('tenant_id', $user->tenant_id);
        } else {
            // Fallback
            $query->where('user_id', $user->id);
        }

        $driver = $query->getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            $selectRaw = "strftime('%Y-%m', created_at) as month, count(*) as count";
        } elseif ($driver === 'pgsql') {
            $selectRaw = "to_char(created_at, 'YYYY-MM') as month, count(*) as count";
        } else {
            $selectRaw = "DATE_FORMAT(created_at, '%Y-%m') as month, count(*) as count";
        }

        $data = $query->selectRaw($selectRaw)
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Fill missing months with 0
        $labels = [];
        $counts = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthKey = $date->format('Y-m');
            $labels[] = $date->translatedFormat('F Y'); // e.g. "Januari 2026"
            $counts[] = $data[$monthKey] ?? 0;
        }

        return ['labels' => $labels, 'data' => $counts];
    }

    /**
     * Get report category distribution.
     */
    protected function getCategoryStats(User $user): array
    {
        $query = Report::query();

        // Filter based on role
        if ($user->isSuperAdmin()) {
            // SuperAdmin sees all
        } elseif ($user->tenant_id) {
            // All tenant users (Admin, Staff, Lecturer, Student) see Tenant-Wide Stats
            $query->where('tenant_id', $user->tenant_id);
        } else {
            // Fallback for users without tenant (shouldn't happen)
            $query->where('user_id', $user->id);
        }

        $allCategories = $query->selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->orderByDesc('count')
            ->get();
        
        $total = $allCategories->sum('count');
        if($total == 0) return [];

        // Take top 5
        $stats = $allCategories->take(5)->map(function($item) use ($total) {
            return [
                'label' => ucfirst($item->category),
                'count' => $item->count,
                'percentage' => round(($item->count / $total) * 100, 1),
                'color' => $this->getCategoryColor($item->category)
            ];
        });

        // Group the rest as "Lainnya"
        $otherCount = $allCategories->slice(5)->sum('count');
        if ($otherCount > 0) {
            $stats->push([
                'label' => 'Lainnya',
                'count' => $otherCount,
                'percentage' => round(($otherCount / $total) * 100, 1),
                'color' => 'gray'
            ]);
        }

        return $stats->toArray();
    }

    private function getCategoryColor($category)
    {
        return match(strtolower($category)) {
            'perilaku', 'bullying', 'keamanan' => 'red',
            'akademik', 'prestasi' => 'blue',
            'fasilitas', 'kebersihan', 'teknologi' => 'orange',
            'kehealthan', 'kantin' => 'green',
            default => 'gray'
        };
    }

    /**
     * Get recent reports based on user role.
     */
    protected function getRecentReports(User $user)
    {
        $query = Report::query()->latest()->limit(5);

        if ($user->isSuperAdmin()) {
            return $query->get();
        }

        if ($user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan'])) {
            return $query->where('tenant_id', $user->tenant_id)->get();
        }

        return $query->where('user_id', $user->id)->get();
    }

    /**
     * Role-specific dashboard redirects.
     */
    public function superAdmin()
    {
        return $this->index();
    }

    public function adminTenant()
    {
        return $this->index();
    }

    public function pimpinan()
    {
        return $this->index();
    }

    public function stafKemahasiswaan()
    {
        return $this->index();
    }

    public function dosen()
    {
        return $this->index();
    }

    public function mahasiswa()
    {
        return $this->index();
    }
}
