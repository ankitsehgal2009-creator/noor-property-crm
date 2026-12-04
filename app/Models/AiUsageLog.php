<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AiUsageLog extends Model
{
    use BelongsToTenant;
    protected $fillable = ['user_id', 'feature', 'provider', 'model', 'input_tokens', 'output_tokens', 'cost_inr', 'success', 'error'];

    protected function casts(): array { return ['success' => 'boolean']; }

    public function user() { return $this->belongsTo(User::class); }
}
