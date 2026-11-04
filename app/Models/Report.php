<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Report extends Model
{
    use HasFactory;

    /**
     * Canonical report categories (the six Smart Triage classes).
     */
    public const CATEGORIES = ['fasilitas', 'akademik', 'sosial', 'keamanan', 'administrasi', 'aspirasi'];

    protected $fillable = [
        'tenant_id',
        'user_id',
        'reported_user_id',
        'assigned_to',
        'title',
        'content',
        'category',
        'attachment_path',
        'ai_sentiment',
        'manual_sentiment',
        'ai_category',
        'manual_category',
        'ai_summary',
        'ai_analysis',
        'status',
        'escalated_at',
        'escalation_level',
        'is_anonymous',
        'device_fingerprint',
        'urgency',
        'ai_urgency',
        'manual_urgency',
        ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'escalated_at' => 'datetime',
        'escalation_level' => 'integer',
        'is_anonymous' => 'boolean',
    ];

    /**
     * Get the tenant this report belongs to.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the user who created this report (the reporter).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Alias for user() - the person who made the report.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user being reported about (the subject of the report).
     */
    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /**
     * Get the user assigned to handle this report.
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Check if report is assigned to someone.
     */
    public function isAssigned(): bool
    {
        return $this->assigned_to !== null;
    }

    /**
     * Get linked student cases.
     */
    public function studentCases(): BelongsToMany
    {
        return $this->belongsToMany(StudentCase::class, 'case_reports')
            ->withTimestamps();
    }

    /**
     * Alias for studentCases (backward compatibility).
     */
    public function cases(): BelongsToMany
    {
        return $this->studentCases();
    }

    /**
     * Get linked lecturer cases.
     */
    public function lecturerCases(): BelongsToMany
    {
        return $this->belongsToMany(LecturerCase::class, 'case_lecturer_reports')
            ->withTimestamps();
    }

    /**
     * Get comments on this report.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ReportComment::class);
    }

    /**
     * Get audit logs on this report.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(ReportAuditLog::class);
    }

    /**
     * Get timestamps for each report status stage (dikirim, diproses, ditindaklanjuti, selesai).
     */
    public function getStatusTimestamps(): array
    {
        $order = [
            'dikirim' => 1,
            'diproses' => 2,
            'ditindaklanjuti' => 3,
            'selesai' => 4,
        ];
        $currentIdx = $order[$this->status] ?? 1;

        $logs = $this->relationLoaded('auditLogs')
            ? $this->auditLogs->where('action', 'status_changed')->sortBy('created_at')
            : $this->auditLogs()->where('action', 'status_changed')->orderBy('created_at')->get();

        $logTimestamps = [];
        foreach ($logs as $log) {
            $newStatus = $log->metadata['new_status'] ?? null;
            if ($newStatus) {
                $logTimestamps[$newStatus] = $log->created_at;
            }
        }

        $comments = $this->relationLoaded('comments')
            ? $this->comments->sortBy('created_at')
            : $this->comments()->orderBy('created_at')->get();

        $firstCommentAt = $comments->first()?->created_at;
        $firstFollowUpAt = $comments->where('type', 'follow_up')->first()?->created_at;
        $lastResolutionAt = $comments->where('type', 'action_taken')->last()?->created_at;

        return [
            'dikirim' => $this->created_at,
            'diproses' => $currentIdx >= 2
                ? ($logTimestamps['diproses'] ?? $firstCommentAt ?? ($this->status === 'diproses' ? $this->updated_at : $this->created_at))
                : null,
            'ditindaklanjuti' => $currentIdx >= 3
                ? ($logTimestamps['ditindaklanjuti'] ?? $firstFollowUpAt ?? ($this->status === 'ditindaklanjuti' ? $this->updated_at : $this->updated_at))
                : null,
            'selesai' => $currentIdx >= 4
                ? ($logTimestamps['selesai'] ?? $lastResolutionAt ?? $this->updated_at)
                : null,
        ];
    }

    /**
     * Get current classification (manual takes precedence over AI).
     */
    public function getClassification(): ?string
    {
        return $this->manual_sentiment ?? $this->ai_sentiment;
    }

    /**
     * Get current category (manual takes precedence over AI, then fallback to original).
     */
    public function getCategory(): ?string
    {
        return $this->manual_category ?? $this->ai_category ?? $this->category;
    }

    /**
     * Check if classification was manually corrected.
     */
    public function isClassificationCorrected(): bool
    {
        return $this->manual_sentiment !== null;
    }

    /**
     * Check if category was manually corrected.
     */
    public function isCategoryCorrected(): bool
    {
        return $this->manual_category !== null;
    }

    /**
     * Check if report is editable.
     */
    public function isEditable(): bool
    {
        return $this->status === 'dikirim';
    }

    /**
     * Get status badge color.
     */
    public function getStatusColor(): string
    {
        return match($this->status) {
            'dikirim' => 'gray',
            'diproses' => 'yellow',
            'ditindaklanjuti' => 'blue',
            'selesai' => 'green',
            default => 'gray',
        };
    }

    /**
     * Get all accused users (many-to-many relationship).
     * This allows multiple accused per report.
     */
    public function accusedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'report_accused', 'report_id', 'accused_user_id')
            ->withTimestamps();
    }

    /**
     * Check if report has any accused users.
     */
    public function hasAccused(): bool
    {
        return $this->accusedUsers()->exists();
    }

    /**
     * Check if a specific user is accused in this report.
     */
    public function isAccused(int $userId): bool
    {
        return $this->accusedUsers()->where('users.id', $userId)->exists();
    }

    /**
     * Update indexes for all accused users when report is completed.
     * Only call this when status changes to 'selesai'.
     */
    public function updateAccusedIndexes(): void
    {
        // Only process if report has accused users
        if (!$this->hasAccused()) {
            return;
        }

        // Get classification (manual takes precedence over AI)
        $classification = $this->manual_sentiment ?? $this->ai_sentiment ?? 'netral';

        // Update each accused user's index
        foreach ($this->accusedUsers as $accusedUser) {
            match($classification) {
                'positif' => $accusedUser->increment('positive_index'),
                'negatif' => $accusedUser->increment('negative_index'),
                default => $accusedUser->increment('neutral_index'),
            };
        }
    }

    /**
     * Check if any accused is a lecturer (for visibility filtering).
     */
    public function hasLecturerAccused(): bool
    {
        return $this->accusedUsers()
            ->whereIn('role', ['dosen', 'staf_kemahasiswaan'])
            ->exists();
    }

    /**
     * Check if any accused is a student (for visibility filtering).
     */
    public function hasStudentAccused(): bool
    {
        return $this->accusedUsers()
            ->where('role', 'mahasiswa')
            ->exists();
    }

    /**
     * Check if report is escalated.
     */
    public function isEscalated(): bool
    {
        return $this->escalation_level > 0;
    }

    /**
     * Get escalation badge HTML for UI.
     */
    public function getEscalationBadgeAttribute(): ?string
    {
        if ($this->escalation_level === 0) {
            return null;
        }

        return match ($this->escalation_level) {
            1 => '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800">Eskalasi Lv.1</span>',
            2 => '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Eskalasi Lv.2</span>',
            default => null,
        };
    }

    /**
     * Get escalation level label.
     */
    public function getEscalationLabelAttribute(): ?string
    {
        return match ($this->escalation_level) {
            0 => null,
            1 => 'Eskalasi ke Staf Kemahasiswaan',
            2 => 'Eskalasi ke Pimpinan',
            default => null,
        };
    }

    /**
     * Get hours since report was created.
     */
    public function getHoursPendingAttribute(): int
    {
        return (int) $this->created_at->diffInHours(now());
    }
}
