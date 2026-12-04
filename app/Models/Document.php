<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use BelongsToTenant;
    public const TYPES = ['brochure', 'kyc', 'title', 'agreement', 'receipt', 'noc', 'registry', 'possession', 'other'];
    public const STATUSES = ['not_started', 'pending', 'received', 'verified', 'needs_approval', 'approved', 'changes_requested', 'sent'];

    protected $fillable = ['deal_id', 'property_id', 'lead_id', 'type', 'name', 'path', 'version', 'status', 'uploaded_by', 'approved_by', 'approved_at', 'note'];

    protected function casts(): array { return ['approved_at' => 'datetime']; }

    public function deal() { return $this->belongsTo(Deal::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
