# 🎰 iGaming Promo Code & Bonus Management System

Тестове завдання на позицію AI-Assisted Developer (Laravel 12 + Vue.js 3).

## 🚀 Функціонал
* **POST /api/promo/claim** — Активація промокоду з перевіркою терміну дії, повторного використання та захистом від Race Conditions (`lockForUpdate`).
* **GET /api/promo/history** — Історія з пагінацією та фільтрацією за статусом (`claimed`, `revoked`).
* **PATCH /api/promo/{id}/revoke** — Скасування бонусу та списання коштів з балансу гравця.

---

## 📸 Демонстрація роботи

### 1. Початковий стан
![Initial](./screenshots/1_initial.png)

### 2. Успішна активація промокодів (WELCOME100, BONUS500)
![Success](./screenshots/2_claim_success.png)

### 3. Обробка помилки (Прострочений промокод EXPIRED20)
![Expired Error](./screenshots/3_expired_error.png)

### 4. Скасування бонусу (Revoke) та списання балансу
![Revoke](./screenshots/4_revoke_success.png)

---

## 📄 Документація до завдання
* 📄 [Текстове рев'ю коду (CODE_REVIEW.md)](./CODE_REVIEW.md)
* 📄 [Лог промптів та ітерацій (PROMPTS_LOG.md)](./PROMPTS_LOG.md)

---

## ⚡ Інструкція з запуску
1. Клонувати репозиторій:
   ```bash
   git clone https://github.com/ostra17/promo-bonus-system.git
   cd promo-bonus

2. Встановити залежності:
    composer install

3. Виконати миграції та заповнити тестовими даними:
    php artisan migrate:fresh --seed --seeder=PromoSeeder

4. Запустити локальний сервер:
    php artisan serve

Відкрити у браузері: http://127.0.0.1:8000
