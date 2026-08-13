<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promocode extends Model
{
    protected $fillable = ['code', 'bonus_amount', 'expires_at', 'is_active'];

    /**
     * Автоматическое приведение типов
     */
    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function claims()
    {
        return $this->hasMany(PromoClaim::class);
    }
}