<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkType extends Model
{
    public $timestamps = false;

    protected $table = 'work_types';

    protected $fillable = ['name', 'description', 'base_price', 'is_active'];

}
