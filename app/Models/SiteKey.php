<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** API key for a broker's WordPress / Divi website (NOOR Property Connector). */
class SiteKey extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'site_url', 'prefix', 'key_hash', 'purge_secret', 'last_used_at', 'revoked_at'];

    protected $hidden = ['key_hash', 'purge_secret'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime', 'purge_secret' => 'encrypted'];
    }

    public static function issue(string $name, ?string $url = null): array
    {
        $plain = 'nsk_'.Str::random(40);
        $key = static::create(['name' => $name, 'site_url' => $url ? rtrim($url, '/') : null, 'prefix' => substr($plain, 0, 10),
            'key_hash' => hash('sha256', $plain), 'purge_secret' => Str::random(40)]);
        return [$key, $plain];
    }

    public static function findValid(?string $plain): ?self
    {
        if (! $plain || ! str_starts_with($plain, 'nsk_')) {
            return null;
        }
        return static::withoutGlobalScope('tenant')->with('tenant')->where('key_hash', hash('sha256', $plain))->whereNull('revoked_at')->first();
    }
}
