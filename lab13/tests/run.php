<?php
declare(strict_types=1);

use App\Controller\BookController;
use App\Repository\BookRepository;
use App\Routing\Router;
use App\Support\Csrf;
use App\View\Renderer;

require dirname(__DIR__) . '/vendor/autoload.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('CREATE TABLE books (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    isbn TEXT NOT NULL UNIQUE,
    title TEXT NOT NULL,
    author TEXT NOT NULL,
    copies INTEGER NOT NULL
)');

$repo       = new BookRepository($pdo);
$renderer   = new Renderer(dirname(__DIR__) . '/templates');
$controller = new BookController($repo, $renderer);
$router     = new Router();
require dirname(__DIR__) . '/config/routes.php';

$csrf = Csrf::token();

// 1. GET списка -> 200
$res = $router->dispatch('GET', '/books');
assert($res->status === 200 && str_contains($res->body, 'Каталог книг'));

// 2. Корректный create -> 303
$_POST = ['_csrf' => $csrf, 'isbn' => '978-5-388', 'title' => 'Clean Code', 'author' => 'Robert Martin', 'copies' => '3'];
$res = $router->dispatch('POST', '/books');
assert($res->status === 303 && $res->headers['Location'] === '/books/1');

// 3. GET существующего id -> 200
$res = $router->dispatch('GET', '/books/1');
assert($res->status === 200 && str_contains($res->body, 'Clean Code'));

// 4. GET неизвестного id -> 404
$res = $router->dispatch('GET', '/books/999');
assert($res->status === 404);

// 5. Неизвестный путь -> 404
$res = $router->dispatch('GET', '/unknown');
assert($res->status === 404);

// 6. POST на GET-only URI -> 405
$res = $router->dispatch('POST', '/books/1');
assert($res->status === 405 && $res->headers['Allow'] === 'GET');

// 7. Некорректный create -> 422 и сохранение введённых значений
$_POST = ['_csrf' => $csrf, 'isbn' => '', 'title' => 'Bad Book', 'author' => '', 'copies' => '-5'];
$res = $router->dispatch('POST', '/books');
assert($res->status === 422 && str_contains($res->body, 'Bad Book'));

// 8. Корректный update -> 303 и новые данные
$_POST = ['_csrf' => $csrf, 'isbn' => '978-5-388', 'title' => 'Clean Architecture', 'author' => 'Robert Martin', 'copies' => '5'];
$res = $router->dispatch('POST', '/books/1/edit');
assert($res->status === 303);
assert($repo->find(1)['title'] === 'Clean Architecture');

// 9. XSS экранирование (<script> в title)
$_POST = ['_csrf' => $csrf, 'isbn' => '111-222', 'title' => '<script>alert(1)</script>', 'author' => 'Hacker', 'copies' => '1'];
$router->dispatch('POST', '/books');
$res = $router->dispatch('GET', '/books/2');
assert(!str_contains($res->body, '<script>alert(1)</script>') && str_contains($res->body, '&lt;script&gt;'));

// 10. Фильтр по автору
$_GET = ['author' => 'Martin'];
$res = $router->dispatch('GET', '/books');
assert(str_contains($res->body, 'Clean Architecture') && !str_contains($res->body, 'Hacker'));

// 11. Delete без CSRF -> 403 и запись сохранена
$_POST = [];
$res = $router->dispatch('POST', '/books/1/delete');
assert($res->status === 403 && $repo->find(1) !== null);

// 12. Корректный delete -> 303 и строка отсутствует
$_POST = ['_csrf' => $csrf];
$res = $router->dispatch('POST', '/books/1/delete');
assert($res->status === 303 && $repo->find(1) === null);

echo "Все 12 тестов успешно пройдены!\n";
