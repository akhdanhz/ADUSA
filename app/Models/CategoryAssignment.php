<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'category',
        'assigned_user_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the tenant.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the assigned user.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Get auto-assignment for a category in a tenant.
     */
    public static function getAssignedUser(int $tenantId, string $category): ?User
    {
        $assignment = self::where('tenant_id', $tenantId)
            ->where('category', $category)
            ->where('is_active', true)
            ->first();

        return $assignment?->assignedUser;
    }

    /**
     * Set or update auto-assignment for a category.
     */
    public static function setAssignment(int $tenantId, string $category, ?int $userId): self
    {
        return self::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'category' => $category,
            ],
            [
                'assigned_user_id' => $userId,
                'is_active' => $userId !== null,
            ]
        );
    }
}
