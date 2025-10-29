<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    /**
     * Поля, которые можно заполнять массово.
     */
    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'related_user_id',
        'comment',
    ];

    /**
     * Автоматически преобразовывать 'amount' в float.
     */
    protected $casts = [
        'amount' => 'float',
    ];

    /**
     * Описываем связь: эта Транзакция "принадлежит" одному Юзеру.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Описываем связь: у этой Транзакции (для переводов) есть 
     * связанный Юзер (получатель или отправитель).
     */
    public function relatedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'related_user_id');
    }
}