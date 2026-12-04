<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToTenant;
    protected $fillable = ['deal_id', 'label', 'amount', 'due_date', 'paid_date', 'mode', 'reference', 'reminder_sent'];

    protected function casts(): array { return ['due_date' => 'date', 'paid_date' => 'date', 'reminder_sent' => 'boolean']; }

    public function deal() { return $this->belongsTo(Deal::class); }
}
