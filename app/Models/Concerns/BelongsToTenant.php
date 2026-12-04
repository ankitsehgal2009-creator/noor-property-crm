<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;

/** Every query sees only the current broker's rows, and new rows get the current broker's id. */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $q) {
            if (($id = Tenancy::id()) !== null) {
                $q->where($q->getModel()->getTable().'.tenant_id', $id);
            }
        });
        static::creating(function ($model) {
            if (empty($model->tenant_id) && ($id = Tenancy::id()) !== null) {
                $model->tenant_id = $id;
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
