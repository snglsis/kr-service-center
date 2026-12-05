<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assignment extends Model
{
    public $timestamps = false;

    protected $table = 'assignments';

    protected $casts = ['assigned_at' => 'datetime', 'completed_at' => 'datetime'];

    protected $fillable = ['request_id', 'executor_id', 'assigned_by', 'assigned_at', 'completed_at', 'status', 'active_request_id'];

    public function executor(): BelongsTo { return $this->belongsTo(User::class, 'executor_id'); }
    public function assigner(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
}
