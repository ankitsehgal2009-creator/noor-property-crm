<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Every Admin-portal setting lives here. Secrets (API keys, tokens) are encrypted at rest.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value', 'encrypted'];

    public const SECRET_KEYS = [
        'claude_api_key', 'openai_api_key', 'gemini_api_key',
        'wa_access_token', 'wa_app_secret', 'meta_access_token', 'meta_app_secret',
        'smtp_password', 'update_token', 'engage_api_key', 'meta_page_token',
    ];

    public static function all_cached(): array
    {
        return Cache::rememberForever('settings.all', function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }
            $out = [];
            foreach (static::query()->get() as $row) {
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

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all_cached();
        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $encrypted = in_array($key, static::SECRET_KEYS, true);
        $stored = json_encode($value, JSON_UNESCAPED_UNICODE);
        if ($encrypted && $value !== null && $value !== '') {
            $stored = Crypt::encryptString($stored);
        }
        static::query()->updateOrCreate(['key' => $key], ['value' => $stored, 'encrypted' => $encrypted]);
        Cache::forget('settings.all');
    }

    public static function putMany(array $values): void
    {
        foreach ($values as $k => $v) {
            static::put($k, $v);
        }
    }
}
