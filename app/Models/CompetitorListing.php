<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CompetitorListing extends Model
{
    use BelongsToTenant;
    protected $fillable = ['competitor', 'property_type', 'sector', 'area', 'area_unit', 'rate', 'source', 'note', 'seen_on'];

    protected function casts(): array { return ['seen_on' => 'date']; }
}
