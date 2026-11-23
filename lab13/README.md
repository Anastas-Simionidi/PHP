# Лабораторная работа №13. CRUD-приложение «Библиотека»

Веб-приложение на PHP 8.2+ без сторонних фреймворков, реализующее архитектуру с разделением ответственности: **Front Controller -> Router -> Controller -> Repository / View -> Response**.

**Вариант №1:** Библиотека (`Book`: `isbn`, `title`, `author`, `copies`) с обязательным фильтром по автору.

---

## Архитектура и структура проекта

```text
lab13-library/
├── composer.json              # Конфигурация проекта и PSR-4 автозагрузки (App\ => src/)
├── config/
│   └── routes.php             # Таблица маршрутов приложения
├── database/
│   └── schema.sql             # SQL-схема таблицы books
├── public/
│   └── index.php              # Единая точка входа (Front Controller)
├── src/
│   ├── Controller/
│   │   └── BookController.php # Обработка HTTP-сценариев CRUD
│   ├── Database/
│   │   └── ConnectionFactory.php # Фабрика PDO-подключения к MySQL
│   ├── Http/
│   │   └── Response.php       # Инкапсуляция HTTP-ответа (статус, заголовки, тело)
│   ├── Repository/
│   │   └── BookRepository.php # Работа с БД через подготовленные запросы (PDO)
│   ├── Routing/
│   │   ├── Route.php          # Описание отдельного маршрута и парсинг {id}
│   │   └── Router.php         # Диспетчеризация запросов (200, 404, 405)
│   ├── Support/
│   │   ├── Csrf.php           # Генерация и проверка CSRF-токенов
│   │   └── Flash.php          # Одноразовые flash-сообщения в сессии
│   ├── Validation/
│   │   └── BookValidator.php  # Валидация входных данных формы
│   └── View/
│       └── Renderer.php       # Рендеринг PHP-шаблонов через Output Buffering
├── templates/
│   ├── layout.php             # Общий HTML-каркас (навигация, flash, контент)
│   ├── errors/
│   │   ├── 403.php            # Страница ошибки CSRF
│   │   └── 404.php            # Страница «Не найдено»
│   └── books/
│       ├── index.php          # Список книг + форма фильтрации по автору
│       ├── show.php           # Карточка книги + форма удаления
│       └── form.php           # Общий partial формы для создания и редактирования
└── tests/
    └── run.php                # Набор из 12 автоматических тестов
```

---

## Таблица маршрутов

| Действие | Метод | URI | Обработчик | Успех | Ошибка |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Список книг и фильтр | `GET` | `/books` | `BookController::index()` | `200` + `index` | `500` |
| Форма добавления | `GET` | `/books/create` | `BookController::create()` | `200` + `form` | — |
| Сохранение новой книги | `POST` | `/books` | `BookController::store()` | `303` redirect | `403` / `422` |
| Карточка книги | `GET` | `/books/{id}` | `BookController::show()` | `200` + `show` | `404` |
| Форма редактирования | `GET` | `/books/{id}/edit` | `BookController::edit()` | `200` + `form` | `404` |
| Обновление книги | `POST` | `/books/{id}/edit` | `BookController::update()` | `303` redirect | `403` / `404` / `422` |
| Удаление книги | `POST` | `/books/{id}/delete` | `BookController::destroy()` | `303` redirect | `403` / `404` |

---

## Требования и установка

* **PHP:** 8.2 или новее (с расширениями `pdo`, `pdo_mysql`, `mbstring`)
* **СУБД:** MySQL 8.4 / MariaDB 10.4+ (XAMPP)

### 1. Подготовка базы данных
1. Запустите MySQL в XAMPP и откройте phpMyAdmin.
2. Создайте базу данных `php_course` (`utf8mb4_unicode_ci`).
3. Выполните SQL-скрипт из файла `database/schema.sql`.
4. При необходимости настройте параметры подключения через переменные окружения (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) или в `src/Database/ConnectionFactory.php`.

### 2. Автозагрузка классов
Если установлен Composer:
```bash
composer dump-autoload
```

### 3. Запуск встроенного веб-сервера
```bash
php -S localhost:8000 -t public
```
После запуска приложение доступно по адресу: `http://localhost:8000/books`.

---

## Реализованные механизмы безопасности и UX

* **Post/Redirect/Get (PRG):** После успешных `POST`-запросов (`store`, `update`, `destroy`) сервер возвращает `303 See Other` с заголовком `Location`, предотвращая повторную отправку формы при обновлении страницы.
* **Flash-сообщения:** Одноразовые уведомления об успешных операциях передаются через `$_SESSION['_flash']` и удаляются сразу после отображения в `layout.php`.
* **CSRF-защита:** Все изменяющие `POST`-формы содержат скрытое поле `_csrf`. Контроллер проверяет токен через `hash_equals()` до обращения к репозиторию (при несовпадении возвращается `403 Forbidden`).
* **Защита от XSS:** Все пользовательские данные при выводе в HTML экранируются функцией `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
* **Защита от SQL-инъекций:** Все запросы к БД в `BookRepository` выполняются исключительно через подготовленные выражения (`PDO::prepare` / `execute`).

---

## Тестирование

Проект включает набор из 12 интеграционных тестов (на базе изолированной БД `sqlite::memory:`), проверяющих все сценарии из матрицы тестирования (`200`, `303`, `403`, `404`, `405`, `422`, фильтрацию по автору, CSRF и защиту от XSS).

Запуск тестов:
```bash
php tests/run.php
```
