<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutomationRun extends Model
{
    protected $fillable = ['rule_id', 'subject_type', 'subject_id', 'summary', 'status'];

    public function rule() { return $this->belongsTo(AutomationRule::class, 'rule_id'); }
}
