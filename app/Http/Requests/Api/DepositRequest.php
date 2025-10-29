<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class DepositRequest extends FormRequest
{
    /**
     * Определяет, авторизован ли пользователь для выполнения этого запроса.
     * Мы ставим true, так как у нас нет аутентификации.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Получает правила валидации, применяемые к запросу.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 'user_id' обязателен, целое число, И должен существовать в табл. 'users'
            'user_id' => 'required|integer|exists:users,id',
            
            // 'amount' обязателен, число, И должен быть больше 0.01
            'amount' => 'required|numeric|min:0.01', 
            
            'comment' => 'nullable|string|max:255',
        ];
    }
}