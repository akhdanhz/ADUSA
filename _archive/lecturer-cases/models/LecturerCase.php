<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LecturerCase extends Model
{
    protected $fillable = [
        'tenant_id',
        'lecturer_id',
        'handler_id',
        'case_number',
        'title',
        'summary',
        'priority',
        'status',
        'resolution_notes',
        'resolution_outcome',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    /**
     * Priority options with labels and colors.
     */
    public const PRIORITIES = [
        'low' => ['label' => 'Rendah', 'color' => 'bg-gray-100 text-gray-700'],
        'medium' => ['label' => 'Sedang', 'color' => 'bg-yellow-100 text-yellow-700'],
        'high' => ['label' => 'Tinggi', 'color' => 'bg-orange-100 text-orange-700'],
        'critical' => ['label' => 'Kritis', 'color' => 'bg-red-100 text-red-700'],
    ];

    /**
     * Status options with labels and colors.
     */
    public const STATUSES = [
        'open' => ['label' => 'Terbuka', 'color' => 'bg-blue-100 text-blue-700'],
        'in_progress' => ['label' => 'Dalam Penanganan', 'color' => 'bg-yellow-100 text-yellow-700'],
        'resolved' => ['label' => 'Terselesaikan', 'color' => 'bg-green-100 text-green-700'],
        'closed' => ['label' => 'Ditutup', 'color' => 'bg-gray-100 text-gray-700'],
    ];

    /**
     * Resolution outcomes for lecturer cases.
     */
    public const OUTCOMES = [
        'improved' => 'Perilaku Membaik',
        'warning' => 'Diberikan Peringatan',
        'counseling' => 'Mendapat Bimbingan',
        'monitored' => 'Masih Dipantau',
        'transferred' => 'Dipindahtugaskan',
        'resigned' => 'Mengundurkan Diri',
        'other' => 'Lainnya',
    ];

    /**
     * Boot method for model events.
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($case) {
            if (empty($case->case_number)) {
                $case->case_number = static::generateCaseNumber($case->tenant_id);
            }
        });
    }

    /**
     * Generate unique case number for lecturer cases.
     * Format: TCASE-{tenant_id}-{year}-{sequential_number}
     */
    public static function generateCaseNumber($tenantId): string
    {
        $year = now()->year;
        $count = static::where('tenant_id', $tenantId)
            ->whereYear('created_at', $year)
            ->count() + 1;
        
        return sprintf('TCASE-%d-%d-%04d', $tenantId, $year, $count);
    }

    /**
     * Get the tenant.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the lecturer being handled.
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    /**
     * Get the handler (pimpinan or admin_tenant).
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handler_id');
    }

    /**
     * Get follow-ups.
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(CaseLecturerFollowUp::class);
    }

    /**
     * Get linked reports.
     */
    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'case_lecturer_reports')
            ->withTimestamps();
    }

    /**
     * Get priority label.
     */
    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority]['label'] ?? $this->priority;
    }

    /**
     * Get priority color class.
     */
    public function getPriorityColorAttribute(): string
    {
        return self::PRIORITIES[$this->priority]['color'] ?? 'bg-gray-100 text-gray-700';
    }

    /**
     * Get status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status]['label'] ?? $this->status;
    }

    /**
     * Get status color class.
     */
    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status]['color'] ?? 'bg-gray-100 text-gray-700';
    }

    /**
     * Get outcome label.
     */
    public function getOutcomeLabelAttribute(): ?string
    {
        return self::OUTCOMES[$this->resolution_outcome] ?? $this->resolution_outcome;
    }

    /**
     * Check if case is resolved or closed.
     */
    public function isResolved(): bool
    {
        return in_array($this->status, ['resolved', 'closed']);
    }

    /**
     * Get timeline events (reports + follow-ups combined).
     */
    public function getTimelineAttribute()
    {
        $events = collect();

        // Add reports
        foreach ($this->reports as $report) {
            $events->push([
                'type' => 'report',
                'date' => $report->created_at,
                'title' => $report->title,
                'data' => $report,
            ]);
        }

        // Add follow-ups
        foreach ($this->followUps as $followUp) {
            $events->push([
                'type' => 'follow_up',
                'date' => $followUp->follow_up_date,
                'title' => $followUp->type_label,
                'data' => $followUp,
            ]);
        }

        return $events->sortByDesc('date')->values();
    }
}
