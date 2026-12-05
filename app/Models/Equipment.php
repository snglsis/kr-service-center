<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';
    protected $fillable = ['client_id', 'type', 'brand', 'model', 'serial_number', 'notes'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function title(): string
    {
        return trim("{$this->type} {$this->brand} {$this->model}");
    }
}
