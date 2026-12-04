<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    use BelongsToTenant;
    protected $fillable = ['lead_id', 'phone', 'direction', 'body', 'template', 'wa_message_id', 'status', 'error', 'user_id', 'campaign_id'];

    public function lead() { return $this->belongsTo(Lead::class); }
}
