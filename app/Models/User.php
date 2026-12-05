<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const CLIENT = 'client';
    public const RECEPTIONIST = 'receptionist';
    public const EXECUTOR = 'executor';

    /** role і is_active навмисно відсутні: масове присвоєння ролі з форми заборонено. */
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isClient(): bool { return $this->role === self::CLIENT; }
    public function isReceptionist(): bool { return $this->role === self::RECEPTIONIST; }
    public function isExecutor(): bool { return $this->role === self::EXECUTOR; }

    public function roleLabel(): string
    {
        return ['client' => 'Клієнт', 'receptionist' => 'Приймальник', 'executor' => 'Виконавець'][$this->role] ?? $this->role;
    }
}
