<?php

namespace App\Jobs;

use App\Models\CategoryAssignment;
use App\Models\Notification;
use App\Models\Report;
use App\Models\ReportAuditLog;
use App\Models\User;
use App\Services\EmailService;
use App\Services\GeminiService;
use App\Services\SentimentAnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeReportWithAi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $reportId,
        public bool $useAiCategory = false,
        public array $accusedUserIds = [],
    ) {}

    public function handle(GeminiService $geminiService, SentimentAnalysisService $sentimentService): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(150);
        }

        $report = Report::with('user')->find($this->reportId);
        if (!$report) {
            return;
        }

        $reportedAt = $report->created_at
            ? $report->created_at->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y pukul H:i') . ' WIB'
            : null;

        $primaryModel = (string) config('services.gemini.model', 'gemini-3-flash-preview');
        $modelsToTry = array_values(array_unique([
            $primaryModel,
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-4-hydrogen',
        ]));

        $startedAt = microtime(true);
        $aiResult = null;
        $usedModel = $primaryModel;
        $lastError = null;

        foreach ($modelsToTry as $index => $model) {
            $usedModel = $model;
            try {
                $service = $index === 0 ? $geminiService : $geminiService->withModel($model);
                $aiResult = $service->analyzeReport($report->title, $report->content, $reportedAt);
                if (!$aiResult) {
                    $lastError = "Smart Triage gagal pada model {$model} (lihat laravel.log)";
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::error("GeminiService analyzeReport ({$model}) error: " . $lastError);
            }

            if ($aiResult) {
                break;
            }
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        \App\Services\DeveloperModeService::recordAiDebug($report->id, [
            'status' => $aiResult ? 'ok' : 'fallback',
            'model' => $aiResult ? $usedModel : 'fallback-lokal',
            'error' => $aiResult ? null : ($lastError ?? 'Timeout / tidak ada respons dari Gemini API'),
            'duration_ms' => $durationMs,
        ]);

        if ($aiResult) {
            $aiSentiment = strtolower($aiResult['sentimen'] ?? 'netral');
            $aiCategory = strtolower($aiResult['kategori'] ?? 'aspirasi');
            $aiUrgency = strtolower($aiResult['urgensi'] ?? 'normal');
            $aiAnalysis = $aiResult['analisis'] ?? $aiResult['ringkasan'] ?? null;
            $aiSummary = $aiResult['ringkasan'] ?? $aiAnalysis;
        } else {
            $fallback = $sentimentService->analyzeReportFull($report->content);
            $aiSentiment = strtolower($fallback['sentiment'] ?? 'netral');
            $aiCategory = strtolower($fallback['category'] ?? 'aspirasi');
            $aiUrgency = strtolower($fallback['urgency'] ?? 'normal');
            $aiSummary = null;
            $aiAnalysis = null;
        }

        if (!in_array($aiSentiment, ['positif', 'negatif', 'netral'])) {
            $aiSentiment = 'netral';
        }
        if (!in_array($aiUrgency, ['normal', 'high', 'critical'])) {
            $aiUrgency = 'normal';
        }

        $finalCategory = $this->useAiCategory ? $aiCategory : $report->category;

        $report->update([
            'category' => $finalCategory,
            'ai_sentiment' => $aiSentiment,
            'ai_category' => $aiCategory,
            'ai_summary' => $aiSummary,
            'ai_analysis' => $aiAnalysis,
            'ai_urgency' => $aiUrgency,
            'urgency' => $aiUrgency,
        ]);

        // Auto-assign if not yet assigned
        if (!$report->assigned_to) {
            $autoAssignedUser = CategoryAssignment::getAssignedUser($report->tenant_id, $finalCategory);

            if ($autoAssignedUser && $autoAssignedUser->role === 'staff_tenant' && !empty($this->accusedUserIds)) {
                $hasStaffAccused = User::whereIn('id', $this->accusedUserIds)
                    ->whereIn('role', ['staff_tenant'])
                    ->exists();

                if ($hasStaffAccused) {
                    $autoAssignedUser = null;
                }
            }

            if ($autoAssignedUser) {
                $report->update(['assigned_to' => $autoAssignedUser->id]);

                Notification::create([
                    'user_id' => $autoAssignedUser->id,
                    'tenant_id' => $report->tenant_id,
                    'type' => 'report_assigned',
                    'title' => 'Aduan Ditugaskan (Auto)',
                    'message' => "Anda ditugaskan untuk menangani aduan '{$report->title}' (kategori: {$finalCategory})",
                    'data' => ['report_id' => $report->id],
                ]);

                if ($autoAssignedUser->role === 'admin_tenant') {
                    EmailService::notifyReportAssigned($report, $autoAssignedUser);
                }
            }
        }

        // Notify staff_tenant handling this category (in-app only, skip if already auto-assigned)
        $categoryStaff = User::where('tenant_id', $report->tenant_id)
            ->where('role', 'staff_tenant')
            ->where('id', '!=', $report->user_id)
            ->get()
            ->filter(fn (User $staff) => $staff->id !== $report->assigned_to && $staff->hasCategoryAccess($finalCategory));

        foreach ($categoryStaff as $staff) {
            Notification::create([
                'user_id' => $staff->id,
                'tenant_id' => $report->tenant_id,
                'type' => 'new_report',
                'title' => 'Aduan Baru (' . ucfirst($finalCategory) . ')',
                'message' => "Aduan baru masuk pada kategori {$finalCategory}: '{$report->title}'",
                'data' => ['report_id' => $report->id],
            ]);
        }

        // Audit log for critical/high reports
        if (ReportAuditLog::shouldAudit($report) && $report->user) {
            ReportAuditLog::logAction(
                $report,
                $report->user,
                'created',
                'Report created with urgency: ' . $report->urgency,
                [
                    'category' => $finalCategory,
                    'urgency' => $report->urgency,
                    'is_anonymous' => $report->is_anonymous,
                    'auto_assigned' => (bool) $report->assigned_to,
                ]
            );
        }

        // Critical alert emails (admin_tenant only)
        if ($report->urgency === 'critical') {
            $admins = User::where('tenant_id', $report->tenant_id)
                ->where('role', 'admin_tenant')
                ->whereNotNull('email')
                ->get();

            foreach ($admins as $index => $admin) {
                SendCriticalReportEmail::dispatch($report, $admin, $index * 2);
            }
        }
    }
}
