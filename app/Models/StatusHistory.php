<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'request_status_history';

    protected $casts = ['changed_at' => 'datetime'];

    protected $fillable = ['request_id', 'old_status', 'new_status', 'changed_by', 'changed_at', 'comment'];

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
