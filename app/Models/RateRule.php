<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class RateRule extends Model
{
    use BelongsToTenant;
    protected $fillable = ['kind', 'area_name', 'property_type', 'buyer_category', 'value', 'unit', 'fixed_fee', 'effective_from', 'note'];

    protected function casts(): array { return ['effective_from' => 'date']; }
}
