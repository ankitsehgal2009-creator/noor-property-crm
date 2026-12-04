<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PropertyPriceHistory extends Model
{
    use BelongsToTenant;
    protected $table = 'property_price_history';
    protected $fillable = ['property_id', 'rate', 'total_price'];
}
