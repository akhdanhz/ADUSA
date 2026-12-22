<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class DeveloperModeService
{
    private const FLAG_FILE = 'app/developer_mode.json';
    private const DEBUG_CACHE_PREFIX = 'dev_ai_debug_report_';

    public static function isEnabled(): bool
    {
        $path = storage_path(self::FLAG_FILE);
        if (!File::exists($path)) {
            return false;
        }

        $data = json_decode((string) File::get($path), true);
        return (bool) ($data['enabled'] ?? false);
    }

    public static function setEnabled(bool $enabled): void
    {
        $path = storage_path(self::FLAG_FILE);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode([
            'enabled' => $enabled,
            'updated_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT));
    }

    public static function recordAiDebug(int $reportId, array $info): void
    {
        $payload = array_merge($info, [
            'updated_at' => now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB',
        ]);

        Cache::put(self::DEBUG_CACHE_PREFIX . $reportId, $payload, now()->addDays(7));
    }

    public static function getAiDebug(int $reportId): ?array
    {
        $data = Cache::get(self::DEBUG_CACHE_PREFIX . $reportId);
        return is_array($data) ? $data : null;
    }
}
