<?php

namespace App\Http\Controllers;

use App\Models\AnonymousReportLimit;
use App\Models\CategoryAssignment;
use App\Models\Notification;
use App\Models\Report;
use App\Models\ReportAuditLog;
use App\Models\User;
use App\Services\EmailService;
use App\Services\GamificationService;
use App\Services\SentimentAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use App\Services\GeminiService;
use App\Services\ImageCompressionService;

class ReportController extends Controller
{
    protected GeminiService $geminiService;
    protected SentimentAnalysisService $sentimentService;

    public function __construct(GeminiService $geminiService, SentimentAnalysisService $sentimentService)
    {
        $this->geminiService = $geminiService;
        $this->sentimentService = $sentimentService;
    }


    /**
     * Display a listing of reports.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Report::with(['user', 'tenant', 'reportedUser', 'assignedTo']);

        // Filter by tenant for non-super admins
        if (!$user->isSuperAdmin()) {
            if ($user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan'])) {
                // Tenant staff can see tenant reports based on visibility rules
                $query->where('tenant_id', $user->tenant_id);

                // staf_kemahasiswaan cannot see reports about lecturers (checks multi-accused)
                if ($user->role === 'staf_kemahasiswaan') {
                    $query->where(function ($q) {
                        // Can see: reports with no accused OR reports where all accused are students
                        $q->whereDoesntHave('accusedUsers')  // No accused = general report
                            ->orWhere(function ($sub) {
                                // Has accused but none are lecturers
                                $sub->whereDoesntHave('accusedUsers', function ($accused) {
                                    $accused->whereIn('role', ['dosen', 'staf_kemahasiswaan']);
                                });
                            });
                    });
                }
                // pimpinan and admin_tenant can see all reports
            } else {
                // Lecturers and students see only their own reports
                $query->where('user_id', $user->id);
            }
        }

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by assigned to me
        if ($request->filled('assigned') && $request->assigned === 'me') {
            $query->where('assigned_to', $user->id);
        } elseif ($request->filled('assigned') && $request->assigned === 'unassigned') {
            $query->whereNull('assigned_to');
        }

        // Advanced Filters
        // 1. Urgency Filter
        if ($request->filled('urgency')) {
            $query->where('urgency', $request->urgency);
        }

        // 2. Date Range Filter
        if ($request->filled('date_start')) {
            $query->whereDate('created_at', '>=', $request->date_start);
        }
        if ($request->filled('date_end')) {
            $query->whereDate('created_at', '<=', $request->date_end);
        }

        // 3. Reporter Filter (Admin Only)
        if ($request->filled('reporter_id') && $user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan', 'super_admin'])) {
            $query->where('user_id', $request->reporter_id);
        }

        $reports = $query->latest()->paginate(10);

        return view('reports.index', compact('reports'));
    }

    /**
     * Show the form for creating a new report.
     */
    public function create()
    {
        return view('reports.create');
    }

    /**
     * Store a newly created report.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'min:5',
                'max:100',
            ],
            'category' => [
                'nullable', // Now optional - AI will suggest if not provided
                Rule::in(\App\Models\Report::CATEGORIES),
            ],
            'content' => [
                'required',
                'string',
                'min:20',
                'max:2000',
            ],
            'reported_user_id' => [
                'nullable',
                'exists:users,id',
            ],
            'accused_user_ids' => [
                'nullable',
                'array',
            ],
            'accused_user_ids.*' => [
                'exists:users,id',
            ],
            'attachment' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:10240', // 10MB (Images will be compressed)
            ],
            'is_anonymous' => ['nullable', 'boolean'],
            'device_fingerprint' => ['nullable', 'string', 'max:64'],
        ], [
            'title.required' => 'Judul laporan wajib diisi.',
            'title.min' => 'Judul laporan minimal 5 karakter.',
            'title.max' => 'Judul maksimal 100 karakter.',
            'content.min' => 'Isi laporan minimal 20 karakter.',
            'content.max' => 'Isi laporan maksimal 2000 karakter.',
            'attachment.mimes' => 'File harus JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran file maksimal 10MB.',
        ]);

        // Handle anonymous reporting with rate limiting
        $isAnonymous = $request->boolean('is_anonymous');
        $deviceFingerprint = $request->input('device_fingerprint');

        if ($isAnonymous && $deviceFingerprint) {
            $ip = $request->ip();
            if (!AnonymousReportLimit::canSubmitAnonymous($deviceFingerprint, $ip)) {
                return back()->withErrors(['is_anonymous' => 'Anda telah mencapai batas maksimal 2 laporan anonim per hari.'])->withInput();
            }
        }

        // Verify reported user belongs to same tenant (if specified) - backward compatibility
        $reportedUserId = null;
        if (!empty($validated['reported_user_id'])) {
            $reportedUser = User::where('id', $validated['reported_user_id'])
                ->where('tenant_id', $user->tenant_id)
                ->first();
            if ($reportedUser) {
                $reportedUserId = $reportedUser->id;
            }
        }

        // Verify all accused users belong to same tenant
        $accusedUserIds = [];
        if (!empty($validated['accused_user_ids'])) {
            $accusedUserIds = User::whereIn('id', $validated['accused_user_ids'])
                ->where('tenant_id', $user->tenant_id)
                ->where('id', '!=', $user->id) // Cannot accuse self
                ->pluck('id')
                ->toArray();
        }

        // Handle file upload
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $mime = $file->getMimeType();

            // Handle Image Compression
            if (Str::startsWith($mime, 'image/')) {
                try {
                    // Compress image (max 1280x1280, quality 80%)
                    $attachmentPath = app(ImageCompressionService::class)
                        ->compressAndSaveImage($file, 'reports/' . $user->tenant_id, 1280, 1280, 80);
                } catch (\Exception $e) {
                    return back()->withErrors(['attachment' => 'Gagal memproses gambar: ' . $e->getMessage()])->withInput();
                }
            } else {
                // For PDF, keep strict 3MB limit
                if ($file->getSize() > 3072 * 1024) {
                    return back()->withErrors(['attachment' => 'Ukuran file PDF maksimal 3MB.'])->withInput();
                }

                $attachmentPath = $file->store(
                    'reports/' . $user->tenant_id,
                    'public'
                );
            }
        }

        $title = $validated['title'];
        $content = $validated['content'];

        // Use Google Gemini AI for FULL analysis (sentimen, kategori, urgensi, ringkasan, analisis)
        $aiResult = null;
        try {
            $aiResult = $this->geminiService->analyzeReport($title, $content);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('GeminiService analyzeReport error: ' . $e->getMessage());
        }

        if ($aiResult) {
            $aiSentiment = strtolower($aiResult['sentimen'] ?? 'netral');
            $aiCategory = strtolower($aiResult['kategori'] ?? 'aspirasi');
            $aiUrgency = strtolower($aiResult['urgensi'] ?? 'normal');
            $aiAnalysis = $aiResult['analisis'] ?? $aiResult['ringkasan'] ?? null;
            $aiSummary = $aiResult['ringkasan'] ?? $aiAnalysis;
        } else {
            // Fallback to legacy sentimentService
            $fallback = $this->sentimentService->analyzeReportFull($content);
            $aiSentiment = strtolower($fallback['sentiment'] ?? 'netral');
            $aiCategory = strtolower($fallback['category'] ?? 'aspirasi');
            $aiUrgency = strtolower($fallback['urgency'] ?? 'normal');
            $aiSummary = null;
            $aiAnalysis = null;
        }

        // Validate sentiment
        if (!in_array($aiSentiment, ['positif', 'negatif', 'netral'])) {
            $aiSentiment = 'netral';
        }
        // Validate urgency
        if (!in_array($aiUrgency, ['normal', 'high', 'critical'])) {
            $aiUrgency = 'normal';
        }

        // Use user-selected category or fallback to AI-suggested category
        $userCategory = $validated['category'] ?? null;
        $finalCategory = $userCategory ?? $aiCategory;

        $report = Report::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id, // Always store user_id - is_anonymous flag controls visibility
            'reported_user_id' => $reportedUserId,
            'title' => $title,
            'content' => $content,
            'category' => $finalCategory,
            'attachment_path' => $attachmentPath,
            'ai_sentiment' => $aiSentiment,
            'ai_category' => $aiCategory,
            'ai_summary' => $aiSummary,
            'ai_analysis' => $aiAnalysis,
            'ai_urgency' => $aiUrgency,
            'urgency' => $aiUrgency,
            'status' => 'dikirim',
            'is_anonymous' => $validated['is_anonymous'] ?? false,
            'device_fingerprint' => $validated['device_fingerprint'] ?? null,
        ]);

        // Increment rate limit counter if anonymous
        if ($isAnonymous && $deviceFingerprint) {
            AnonymousReportLimit::incrementCount($deviceFingerprint, $request->ip());
        }


        // Attach accused users (multi-accused support)
        if (!empty($accusedUserIds)) {
            $report->accusedUsers()->sync($accusedUserIds);
        }

        // Auto-assign based on category (if configured)
        $autoAssignedUser = CategoryAssignment::getAssignedUser($user->tenant_id, $finalCategory);

        // IMPORTANT: Check if assigned user can actually handle this report
        // staf_kemahasiswaan cannot handle reports about lecturers/staff
        if ($autoAssignedUser && $autoAssignedUser->role === 'staf_kemahasiswaan' && !empty($accusedUserIds)) {
            $hasLecturerAccused = User::whereIn('id', $accusedUserIds)
                ->whereIn('role', ['dosen', 'staf_kemahasiswaan'])
                ->exists();

            if ($hasLecturerAccused) {
                // Don't auto-assign to staf_kemahasiswaan, let manajemen/admin handle
                $autoAssignedUser = null;
            }
        }

        if ($autoAssignedUser) {
            $report->update(['assigned_to' => $autoAssignedUser->id]);

            // Notify assigned user
            Notification::create([
                'user_id' => $autoAssignedUser->id,
                'tenant_id' => $report->tenant_id,
                'type' => 'report_assigned',
                'title' => 'Laporan Ditugaskan (Auto)',
                'message' => "Anda ditugaskan untuk menangani laporan '{$report->title}' (kategori: {$finalCategory})",
                'data' => ['report_id' => $report->id],
            ]);

            // Send email notification
            EmailService::notifyReportAssigned($report, $autoAssignedUser);
        }

        // Audit log for critical/high reports
        if (ReportAuditLog::shouldAudit($report)) {
            ReportAuditLog::logAction(
                $report,
                $user,
                'created',
                'Report created with urgency: ' . $report->urgency,
                [
                    'category' => $finalCategory,
                    'urgency' => $report->urgency,
                    'is_anonymous' => $report->is_anonymous,
                    'auto_assigned' => $autoAssignedUser ? true : false,
                ]
            );
        }

        // Send email notifications for CRITICAL reports (with rate limiting)
        if ($report->urgency === 'critical') {
            // Get admins
            $admins = \App\Models\User::where('tenant_id', $user->tenant_id)
                ->whereIn('role', ['admin_tenant', 'pimpinan', 'staf_kemahasiswaan'])
                ->whereNotNull('email')
                ->get();

            // Dispatch job with staggered delays (2 seconds between emails to be safe with Resend)
            foreach ($admins as $index => $admin) {
                // Delay: 0s, 2s, 4s, 6s...
                $delay = $index * 2;
                \App\Jobs\SendCriticalReportEmail::dispatch($report, $admin, $delay);
            }
        }

        // Send notifications to tenant admins and staf_kemahasiswaan
        Notification::notifyReportSubmitted($report);

        // Send email notifications
        EmailService::notifyReportSubmitted($report);

        // Award gamification points (Only for Students)
        if ($user->role === 'mahasiswa') {
            $gamification = app(GamificationService::class);
            $isFirstReport = $user->reports()->count() === 1;

            if ($isFirstReport) {
                $gamification->awardPoints($user, 'first_report', $report);
            }
            $gamification->awardPoints($user, 'report_submitted', $report);
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Laporan berhasil dikirim.');
    }

    /**
     * Display the specified report.
     */
    public function show(Report $report)
    {
        $user = auth()->user();

        // Authorization check
        if (!$user->isSuperAdmin()) {
            if ($user->tenant_id !== $report->tenant_id) {
                abort(403);
            }
            // Regular users can only view their own reports
            if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && $user->id !== $report->user_id) {
                abort(403);
            }

            // staf_kemahasiswaan cannot view reports about lecturers (multi-accused check)
            if ($user->role === 'staf_kemahasiswaan' && $report->hasLecturerAccused()) {
                abort(403, 'Anda tidak memiliki akses untuk melihat laporan tentang dosen.');
            }
        }

        $report->load(['user', 'tenant', 'accusedUsers', 'auditLogs', 'comments']);

        return view('reports.show', compact('report'));
    }

    /**
     * Update report status (for admins/BK).
     */
    public function updateStatus(Request $request, Report $report)
    {
        $user = auth()->user();

        // Only admin_tenant, pimpinan, staf_kemahasiswaan can update status
        if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        if ($user->tenant_id !== $report->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['dikirim', 'diproses', 'ditindaklanjuti', 'selesai'])],
        ]);

        // VALIDATION: Require at least one 'action_taken' comment before closing
        if ($validated['status'] === 'selesai') {
            $hasResolution = $report->comments()
                ->where('type', 'action_taken')
                ->exists();

            if (!$hasResolution) {
                return back()->with('error', 'Laporan tidak bisa diselesaikan. Harap tambahkan minimal satu "Aksi/Resolusi" terlebih dahulu untuk mendokumentasikan penyelesaian kasus.');
            }
        }

        $oldStatus = $report->status;
        $report->update(['status' => $validated['status']]);

        // Update accused users' indexes when report is completed (verified)
        if ($validated['status'] === 'selesai' && $oldStatus !== 'selesai') {
            $report->updateAccusedIndexes();
        }

        // Notify report creator of status change
        if ($report->user_id !== $user->id) {
            Notification::create([
                'user_id' => $report->user_id,
                'tenant_id' => $report->tenant_id,
                'type' => 'report_updated',
                'title' => 'Status Laporan Diperbarui',
                'message' => "Laporan '{$report->title}' diubah dari {$oldStatus} menjadi {$validated['status']}",
                'data' => ['report_id' => $report->id],
            ]);

            // Send email notification
            if ($validated['status'] === 'selesai') {
                // If closed, send detailed summary email instead of generic status update
                EmailService::notifyReportClosed($report);
            } else {
                // Send standard status update email
                EmailService::notifyReportStatusChanged($report, $oldStatus, $validated['status']);
            }
        }

        // Log status change timestamp for status progress tracking & audit trail
        if ($oldStatus !== $validated['status']) {
            ReportAuditLog::logAction(
                $report,
                $user,
                'status_changed',
                "Status changed from {$oldStatus} to {$validated['status']}",
                [
                    'old_status' => $oldStatus,
                    'new_status' => $validated['status'],
                ]
            );
        }

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    /**
     * Update classification and/or category (manual correction - human-in-the-loop).
     */
    public function updateClassification(Request $request, Report $report)
    {
        $user = auth()->user();

        if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        if ($user->tenant_id !== $report->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'manual_sentiment' => ['nullable', Rule::in(['positif', 'negatif', 'netral'])],
            'manual_category' => [
                'nullable',
                Rule::in(\App\Models\Report::CATEGORIES)
            ],
        ]);

        $updates = [];
        $messages = [];

        if (!empty($validated['manual_sentiment'])) {
            $updates['manual_sentiment'] = $validated['manual_sentiment'];
            $messages[] = 'Klasifikasi';
        }

        if (!empty($validated['manual_category'])) {
            $updates['manual_category'] = $validated['manual_category'];
            $messages[] = 'Kategori';
        }

        if (empty($updates)) {
            return back()->with('error', 'Tidak ada perubahan yang dilakukan.');
        }

        $report->update($updates);

        return back()->with('success', implode(' dan ', $messages) . ' berhasil dikoreksi.');
    }

    /**
     * Delete a report.
     */
    public function destroy(Report $report)
    {
        $user = auth()->user();

        // Only creator or admin can delete
        if ($user->id !== $report->user_id && !$user->isAdminTenant() && !$user->isSuperAdmin()) {
            abort(403);
        }

        // Only allow deletion of non-processed reports
        if (!in_array($report->status, ['dikirim'])) {
            return back()->with('error', 'Laporan yang sudah diproses tidak dapat dihapus.');
        }

        // Delete attachment if exists
        if ($report->attachment_path) {
            Storage::disk('public')->delete($report->attachment_path);
        }

        $report->delete();

        return redirect()->route('reports.index')
            ->with('success', 'Laporan berhasil dihapus.');
    }

    // /**
    //  * Simulate AI classification based on content keywords.
    //  */
    // protected function simulateAIClassification(string $content): string
    // {
    //     $content = strtolower($content);

    //     // Keywords for negative sentiment
    //     $negativeKeywords = [
    //         'bullying', 'kekerasan', 'perkelahian', 'bolos', 'malas', 'tidak hadir',
    //         'mencontek', 'curang', 'melanggar', 'masalah', 'buruk', 'nakal',
    //         'terlambat', 'berkelahi', 'mengancam', 'intimidasi', 'merokok',
    //     ];

    //     // Keywords for positive sentiment
    //     $positiveKeywords = [
    //         'prestasi', 'juara', 'berprestasi', 'bagus', 'baik', 'rajin',
    //         'aktif', 'membantu', 'teladan', 'unggul', 'sukses', 'hebat',
    //         'terbaik', 'disiplin', 'sopan', 'ramah', 'kreatif',
    //     ];

    //     $negativeCount = 0;
    //     $positiveCount = 0;

    //     foreach ($negativeKeywords as $keyword) {
    //         if (str_contains($content, $keyword)) {
    //             $negativeCount++;
    //         }
    //     }

    //     foreach ($positiveKeywords as $keyword) {
    //         if (str_contains($content, $keyword)) {
    //             $positiveCount++;
    //         }
    //     }

    //     if ($negativeCount > $positiveCount) {
    //         return 'negatif';
    //     } elseif ($positiveCount > $negativeCount) {
    //         return 'positif';
    //     }

    //     return 'netral';
    // }

    /**
     * Store a new comment on a report.
     */
    public function storeComment(Request $request, Report $report)
    {
        $user = auth()->user();

        // Only staff can add comments
        if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        // Must be same tenant
        if ($user->tenant_id !== $report->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        // Determine which field to validate based on is_private
        $isPrivate = $request->boolean('is_private');
        $contentField = $isPrivate ? 'private_content' : 'content';

        $validated = $request->validate([
            $contentField => ['required', 'string', 'min:5', 'max:1000'],
            'type' => ['required', 'in:comment,follow_up,counseling_note,action_taken'],
            'is_private' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], [
            $contentField . '.required' => 'Komentar tidak boleh kosong.',
            $contentField . '.min' => 'Komentar minimal 5 karakter.',
            $contentField . '.max' => 'Komentar maksimal 1000 karakter.',
            'attachment.mimes' => 'Lampiran bukti harus berformat JPG, PNG, WEBP, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 10MB.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $mime = $file->getMimeType();
            $folder = 'report_comments/' . ($report->tenant_id ?? 'global');

            if (Str::startsWith($mime, 'image/') && class_exists(ImageCompressionService::class)) {
                try {
                    $attachmentPath = app(ImageCompressionService::class)
                        ->compressAndSaveImage($file, $folder, 1280, 1280, 80);
                } catch (\Throwable $e) {
                    $attachmentPath = $file->store($folder, 'public');
                }
            } else {
                if ($file->getSize() > 5120 * 1024) {
                    return back()->withErrors(['attachment' => 'Ukuran file PDF maksimal 5MB.'])->withInput();
                }
                $attachmentPath = $file->store($folder, 'public');
            }
        }

        $comment = $report->comments()->create([
            'user_id' => $user->id,
            'content' => $validated[$contentField],
            'attachment_path' => $attachmentPath,
            'type' => $validated['type'],
            'is_private' => $isPrivate,
        ]);

        // Notify report creator if comment is not private
        if (!$isPrivate && $report->user_id !== $user->id) {
            Notification::create([
                'user_id' => $report->user_id,
                'tenant_id' => $report->tenant_id,
                'type' => 'report_comment',
                'title' => 'Komentar Baru pada Laporan',
                'message' => "Ada komentar baru pada laporan '{$report->title}'",
                'data' => ['report_id' => $report->id],
            ]);
        }

        // Send email notification
        EmailService::notifyReportComment($report, $comment);


        return back()->with('success', $isPrivate ? 'Catatan internal berhasil ditambahkan.' : 'Komentar berhasil ditambahkan.');
    }

    /**
     * Assign report to a user.
     */
    public function assignReport(Request $request, Report $report)
    {
        $user = auth()->user();

        // Only admin, manajemen, and staf_kemahasiswaan can assign
        if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        // Must be same tenant
        if ($user->tenant_id !== $report->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
        ]);

        // Verify assigned user is from same tenant and has appropriate role
        $assignedUser = User::where('id', $validated['assigned_to'])
            ->where('tenant_id', $report->tenant_id)
            ->whereIn('role', ['admin_tenant', 'pimpinan', 'staf_kemahasiswaan'])
            ->first();

        if (!$assignedUser) {
            return back()->withErrors(['assigned_to' => 'User tidak valid atau tidak memiliki akses.']);
        }

        $report->update(['assigned_to' => $validated['assigned_to']]);

        // Create notification for assigned user
        Notification::create([
            'user_id' => $validated['assigned_to'],
            'tenant_id' => $report->tenant_id,
            'type' => 'report_assigned',
            'title' => 'Laporan Ditugaskan',
            'message' => "Anda ditugaskan untuk menangani laporan '{$report->title}'",
            'data' => ['report_id' => $report->id],
        ]);

        // Send email notification
        EmailService::notifyReportAssigned($report, $assignedUser);


        return back()->with('success', 'Laporan berhasil ditugaskan ke ' . $assignedUser->name);
    }

    /**
     * Remove assignment from report.
     */
    public function unassignReport(Report $report)
    {
        $user = auth()->user();

        // Only admin, manajemen, and staf_kemahasiswaan can unassign
        if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        // Must be same tenant
        if ($user->tenant_id !== $report->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $report->update(['assigned_to' => null]);

        return back()->with('success', 'Penugasan laporan berhasil dihapus.');
    }

    /**
     * Re-run AI analysis on an existing report.
     */
    public function reanalyze(Report $report)
    {
        $user = auth()->user();

        // Authorization check
        if (!$user->isSuperAdmin()) {
            if ($user->tenant_id !== $report->tenant_id) {
                abort(403);
            }
            if (!$user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) && $user->id !== $report->user_id) {
                abort(403);
            }
        }

        $result = $this->geminiService->analyzeReport(
            $report->title,
            $report->content,
            $report->created_at ? $report->created_at->format('l, d F Y pukul H:i:s T') : null
        );

        if ($result) {
            $report->update([
                'ai_sentiment' => strtolower($result['sentimen'] ?? $report->ai_sentiment),
                'ai_category' => strtolower($result['kategori'] ?? $report->ai_category),
                'ai_summary' => $result['ringkasan'] ?? $result['analisis'] ?? $report->ai_summary,
                'ai_analysis' => $result['analisis'] ?? $report->ai_analysis,
                'ai_urgency' => strtolower($result['urgensi'] ?? $report->ai_urgency ?? $report->urgency),
                'urgency' => strtolower($result['urgensi'] ?? $report->urgency),
            ]);

            return back()->with('success', 'Analisis AI Gemini berhasil diperbarui!');
        }

        return back()->with('error', 'Gagal menghubungi Gemini AI. Silakan coba sesaat lagi.');
    }

    /**
     * Export PDF documentation of reports list (for students/lecturers and campus staff).
     */
    public function exportPdfList(Request $request)
    {
        $user = auth()->user();
        $isStaff = $user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) || $user->isSuperAdmin();

        $query = Report::with(['user', 'tenant', 'assignedTo', 'comments']);

        if (!$user->isSuperAdmin()) {
            if ($isStaff) {
                $query->where('tenant_id', $user->tenant_id);

                if ($user->role === 'staf_kemahasiswaan') {
                    $query->where(function ($q) {
                        $q->whereDoesntHave('accusedUsers')
                            ->orWhere(function ($sub) {
                                $sub->whereDoesntHave('accusedUsers', function ($accused) {
                                    $accused->whereIn('role', ['dosen', 'staf_kemahasiswaan']);
                                });
                            });
                    });
                }
            } else {
                $query->where('user_id', $user->id);
            }
        }

        $activeFilters = [];

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
            $activeFilters[] = 'Pencarian: "' . $search . '"';
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
            $activeFilters[] = 'Kategori: ' . ucfirst($request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
            $activeFilters[] = 'Status: ' . ucfirst($request->status);
        }

        if ($request->filled('urgency')) {
            $query->where('urgency', $request->urgency);
            $activeFilters[] = 'Urgensi: ' . strtoupper($request->urgency);
        }

        if ($request->filled('date_start')) {
            $query->whereDate('created_at', '>=', $request->date_start);
            $activeFilters[] = 'Dari: ' . $request->date_start;
        }

        if ($request->filled('date_end')) {
            $query->whereDate('created_at', '<=', $request->date_end);
            $activeFilters[] = 'Sampai: ' . $request->date_end;
        }

        if ($request->filled('reporter_id') && $isStaff) {
            $query->where('user_id', $request->reporter_id);
        }

        $reports = $query->latest()->get();

        $stats = [
            'total' => $reports->count(),
            'dikirim' => $reports->where('status', 'dikirim')->count(),
            'diproses' => $reports->where('status', 'diproses')->count(),
            'ditindaklanjuti' => $reports->where('status', 'ditindaklanjuti')->count(),
            'selesai' => $reports->where('status', 'selesai')->count(),
        ];

        $tenant = $user->tenant;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports-list', compact(
            'user',
            'tenant',
            'reports',
            'stats',
            'isStaff',
            'activeFilters'
        ))->setPaper('a4', 'landscape');

        $prefix = $isStaff ? 'dokumentasi_laporan_kampus_' : 'dokumentasi_laporan_saya_';

        return $pdf->download($prefix . now()->format('Y-m-d_His') . '.pdf');
    }

    /**
     * Export PDF documentation of a single report detail (for reporter and campus staff).
     */
    public function exportPdfDetail(Report $report)
    {
        $user = auth()->user();
        $isStaff = $user->hasAnyRole(['admin_tenant', 'pimpinan', 'staf_kemahasiswaan']) || $user->isSuperAdmin();

        if (!$user->isSuperAdmin()) {
            if ($user->tenant_id !== $report->tenant_id) {
                abort(403);
            }
            if (!$isStaff && $user->id !== $report->user_id) {
                abort(403);
            }
            if ($user->role === 'staf_kemahasiswaan' && $report->hasLecturerAccused()) {
                abort(403, 'Anda tidak memiliki akses untuk melihat laporan tentang dosen.');
            }
        }

        $report->load(['user', 'tenant', 'assignedTo', 'auditLogs', 'comments.user']);

        $statusTimestamps = $report->getStatusTimestamps();
        $tenant = $report->tenant;

        $comments = $isStaff
            ? $report->comments->sortBy('created_at')
            : $report->comments->where('is_private', false)->sortBy('created_at');

        $reportAttachmentBase64 = $this->resolveAttachmentDataUri($report->attachment_path);

        $commentAttachments = [];
        foreach ($comments as $comment) {
            if ($comment->attachment_path) {
                $dataUri = $this->resolveAttachmentDataUri($comment->attachment_path);
                if ($dataUri) {
                    $commentAttachments[$comment->id] = $dataUri;
                }
            }
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.report-detail', compact(
            'report',
            'user',
            'tenant',
            'isStaff',
            'statusTimestamps',
            'comments',
            'reportAttachmentBase64',
            'commentAttachments'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('dokumentasi_laporan_' . $report->id . '_' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Convert an image attachment in public storage to a base64 data URI for DomPDF rendering.
     */
    protected function resolveAttachmentDataUri(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return null;
        }

        if (!Storage::disk('public')->exists($path)) {
            return null;
        }

        $fullPath = Storage::disk('public')->path($path);
        if (!is_file($fullPath)) {
            return null;
        }

        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
    }
}

