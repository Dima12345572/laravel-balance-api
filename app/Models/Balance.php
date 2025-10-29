<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Balance extends Model
{
    use HasFactory;

    /**
     * Поля, которые можно заполнять массово (например, при создании).
     */
    protected $fillable = [
        'user_id',
        'balance',
    ];

    /**
     * Автоматически преобразовывать 'balance' из строки/числа БД в float.
     */
    protected $casts = [
        'balance' => 'float',
    ];

    /**
     * Описываем связь: этот Баланс "принадлежит" одному (BelongsTo) Юзеру.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}