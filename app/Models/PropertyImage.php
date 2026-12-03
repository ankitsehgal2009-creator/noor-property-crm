<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyImage extends Model
{
    protected $fillable = ['property_id', 'original_path', 'path', 'thumb_path', 'alt', 'sort'];

    public function property() { return $this->belongsTo(Property::class); }
    public function url(): string { return asset('storage/'.$this->path); }
    public function thumbUrl(): string { return asset('storage/'.($this->thumb_path ?: $this->path)); }
}
