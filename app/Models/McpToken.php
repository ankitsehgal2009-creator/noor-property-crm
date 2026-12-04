<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class McpToken extends Model
{
    use BelongsToTenant;
    protected $fillable = ['name', 'token_hash', 'prefix', 'user_id', 'can_write', 'can_see_contacts', 'expires_at', 'last_used_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['can_write' => 'boolean', 'can_see_contacts' => 'boolean', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    public function isValid(): bool
    {
        return ! $this->revoked_at && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
