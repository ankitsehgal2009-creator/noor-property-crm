<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use BelongsToTenant;
    protected $fillable = ['channel', 'name', 'status', 'property_id', 'template_id', 'audience', 'creative', 'daily_budget', 'total_budget',
        'spend', 'reach', 'clicks', 'leads_count', 'sent', 'objective', 'meta_campaign_id', 'meta_adset_id', 'meta_ad_id', 'meta_form_id',
        'error', 'starts_at', 'ends_at', 'created_by', 'approved_by'];

    protected function casts(): array
    {
        return ['audience' => 'array', 'creative' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function property() { return $this->belongsTo(Property::class); }
    public function template() { return $this->belongsTo(WhatsappTemplate::class, 'template_id'); }

    public function costPerLead(): ?float
    {
        return $this->leads_count ? round((float) $this->spend / $this->leads_count, 2) : null;
    }
}
