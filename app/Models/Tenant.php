<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'institution_code',
        'join_code',
        'phone',
        'address',
        'province',
        'city',
        'logo',
        'website',
        'settings',
        'allow_benchmarking',
    ];

    protected $casts = [
        'settings' => 'array',
        'allow_benchmarking' => 'boolean',
    ];

    /**
     * Bootstrap the model and its traits.
     */
    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            if (empty($tenant->join_code)) {
                $tenant->join_code = static::generateUniqueJoinCode();
            }
        });
    }

    /**
     * Generate a unique join code.
     */
    public static function generateUniqueJoinCode(): string
    {
        do {
            // Generate 6 character random string (uppercase letters and numbers)
            $code = strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6));
        } while (static::where('join_code', $code)->exists());

        return $code;
    }

    /**
     * Get all users belonging to this tenant.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get staff handlers of this tenant.
     */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'staff_tenant');
    }

    /**
     * Get students of this tenant.
     */
    public function students(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'mahasiswa');
    }

    /**
     * Check if tenant is suspended.
     */
    public function isSuspended(): bool
    {
        return !empty($this->settings['suspended_at']);
    }

    /**
     * Get the theme settings.
     */
    public function getTheme(): array
    {
        return $this->settings['theme'] ?? [
            'primary_color' => '#22c55e',
            'secondary_color' => '#3b82f6',
        ];
    }
}
