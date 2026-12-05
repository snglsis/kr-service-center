<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Diagnosis extends Model
{
    public $timestamps = false;

    protected $table = 'diagnoses';

    protected $casts = ['diagnosed_at' => 'datetime'];

    protected $fillable = ['request_id', 'executor_id', 'description', 'recommendation', 'diagnosed_at'];

    public function executor(): BelongsTo { return $this->belongsTo(User::class, 'executor_id'); }
}
