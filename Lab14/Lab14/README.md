# Лабораторная работа №14 — JSON REST API (Вариант 2: `books`)

## Описание
REST API для управления каталогом книг (`code`, `title`, `copies` в диапазоне `1..100`) на PHP 8.2 + MySQL (PDO) без сторонних фреймворков.

## Запуск в XAMPP
1. Запустите **Apache** и **MySQL** в XAMPP Control Panel.
2. Импортируйте `schema.sql` в MySQL (`php_lab14`).
3. Базовый URL: `http://localhost/Lab14/public/api/books`

## Примеры запросов (cURL)
- **Создать книгу (`201 Created`):**
  `curl -i -X POST http://localhost/Lab14/public/api/books -H "Content-Type: application/json" -d "{\"code\":\"BK101\",\"title\":\"Чистый код\",\"copies\":12}"`
- **Получить список (`200 OK`):**
  `curl -i http://localhost/Lab14/public/api/books`
- **Обновить (`200 OK`):**
  `curl -i -X PATCH http://localhost/Lab14/public/api/books/1 -H "Content-Type: application/json" -d "{\"copies\":25}"`
- **Удалить (`204 No Content`):**
  `curl -i -X DELETE http://localhost/Lab14/public/api/books/1`
