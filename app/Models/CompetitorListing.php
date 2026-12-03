<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitorListing extends Model
{
    protected $fillable = ['competitor', 'property_type', 'sector', 'area', 'area_unit', 'rate', 'source', 'note', 'seen_on'];

    protected function casts(): array { return ['seen_on' => 'date']; }
}
