<?php

namespace App\Services;

// Подключаем все, что нам нужно
use App\Exceptions\InsufficientFundsException;
use App\Models\User;
use App\Models\Balance;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class BalanceService
{
    /**
     * Хелпер для поиска пользователя.
     * Автоматически вернет 404, если пользователь не найден.
     */
    private function findUser(int $userId): User
    {
        try {
            return User::findOrFail($userId);
        } catch (ModelNotFoundException $e) {
            // Перебрасываем исключение, которое наш Handler (из Шага 5) 
            // поймает и превратит в 404 JSON-ответ.
            throw new ModelNotFoundException("Пользователь с ID $userId не найден.", 404, $e);
        }
    }

    /**
     * 1. Пополнение баланса (Начисление).
     * (Выполняет требование "создать баланс при первом пополнении")
     */
    public function deposit(int $userId, float $amount, ?string $comment): Balance
    {
        $user = $this->findUser($userId);

        // Вся операция - одна атомарная транзакция
        return DB::transaction(function () use ($user, $amount, $comment) {
            
            // 1. Находим или создаем баланс.
            // firstOrCreate - атомарная операция (попытка найти, и если нет - создать)
            $balance = Balance::firstOrCreate(
                ['user_id' => $user->id], // Поиск по user_id
                ['balance' => 0]          // Значения, если создаем
            );

            
			$query = Balance::where('user_id', $user->id);
			if (DB::connection()->getDriverName() !== 'sqlite') {
			$query->lockForUpdate();
			}
			$balance = $query->first();

            // 3. Увеличиваем баланс
            $balance->balance += $amount;
            $balance->save();

            // 4. Логируем транзакцию
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'deposit', // Статус
                'amount' => $amount,
                'comment' => $comment,
            ]);

            return $balance;
        });
    }

    /**
     * 2. Списание средств.
     * (Выполняет требование "баланс не может быть отрицательным")
     */
    public function withdraw(int $userId, float $amount, ?string $comment): Balance
    {
        $user = $this->findUser($userId);

        return DB::transaction(function () use ($user, $amount, $comment) {
            
            // 1. Находим баланс И СРАЗУ БЛОКИРУЕМ его
            $query = Balance::where('user_id', $user->id);
			if (DB::connection()->getDriverName() !== 'sqlite') {
			$query->lockForUpdate();
			}
			$balance = $query->first();

            // 2. Проверка на наличие средств (требование ТЗ)
            if (!$balance || $balance->balance < $amount) {
                // Кидаем наше кастомное исключение (Handler из Шага 5 поймает)
                throw new InsufficientFundsException();
            }

            // 3. Уменьшаем баланс
            $balance->balance -= $amount;
            $balance->save();

            // 4. Логируем транзакцию
            Transaction::create([
                'user_id' => $user->id,
                'type' => 'withdraw', // Статус
                'amount' => $amount,
                'comment' => $comment,
            ]);

            return $balance;
        });
    }

    /**
     * 3. Перевод между пользователями.
     */
    public function transfer(int $fromUserId, int $toUserId, float $amount, ?string $comment): Balance
    {
        $fromUser = $this->findUser($fromUserId);
        $toUser = $this->findUser($toUserId);
        
        return DB::transaction(function () use ($fromUser, $toUser, $amount, $comment) {
            
            // 1. Защита от Deadlock (взаимной блокировки).
            // Мы всегда блокируем балансы в одном и том же порядке (по ID),
            // чтобы запрос 1 (User 1 -> 2) и запрос 2 (User 2 -> 1) 
            // не заблокировали друг друга.
            $usersToLock = [$fromUser->id, $toUser->id];
            sort($usersToLock);

            // 2. Блокируем ОБА баланса
            $query1 = Balance::where('user_id', $usersToLock[0]);
			$query2 = Balance::where('user_id', $usersToLock[1]);

			if (DB::connection()->getDriverName() !== 'sqlite') {
			$query1->lockForUpdate();
			$query2->lockForUpdate();
			}

			$balance1 = $query1->first();
			$balance2 = $query2->first();

            // 3. Определяем, кто есть кто (т.к. мы блокировали по ID)
            $fromBalance = ($balance1 && $balance1->user_id == $fromUser->id) ? $balance1 : $balance2;
            $toBalance = ($balance1 && $balance1->user_id == $toUser->id) ? $balance1 : $balance2;
            
            // 4. Проверяем баланс отправителя
            if (!$fromBalance || $fromBalance->balance < $amount) {
                throw new InsufficientFundsException('Недостаточно средств для перевода.');
            }

            // 5. Находим или создаем баланс получателя (как в deposit)
            if (!$toBalance) {
                $toBalance = Balance::firstOrCreate(
                    ['user_id' => $toUser->id],
                    ['balance' => 0]
                );
            }

            // 6. Выполняем операции
            $fromBalance->balance -= $amount;
            $toBalance->balance += $amount;
            
            $fromBalance->save();
            $toBalance->save();

            // 7. Логируем ДВЕ транзакции
            Transaction::create([ // 'transfer_out' для отправителя
                'user_id' => $fromUser->id,
                'type' => 'transfer_out',
                'amount' => $amount,
                'related_user_id' => $toUser->id, // Ссылка на получателя
                'comment' => $comment,
            ]);

            Transaction::create([ // 'transfer_in' для получателя
                'user_id' => $toUser->id,
                'type' => 'transfer_in',
                'amount' => $amount,
                'related_user_id' => $fromUser->id, // Ссылка на отправителя
                'comment' => $comment,
            ]);

            // Возвращаем обновленный баланс отправителя (как в ТЗ)
            return $fromBalance;
        });
    }

    /**
     * 4. Получение текущего баланса.
     */
    public function getBalance(int $userId): float
    {
        $user = $this->findUser($userId); // Обработает 404, если юзера нет
        
        // Получаем баланс через связь, которую мы настроили в Модели.
        $balance = $user->balance;

        // Если у юзера еще нет записи (не было пополнений), вернем 0.00
        return $balance ? (float) $balance->balance : 0.00;
    }
}