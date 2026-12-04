<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    use BelongsToTenant;
    protected $fillable = ['lead_id', 'property_id', 'staff_id', 'scheduled_at', 'status', 'feedback', 'rating', 'reminder_sent'];

    protected function casts(): array { return ['scheduled_at' => 'datetime', 'reminder_sent' => 'boolean']; }

    public function lead() { return $this->belongsTo(Lead::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function staff() { return $this->belongsTo(User::class, 'staff_id'); }
}
