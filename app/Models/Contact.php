<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use BelongsToTenant;
    protected $fillable = ['type', 'name', 'phone', 'alt_phone', 'email', 'firm', 'commission_pct', 'notes'];

    public function properties() { return $this->hasMany(Property::class); }
}
