<?php

namespace App\Services;

use App\Mail\ReportSubmittedMail;
use App\Mail\ReportStatusChangedMail;
use App\Mail\WeeklyDigestMail;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailService
{
    /**
     * Send email notification for new report to admins and BK lecturers.
     */
    public static function notifyReportSubmitted(Report $report): void
    {
        try {
            // Get tenant admin emails (staff_tenant uses in-app notification)
            $recipients = User::where('tenant_id', $report->tenant_id)
                ->where('role', 'admin_tenant')
                ->where('id', '!=', $report->user_id) // Don't notify the reporter
                ->whereNotNull('email')
                ->pluck('email')
                ->toArray();

            if (empty($recipients)) {
                return;
            }

            // Send emails with staggered delay (2 seconds between each) to respect rate limit
            $delay = 0;
            foreach ($recipients as $email) {
                \App\Jobs\SendEmailJob::dispatch(
                    $email,
                    new ReportSubmittedMail($report),
                    $delay
                );
                $delay += 2; // 2 seconds delay between emails
            }

            Log::info('Report submitted emails queued', [
                'report_id' => $report->id,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue report submitted emails', [
                'report_id' => $report->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send email notification when report status changes.
     */
    public static function notifyReportStatusChanged(Report $report, string $oldStatus, string $newStatus): void
    {
        try {
            // Notify the report creator
            $creator = $report->user;

            if ($creator && $creator->email) {
                Mail::to($creator->email)->send(
                    new ReportStatusChangedMail($report, $oldStatus, $newStatus)
                );

                Log::info('Report status changed email sent', [
                    'report_id' => $report->id,
                    'recipient' => $creator->email,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send report status changed email', [
                'report_id' => $report->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Notify user when their report is closed/resolved.
     */
    public static function notifyReportClosed(Report $report): void
    {
        try {
            // Only send if user has email
            if (!$report->user || !$report->user->email) {
                return;
            }

            // Get actions taken from comments
            $actionsTaken = $report->comments()
                ->where('type', 'action_taken')
                ->pluck('content')
                ->toArray();

            // Calculate total duration
            $totalDurationHours = $report->created_at->diffInHours(now());

            Mail::to($report->user->email)
                ->send(new \App\Mail\ReportClosedSummaryMail($report, $actionsTaken, (int) $totalDurationHours));

        } catch (\Exception $e) {
            Log::error('Failed to send report closed summary email: ' . $e->getMessage());
        }
    }

    /**
     * Send weekly digest email to tenant admin.
     */
    public static function sendWeeklyDigest(Tenant $tenant): void
    {
        try {
            $admin = User::where('tenant_id', $tenant->id)
                ->where('role', 'admin_tenant')
                ->whereNotNull('email')
                ->first();

            if (!$admin || !$admin->email) {
                return;
            }

            // Calculate weekly stats
            $weekStart = now()->subWeek();

            $stats = [
                'total_reports' => Report::where('tenant_id', $tenant->id)
                    ->where('created_at', '>=', $weekStart)
                    ->count(),
                'completed_reports' => Report::where('tenant_id', $tenant->id)
                    ->where('created_at', '>=', $weekStart)
                    ->where('status', 'selesai')
                    ->count(),
                'pending_reports' => Report::where('tenant_id', $tenant->id)
                    ->whereIn('status', ['dikirim', 'diproses'])
                    ->count(),
                'negative_reports' => Report::where('tenant_id', $tenant->id)
                    ->where('created_at', '>=', $weekStart)
                    ->where(function ($q) {
                        $q->where('manual_sentiment', 'negatif')
                            ->orWhere(function ($q2) {
                                $q2->whereNull('manual_sentiment')
                                    ->where('ai_sentiment', 'negatif');
                            });
                    })
                    ->count(),
            ];

            $recentReports = Report::where('tenant_id', $tenant->id)
                ->where('created_at', '>=', $weekStart)
                ->with('user')
                ->latest()
                ->take(5)
                ->get();

            Mail::to($admin->email)->send(
                new WeeklyDigestMail($tenant, $stats, $recentReports)
            );

            Log::info('Weekly digest sent', [
                'tenant_id' => $tenant->id,
                'recipient' => $admin->email
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send weekly digest', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send email notification when report is assigned to a user.
     */
    public static function notifyReportAssigned(Report $report, User $assignedUser): void
    {
        try {
            if (!$assignedUser->email) {
                return;
            }

            Mail::to($assignedUser->email)->send(
                new \App\Mail\ReportAssignedMail($report, $assignedUser)
            );

            Log::info('Report assigned email sent', [
                'report_id' => $report->id,
                'recipient' => $assignedUser->email
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send report assigned email', [
                'report_id' => $report->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send email notification when report is escalated due to no response.
     */
    public static function notifyReportEscalated(Report $report, int $hoursPending): void
    {
        try {
            // Send to pimpinan and admin_tenant
            $recipients = User::where('tenant_id', $report->tenant_id)
                ->whereIn('role', ['admin_tenant'])
                ->whereNotNull('email')
                ->pluck('email')
                ->toArray();

            if (empty($recipients)) {
                return;
            }

            // Send emails with staggered delay (2 seconds between each) to respect rate limit
            $delay = 0;
            foreach ($recipients as $email) {
                \App\Jobs\SendEmailJob::dispatch(
                    $email,
                    new \App\Mail\ReportEscalatedMail($report, $hoursPending),
                    $delay
                );
                $delay += 2; // 2 seconds delay between emails
            }

            Log::info('Report escalated emails queued', [
                'report_id' => $report->id,
                'recipients_count' => count($recipients),
                'hours_pending' => $hoursPending
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue report escalated emails', [
                'report_id' => $report->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send email notification when someone comments on a report.
     */
    public static function notifyReportComment(Report $report, \App\Models\ReportComment $comment): void
    {
        try {
            // Notify the report creator (if not the commenter and comment is not private)
            if (!$comment->is_private && $report->user_id !== $comment->user_id && $report->user->email) {
                Mail::to($report->user->email)->send(
                    new \App\Mail\ReportCommentMail($report, $comment)
                );

                Log::info('Report comment email sent to creator', [
                    'report_id' => $report->id,
                    'comment_id' => $comment->id,
                    'recipient' => $report->user->email
                ]);
            }

            // Also notify assigned user if exists and is not the commenter
            if (
                $report->assigned_to &&
                $report->assigned_to !== $comment->user_id &&
                $report->assignedTo->email
            ) {

                Mail::to($report->assignedTo->email)->send(
                    new \App\Mail\ReportCommentMail($report, $comment)
                );

                Log::info('Report comment email sent to assigned user', [
                    'report_id' => $report->id,
                    'comment_id' => $comment->id,
                    'recipient' => $report->assignedTo->email
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send report comment email', [
                'report_id' => $report->id,
                'comment_id' => $comment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send tenant activation link email to new tenant admin.
     */
    public static function sendTenantActivation(Tenant $tenant, User $admin): void
    {
        $activationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'tenant.activate',
            now()->addHours(24),
            [
                'user' => $admin->id,
                'hash' => sha1($admin->email),
            ]
        );

        Mail::to($admin->email)->send(
            new \App\Mail\TenantActivationMail($tenant, $admin, $activationUrl)
        );

        Log::info('Tenant activation email sent', [
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'recipient' => $admin->email,
        ]);
    }

    /**
     * Send a validation test email to verify a replacement email address via Brevo.
     */
    public static function sendEmailValidationTest(string $email, string $contextLabel = 'ADUSA'): void
    {
        Mail::raw(
            "Halo,\n\nEmail ini dikirim otomatis untuk memvalidasi bahwa alamat {$email} aktif dan dapat menerima email dari {$contextLabel}.\n\nJika Anda menerima pesan ini, alamat email valid dan siap digunakan.",
            function ($mail) use ($email, $contextLabel) {
                $mail->to($email)->subject("Validasi Alamat Email - {$contextLabel}");
            }
        );

        Log::info('Validation test email sent', [
            'recipient' => $email,
            'context' => $contextLabel,
        ]);
    }
}
