<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\EmailService;
use Illuminate\Console\Command;

class SendWeeklyDigest extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'email:weekly-digest {--tenant= : Specific tenant ID to send to}';

    /**
     * The console command description.
     */
    protected $description = 'Send weekly digest emails to all tenant admins';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting weekly digest emails...');

        $query = Tenant::query();
        
        if ($tenantId = $this->option('tenant')) {
            $query->where('id', $tenantId);
        }

        $tenants = $query->where('subscription_status', '!=', 'expired')->get();
        $sent = 0;

        foreach ($tenants as $tenant) {
            $this->line("Sending digest to: {$tenant->name}");
            EmailService::sendWeeklyDigest($tenant);
            $sent++;
        }

        $this->info("Completed! Sent {$sent} digest emails.");

        return Command::SUCCESS;
    }
}
