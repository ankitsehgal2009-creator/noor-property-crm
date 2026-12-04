<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AutomationRun extends Model
{
    use BelongsToTenant;
    protected $fillable = ['rule_id', 'subject_type', 'subject_id', 'summary', 'status'];

    public function rule() { return $this->belongsTo(AutomationRule::class, 'rule_id'); }
}
