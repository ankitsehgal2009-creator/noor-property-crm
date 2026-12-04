<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'tagline', 'price_monthly', 'price_yearly', 'trial_days', 'max_users', 'max_properties', 'max_leads', 'ai_tokens_monthly',
        'capture_monthly', 'features', 'white_label', 'custom_domain', 'is_public', 'active', 'sort'];

    protected function casts(): array
    {
        return ['features' => 'array', 'white_label' => 'boolean', 'custom_domain' => 'boolean', 'is_public' => 'boolean', 'active' => 'boolean',
            'price_monthly' => 'float', 'price_yearly' => 'float'];
    }

    public function tenants() { return $this->hasMany(Tenant::class); }

    public function price(string $cycle): float
    {
        return $cycle === 'yearly' ? $this->price_yearly : $this->price_monthly;
    }

    public function includes(string $feature): bool
    {
        return $this->features === null || in_array($feature, $this->features, true);
    }

    /** Limit name for use inside a sentence ("10 logins", "2,000,000 AI tokens a month"). */
    public static function limitText(string $key): string
    {
        $l = __(static::LIMITS[$key] ?? $key);
        return preg_match('/^\p{Lu}{2}/u', $l) ? $l : mb_strtolower($l);
    }

    public const LIMITS = ['max_users' => 'Logins', 'max_properties' => 'Properties', 'max_leads' => 'Leads', 'ai_tokens_monthly' => 'AI tokens a month',
        'capture_monthly' => 'Captured listings a month'];
}
