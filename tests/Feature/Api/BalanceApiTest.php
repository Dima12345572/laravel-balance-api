<?php

namespace Tests\Feature\Api;

// RefreshDatabase автоматически запускает миграции в :memory: БД перед каждым тестом
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Balance;

class BalanceApiTest extends TestCase
{
    use RefreshDatabase; // <-- Включаем очистку и миграцию БД
	
	

    protected User $user1;
    protected User $user2;

    /**
     * Этот метод запускается перед КАЖДЫМ тестом.
     * Мы создаем двух пользователей, чтобы с ними работать.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
		$this->artisan('migrate');
		
        // Создаем пользователей в :memory: БД
        $this->user1 = User::factory()->create();
        $this->user2 = User::factory()->create();
    }

    // --- Тесты ---

    public function test_1_get_balance_for_new_user_returns_zero(): void
    {
        $response = $this->getJson("/api/v1/balance/{$this->user1->id}");

        $response
            ->assertStatus(200) // Ожидаем HTTP 200 OK
            ->assertJson([      // Ожидаем точный JSON-ответ
                'user_id' => $this->user1->id,
                'balance' => 0.00
            ]);
    }

    public function test_2_deposit_creates_balance_and_transaction(): void
    {
        $response = $this->postJson('/api/v1/deposit', [
            'user_id' => $this->user1->id,
            'amount' => 100.50,
            'comment' => 'Test deposit',
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonPath('new_balance', 100.50); // Проверяем, что ответ правильный

        // Проверяем, что в БД (in-memory) появились правильные записи
        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'balance' => 100.50,
        ]);
        
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user1->id,
            'type' => 'deposit',
            'amount' => 100.50,
        ]);
    }

    public function test_3_withdraw_fails_with_insufficient_funds_409(): void
    {
        // Сначала дадим пользователю 50
        Balance::factory()->create(['user_id' => $this->user1->id, 'balance' => 50.00]);

        // Пытаемся снять 100
        $response = $this->postJson('/api/v1/withdraw', [
            'user_id' => $this->user1->id,
            'amount' => 100.00,
        ]);

        // Проверяем, что поймали ошибку 409 (которую настроили в Шаге 5)
        $response
            ->assertStatus(409)
            ->assertJson(['error' => 'Недостаточно средств на счете.']);

        // Убеждаемся, что баланс не изменился (транзакция откатилась)
        $this->assertDatabaseHas('balances', [
            'user_id' => $this->user1->id,
            'balance' => 50.00,
        ]);
    }

    public function test_4_transfer_works_correctly(): void
    {
        // Даем user1 200
        Balance::factory()->create(['user_id' => $this->user1->id, 'balance' => 200.00]);

        // Переводим 150 от user1 к user2
        $response = $this->postJson('/api/v1/transfer', [
            'from_user_id' => $this->user1->id,
            'to_user_id' => $this->user2->id,
            'amount' => 150.00,
        ]);

        $response
			->assertStatus(200)
			->assertJson([ // assertJson использует нестрогое сравнение (==)
				'sender_new_balance' => 50.00]); // Баланс отправителя

        // Проверяем балансы обоих
        $this->assertDatabaseHas('balances', ['user_id' => $this->user1->id, 'balance' => 50.00]);
        $this->assertDatabaseHas('balances', ['user_id' => $this->user2->id, 'balance' => 150.00]);
        
        // Проверяем обе транзакции
        $this->assertDatabaseHas('transactions', ['user_id' => $this->user1->id, 'type' => 'transfer_out']);
        $this->assertDatabaseHas('transactions', ['user_id' => $this->user2->id, 'type' => 'transfer_in']);
    }
    
    public function test_5_validation_fails_for_self_transfer_422(): void
    {
        $response = $this->postJson('/api/v1/transfer', [
            'from_user_id' => $this->user1->id,
            'to_user_id' => $this->user1->id, // <-- Перевод самому себе
            'amount' => 10.00,
        ]);

        // Проверяем, что поймали ошибку 422 (из Шага 7)
        $response
            ->assertStatus(422)
            ->assertJsonPath('errors.to_user_id.0', 'Нельзя перевести средства самому себе.');
    }
    
    public function test_6_get_balance_fails_for_nonexistent_user_404(): void
    {
        // Пытаемся получить баланс несуществующего юзера 9999
        $response = $this->getJson("/api/v1/balance/99999");
        
        // Проверяем, что поймали ошибку 404 (из Шага 5)
        $response
            ->assertStatus(404)
            ->assertJson(['error' => 'Ресурс не найден.']);
    }
}
