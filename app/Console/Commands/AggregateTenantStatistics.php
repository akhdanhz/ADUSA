<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\TenantStatistic;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AggregateTenantStatistics extends Command
{
    protected $signature = 'statistics:aggregate {--period= : Period in YYYY-MM format, defaults to last month}';

    protected $description = 'Aggregate monthly statistics for all tenants';

    public function handle()
    {
        $period = $this->option('period') ?? now()->subMonth()->format('Y-m');
        
        $this->info("Aggregating statistics for period: {$period}");

        $tenants = Tenant::whereIn('subscription_status', ['active', 'trial'])->get();
        $bar = $this->output->createProgressBar($tenants->count());

        foreach ($tenants as $tenant) {
            $this->aggregateForTenant($tenant, $period);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Statistics aggregation completed!');

        return Command::SUCCESS;
    }

    protected function aggregateForTenant(Tenant $tenant, string $period): void
    {
        $startDate = "{$period}-01";
        $endDate = date('Y-m-t', strtotime($startDate)); // Last day of month

        $reports = Report::where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$startDate, "{$endDate} 23:59:59"])
            ->get();

        $totalReports = $reports->count();
        $resolvedReports = $reports->where('status', 'selesai')->count();
        $escalatedReports = $reports->where('escalation_level', '>', 0)->count();
        $anonymousReports = $reports->where('is_anonymous', true)->count();

        // Calculate average resolution time
        $avgResolutionHours = Report::where('tenant_id', $tenant->id)
            ->where('status', 'selesai')
            ->whereBetween('created_at', [$startDate, "{$endDate} 23:59:59"])
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as avg_hours')
            ->value('avg_hours') ?? 0;

        // Count sentiments
        $sentiments = $reports->groupBy(function ($report) {
            return $report->manual_sentiment ?? $report->ai_sentiment ?? 'netral';
        });

        TenantStatistic::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'period' => $period,
            ],
            [
                'total_reports' => $totalReports,
                'resolved_reports' => $resolvedReports,
                'escalated_reports' => $escalatedReports,
                'avg_resolution_hours' => $avgResolutionHours,
                'positive_count' => $sentiments->get('positif', collect())->count(),
                'negative_count' => $sentiments->get('negatif', collect())->count(),
                'neutral_count' => $sentiments->get('netral', collect())->count(),
                'anonymous_reports' => $anonymousReports,
            ]
        );
    }
}
