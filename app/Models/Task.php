<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use BelongsToTenant;
    protected $fillable = ['kind', 'title', 'notes', 'lead_id', 'property_id', 'deal_id', 'assigned_to', 'due_at', 'done_at', 'priority', 'notified', 'created_by'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'done_at' => 'datetime', 'notified' => 'boolean'];
    }

    public function lead() { return $this->belongsTo(Lead::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }

    public function scopePending($q) { return $q->whereNull('done_at'); }
    public function scopeVisibleTo($q, User $u) { return $u->isOwner() ? $q : $q->where('assigned_to', $u->id); }

    public function isOverdue(): bool { return ! $this->done_at && $this->due_at && $this->due_at->isPast(); }
}
