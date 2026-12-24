<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'username',
        'password',
        'role',
        'assigned_categories',
        'identity_number',
        'phone',
        'email_preferences',
        'avatar_path',
        'is_approved',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locked_until' => 'datetime',
            'email_preferences' => 'array',
            'assigned_categories' => 'array',
        ];
    }

    /**
     * Get default email preferences.
     */
    public static function defaultEmailPreferences(): array
    {
        return [
            'new_report' => true,
            'status_update' => true,
            'weekly_digest' => false,
            'comment_notification' => true,
        ];
    }

    /**
     * Get email preference value.
     */
    public function getEmailPreference(string $key): bool
    {
        $defaults = self::defaultEmailPreferences();
        $prefs = $this->email_preferences ?? [];
        return $prefs[$key] ?? ($defaults[$key] ?? false);
    }

    /**
     * Check if user wants to receive specific email type.
     */
    public function wantsEmail(string $type): bool
    {
        return $this->getEmailPreference($type);
    }

    /**
     * Get reports submitted by this user.
     */
    public function reports(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Get the tenant this user belongs to.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get categories assigned to this staff_tenant user (empty = all categories).
     *
     * @return array<int, string>
     */
    public function getAssignedCategories(): array
    {
        if ($this->role !== 'staff_tenant') {
            return [];
        }

        $categories = $this->assigned_categories;
        return is_array($categories) ? array_values(array_filter($categories)) : [];
    }

    /**
     * Check if user has category-level access (empty assigned_categories = all).
     */
    public function hasCategoryAccess(?string $category): bool
    {
        if ($this->role !== 'staff_tenant') {
            return true;
        }

        $assigned = $this->getAssignedCategories();
        if ($assigned === []) {
            return true;
        }

        return $category !== null && in_array($category, $assigned, true);
    }

    /**
     * Check if user can access a specific report (by category or direct assignment).
     */
    public function canAccessReport(Report $report): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->tenant_id !== $report->tenant_id) {
            return false;
        }

        if ($this->isMahasiswa()) {
            return $this->id === $report->user_id;
        }

        if ($this->role === 'staff_tenant') {
            if ((int) $report->assigned_to === (int) $this->id) {
                return true;
            }

            return $this->hasCategoryAccess($report->category);
        }

        return true;
    }

    /**
     * Check if user has a specific role.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Check if user has any of the given roles.
     */
    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles);
    }

    /**
     * Check if user is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Check if user is a tenant admin.
     */
    public function isAdminTenant(): bool
    {
        return $this->role === 'admin_tenant';
    }

    /**
     * Check if user is a tenant staff (pengelola aduan institusi).
     */
    public function isStaffTenant(): bool
    {
        return $this->role === 'staff_tenant';
    }

    /**
     * Check if user is a student.
     */
    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    /**
     * Check if account is currently locked.
     */
    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    /**
     * Increment failed login attempts.
     */
    public function incrementFailedAttempts(): void
    {
        $this->failed_login_attempts++;
        
        // Lock account after 5 failed attempts
        if ($this->failed_login_attempts >= 5) {
            $this->locked_until = now()->addMinutes(15);
        }
        
        $this->save();
    }

    /**
     * Reset failed login attempts on successful login.
     */
    public function resetFailedAttempts(): void
    {
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        $this->save();
    }

    /**
     * Get role display name in Indonesian.
     */
    public function getRoleDisplayName(): string
    {
        return match($this->role) {
            'super_admin' => 'Super Admin',
            'admin_tenant' => 'Admin Perguruan Tinggi',
            'staff_tenant' => 'Pengelola Aduan Institusi',
            'mahasiswa' => 'Mahasiswa',
            default => 'Unknown',
        };
    }

    /**
     * Get reports where this user is an accused.
     */
    public function reportsAsAccused(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'report_accused', 'accused_user_id', 'report_id')
            ->withTimestamps();
    }

    /**
     * Get the total index (sum of all indexes).
     */
    public function getTotalIndexAttribute(): int
    {
        return $this->positive_index + $this->neutral_index + $this->negative_index;
    }

    /**
     * Get index summary as formatted string.
     */
    public function getIndexSummaryAttribute(): string
    {
        return sprintf('+%d / %d / -%d', 
            $this->positive_index, 
            $this->neutral_index, 
            $this->negative_index
        );
    }

    /**
     * Get number of times this user has been accused.
     */
    public function getAccusedCountAttribute(): int
    {
        return $this->reportsAsAccused()->count();
    }

    /**
     * Get avatar URL or default UI Avatar.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar_path && Storage::disk('public')->exists($this->avatar_path)) {
            return Storage::url($this->avatar_path);
        }

        $name = urlencode($this->name);
        return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF";
    }
}

