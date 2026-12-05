<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExecutionResult extends Model
{
    public $timestamps = false;

    protected $table = 'execution_results';

    protected $casts = ['performed_at' => 'datetime'];

    protected $fillable = ['request_id', 'executor_id', 'result_description', 'performed_at', 'notes'];

    public function executor(): BelongsTo { return $this->belongsTo(User::class, 'executor_id'); }
}
