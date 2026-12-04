<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LeadActivity extends Model
{
    use BelongsToTenant;
    protected $fillable = ['lead_id', 'user_id', 'type', 'outcome', 'body'];

    public function lead() { return $this->belongsTo(Lead::class); }
    public function user() { return $this->belongsTo(User::class); }
}
