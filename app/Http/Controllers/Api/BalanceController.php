<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
// 1. Подключаем наши Form Requests (для валидации)
use App\Http\Requests\Api\DepositRequest;
use App\Http\Requests\Api\WithdrawRequest;
use App\Http\Requests\Api\TransferRequest;
// 2. Подключаем наш Сервис (для бизнес-логики)
use App\Services\BalanceService;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class BalanceController extends Controller
{
    /**
     * Внедряем (Inject) наш BalanceService в контроллер
     * через конструктор. Laravel сделает это автоматически.
     */
    public function __construct(protected BalanceService $balanceService)
    {
    }

    /**
     * 4. Получение баланса
     * GET /api/v1/balance/{user}
     */
    public function getBalance(User $user): JsonResponse
    {
        // $user сюда попадает через Route-Model Binding (см. роуты)
        // Если User не будет найден, Laravel сам вернет 404 (благодаря Шагу 5)
        
        $balance = $this->balanceService->getBalance($user->id);
        
        return response()->json([
            'user_id' => $user->id,
            'balance' => $balance,
        ], 200); // 200 OK
    }

    /**
     * 1. Пополнение (Начисление)
     * POST /api/v1/deposit
     */
    public function deposit(DepositRequest $request): JsonResponse
    {
        // Валидация уже прошла АВТОМАТИЧЕСКИ благодаря DepositRequest
        $data = $request->validated();
        
        $balance = $this->balanceService->deposit(
            $data['user_id'], 
            (float) $data['amount'], 
            $data['comment'] ?? null
        );

        return response()->json([
            'message' => 'Баланс успешно пополнен.',
            'new_balance' => $balance->balance,
        ], 200); // 200 OK
    }

    /**
     * 2. Списание
     * POST /api/v1/withdraw
     */
    public function withdraw(WithdrawRequest $request): JsonResponse
    {
        $data = $request->validated();
        
        $balance = $this->balanceService->withdraw(
            $data['user_id'], 
            (float) $data['amount'], 
            $data['comment'] ?? null
        );

        // Ошибка 409 (недостаточно средств) будет брошена
        // сервисом и обработана (Шаг 5) автоматически.

        return response()->json([
            'message' => 'Средства успешно списаны.',
            'new_balance' => $balance->balance,
        ], 200); // 200 OK
    }

    /**
     * 3. Перевод
     * POST /api/v1/transfer
     */
    public function transfer(TransferRequest $request): JsonResponse
    {
        $data = $request->validated();

        $balance = $this->balanceService->transfer(
            $data['from_user_id'],
            $data['to_user_id'],
            (float) $data['amount'],
            $data['comment'] ?? null
        );

        return response()->json([
            'message' => 'Перевод успешно выполнен.',
            'sender_new_balance' => $balance->balance,
        ], 200); // 200 OK
    }
}