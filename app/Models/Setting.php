<?php

namespace App\Models;

use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value settings. Rows with tenant_id = null are platform settings (set by the super admin) and act as defaults
 * for every broker; a broker's own row wins. Keys starting with "platform_" never reach brokers. Secrets are encrypted.
 */
class Setting extends Model
{
    protected $fillable = ['tenant_id', 'key', 'value', 'encrypted'];

    public const SECRET_KEYS = [
        'claude_api_key', 'openai_api_key', 'gemini_api_key',
        'wa_access_token', 'wa_app_secret', 'meta_access_token', 'meta_app_secret',
        'smtp_password', 'update_token', 'engage_api_key', 'meta_page_token',
        'platform_razorpay_secret', 'platform_razorpay_webhook_secret', 'platform_smtp_password',
    ];

    private static array $memo = [];

    public static function flushMemo(): void
    {
        self::$memo = [];
    }

    private static function loadRows(?int $tenantId): array
    {
        $slot = $tenantId ?? 'platform';
        if (array_key_exists($slot, self::$memo)) {
            return self::$memo[$slot];
        }
        return self::$memo[$slot] = Cache::rememberForever('settings.'.$slot, function () use ($tenantId) {
            if (! Schema::hasTable('settings')) {
                return [];
            }
            $out = [];
            $rows = static::query()->when($tenantId === null, fn ($q) => $q->whereNull('tenant_id'), fn ($q) => $q->where('tenant_id', $tenantId))->get();
            foreach ($rows as $row) {
                $value = $row->value;
                if ($row->encrypted && $value !== null) {
                    try { $value = Crypt::decryptString($value); } catch (\Throwable) { $value = null; }
                }
                $decoded = json_decode((string) $value, true);
                $out[$row->key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
            }
            return $out;
        });
    }

    /** Settings for the current broker, with platform defaults filled in. */
    public static function all_cached(): array
    {
        $platform = array_filter(static::loadRows(null), fn ($k) => ! str_starts_with($k, 'platform_'), ARRAY_FILTER_USE_KEY);
        $tid = Tenancy::id();
        if ($tid === null) {
            return $platform;
        }
        return array_merge($platform, array_filter(static::loadRows($tid), fn ($v) => $v !== null && $v !== ''));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (str_starts_with($key, 'platform_')) {
            return static::platform($key, $default);
        }
        $all = static::all_cached();
        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
    }

    /** The broker's own value only (no platform default), e.g. to show in a form. */
    public static function own(string $key, mixed $default = null): mixed
    {
        $tid = Tenancy::id();
        $v = $tid === null ? (static::loadRows(null)[$key] ?? null) : (static::loadRows($tid)[$key] ?? null);
        return $v === null || $v === '' ? $default : $v;
    }

    public static function platform(string $key, mixed $default = null): mixed
    {
        $v = static::loadRows(null)[$key] ?? null;
        return $v === null || $v === '' ? $default : $v;
    }

    /** Writes for the current broker, or platform level when no broker is selected (or the key starts with platform_). */
    public static function put(string $key, mixed $value): void
    {
        static::write(str_starts_with($key, 'platform_') ? null : Tenancy::id(), $key, $value);
    }

    public static function putPlatform(string $key, mixed $value): void
    {
        static::write(null, $key, $value);
    }

    public static function putMany(array $values): void
    {
        foreach ($values as $k => $v) {
            static::put($k, $v);
        }
    }

    private static function write(?int $tenantId, string $key, mixed $value): void
    {
        $encrypted = in_array($key, static::SECRET_KEYS, true);
        $stored = json_encode($value, JSON_UNESCAPED_UNICODE);
        if ($encrypted && $value !== null && $value !== '') {
            $stored = Crypt::encryptString($stored);
        }
        static::query()->updateOrCreate(['tenant_id' => $tenantId, 'key' => $key], ['value' => $stored, 'encrypted' => $encrypted]);
        Cache::forget('settings.'.($tenantId ?? 'platform'));
        unset(self::$memo[$tenantId ?? 'platform']);
    }
}
