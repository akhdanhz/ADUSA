<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TriageEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'report_id',
        'run_label',
        'run_number',
        'data_split',
        'model_name',
        'prompt_version',
        'shot_count',
        'gt_category',
        'gt_urgency',
        'gt_sentiment',
        'pred_category',
        'pred_urgency',
        'pred_sentiment',
        'is_valid_output',
        'raw_response',
        'latency_ms',
    ];

    protected $casts = [
        'run_number' => 'integer',
        'shot_count' => 'integer',
        'is_valid_output' => 'boolean',
        'raw_response' => 'array',
        'latency_ms' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
