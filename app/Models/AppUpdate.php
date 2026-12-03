<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppUpdate extends Model
{
    protected $fillable = ['from_version', 'to_version', 'status', 'backup_path', 'log', 'user_id'];
}
