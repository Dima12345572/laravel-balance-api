<?php

namespace App\Exceptions;

use Exception;

class InsufficientFundsException extends Exception
{
    // Устанавливаем сообщение по умолчанию для этого типа ошибки
    protected $message = 'Недостаточно средств на счете.';
}