<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ShareLink extends Model
{
    use BelongsToTenant;
    protected $fillable = ['token', 'lead_id', 'client_name', 'property_ids', 'created_by', 'views', 'last_viewed_at', 'expires_at'];

    protected function casts(): array { return ['property_ids' => 'array', 'last_viewed_at' => 'datetime', 'expires_at' => 'datetime']; }

    protected static function booted(): void
    {
        static::creating(fn (ShareLink $s) => $s->token ??= Str::slug($s->client_name).'-'.Str::lower(Str::random(8)));
    }

    public function lead() { return $this->belongsTo(Lead::class); }
    public function properties() { return Property::query()->whereIn('id', $this->property_ids ?? [])->with('images'); }
    public function url(): string { return route('public.share', $this->token); }
}
