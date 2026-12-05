<?php

namespace App\Models;

use App\Support\Status;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceRequest extends Model
{
    use HasFactory;

    protected $fillable = ['fault_description', 'priority'];

    protected $casts = ['version' => 'integer'];

    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
    public function equipment(): BelongsTo { return $this->belongsTo(Equipment::class); }
    public function diagnoses(): HasMany { return $this->hasMany(Diagnosis::class, 'request_id')->orderBy('diagnosed_at'); }
    public function works(): HasMany { return $this->hasMany(RequestWork::class, 'request_id'); }
    public function assignments(): HasMany { return $this->hasMany(Assignment::class, 'request_id'); }
    public function history(): HasMany { return $this->hasMany(StatusHistory::class, 'request_id')->orderBy('changed_at')->orderBy('id'); }
    public function executionResult(): HasOne { return $this->hasOne(ExecutionResult::class, 'request_id'); }

    /** Єдине активне призначення (active_request_id заповнений). */
    public function activeAssignment(): HasOne
    {
        return $this->hasOne(Assignment::class, 'request_id')->whereNotNull('active_request_id');
    }

    public function statusLabel(): string { return Status::label($this->status); }
    public function statusBadge(): string { return Status::BADGES[$this->status] ?? 'secondary'; }
}
