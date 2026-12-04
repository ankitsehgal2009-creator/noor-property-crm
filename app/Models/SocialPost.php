<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SocialPost extends Model
{
    use BelongsToTenant;
    protected $fillable = ['property_id', 'template', 'language', 'caption', 'image_path', 'story_path', 'channels', 'scheduled_at', 'status', 'result', 'created_by', 'approved_by'];

    protected function casts(): array { return ['channels' => 'array', 'result' => 'array', 'scheduled_at' => 'datetime']; }

    public function property() { return $this->belongsTo(Property::class); }
}
