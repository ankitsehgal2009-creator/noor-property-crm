<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;

/** Loads the signed-in user across brokers; the broker is decided from the user afterwards. */
class UserProvider extends EloquentUserProvider
{
    protected function newModelQuery($model = null)
    {
        return parent::newModelQuery($model)->withoutGlobalScope('tenant');
    }
}
