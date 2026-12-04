<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ExtToken extends Model
{
    use BelongsToTenant;
    protected $fillable = ['tenant_id', 'user_id', 'kind', 'name', 'prefix', 'token_hash', 'last_used_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    /** Makes a token and returns [model, plain text]. The plain text is shown once and never stored. */
    public static function issue(User $user, string $kind, ?string $name): array
    {
        $plain = 'pcx_'.Str::random(40);
        $token = static::create(['tenant_id' => $user->tenant_id ?? \App\Support\Tenancy::id(), 'user_id' => $user->id, 'kind' => $kind, 'name' => $name ? Str::limit($name, 110, '') : null,
            'prefix' => substr($plain, 0, 10), 'token_hash' => hash('sha256', $plain)]);
        return [$token, $plain];
    }

    public static function findValid(?string $plain): ?self
    {
        if (! $plain || ! str_starts_with($plain, 'pcx_')) {
            return null;
        }
        $t = static::withoutGlobalScope('tenant')->where('token_hash', hash('sha256', $plain))->whereNull('revoked_at')->first();
        $u = $t ? User::withoutGlobalScope('tenant')->find($t->user_id) : null;
        if (! $u || ! $u->active || ! $u->canCapture()) {
            return null;
        }
        $t->setRelation('user', $u);
        return $t;
    }
}
