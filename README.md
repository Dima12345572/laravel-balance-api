# Тестовое приложение "Баланс Пользователей" (Laravel / PostgreSQL / Docker)

Это приложение реализует простой HTTP API для управления балансами пользователей: пополнение, списание и переводы.

## 🚀 Стек

* **PHP 8.2+** (Laravel 11+)
* **PostgreSQL 15**
* **Nginx**
* **Docker** (Docker Compose)

## 📋 API Эндпоинты

Все эндпоинты работают по префиксу `/api/v1`.

### 1. Получение баланса
`GET /api/v1/balance/{user_id}`

**Успешный ответ (200 OK):**
```json
{
  "user_id": 1,
  "balance": 350.00
}
```

### 2. Пополнение средств (Начисление)
`POST /api/v1/deposit`

**Запрос:**
```json
{
  "user_id": 1,
  "amount": 500.00,
  "comment": "Пополнение через карту"
}
```
**Успешный ответ (200 OK):**
```json
{
  "message": "Баланс успешно пополнен.",
  "new_balance": 500.00
}
```

### 3. Списание средств
`POST /api/v1/withdraw`

**Запрос:**
```json
{
  "user_id": 1,
  "amount": 200.00,
  "comment": "Покупка подписки"
}
```
**Успешный ответ (200 OK):**
```json
{
  "message": "Средства успешно списаны.",
  "new_balance": 300.00
}
```

### 4. Перевод между пользователями
`POST /api/v1/transfer`

**Запрос:**
```json
{
  "from_user_id": 1,
  "to_user_id": 2,
  "amount": 150.00,
  "comment": "Перевод другу"
}
```
**Успешный ответ (200 OK):**
```json
{
  "message": "Перевод успешно выполнен.",
  "sender_new_balance": 150.00
}
```

---

## 🚦 Обработка Ошибок

* `404 Not Found`: Пользователь (`user_id`) или эндпоинт не найден.
* `409 Conflict`: Недостаточно средств на счете (`InsufficientFundsException`).
* `422 Unprocessable Entity`: Ошибки валидации (например, отрицательная сумма, `user_id` не существует, перевод самому себе).

**Пример ошибки 409 (Недостаточно средств):**
```json
{
  "error": "Недостаточно средств на счете."
}
```

---

## 🏁 Локальный запуск (Docker)

### 1. Клонирование репозитория
```bash
git clone [URL_ВАШЕГО_РЕПОЗИТОРИЯ]
cd [НАЗВАНИЕ_ПАПКИ]
```

### 2. Конфигурация
Скопируйте файл окружения.
```bash
cp .env.example .env
```
*(Windows: `copy .env.example .env`)*

**Важно:** Убедитесь, что в `.env` файле раскомментированы и настроены переменные для `pgsql`, а `DB_HOST` установлен на `db`.

```env
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 3. Сборка и запуск контейнеров
```bash
docker-compose up -d --build
```
Проект будет доступен по адресу `http://localhost:8000`.
База данных будет доступна снаружи по `localhost:54321`.

### 4. Установка ключа и миграции
```bash
# Установить ключ приложения
docker-compose exec app php artisan key:generate

# Выполнить миграции (создать таблицы)
docker-compose exec app php artisan migrate
```

### 5. (Опционально) Создание тестовых пользователей
```bash
# Зайти в tinker
docker-compose exec app php artisan tinker

# Выполнить в tinker:
>>> \App\Models\User::factory(2)->create();
>>> exit
```

### 6. Запуск тестов
Для проверки работоспособности выполните тесты:
```bash
docker-compose exec app php artisan test
```