<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestWork extends Model
{
    public $timestamps = false;

    protected $table = 'request_works';

    protected $casts = ['approved_at' => 'datetime'];

    protected $fillable = ['request_id', 'work_type_id', 'description', 'quantity', 'unit_price', 'total_price', 'approval_status', 'approved_at'];

    public function workType(): BelongsTo { return $this->belongsTo(WorkType::class); }
}
