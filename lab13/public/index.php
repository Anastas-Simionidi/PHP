<?php
declare(strict_types=1);

use App\Controller\BookController;
use App\Database\ConnectionFactory;
use App\Http\Response;
use App\Repository\BookRepository;
use App\Routing\Router;
use App\View\Renderer;

require dirname(__DIR__) . '/vendor/autoload.php';

session_start();

$renderer   = new Renderer(dirname(__DIR__) . '/templates');
$repository = new BookRepository(ConnectionFactory::create());
$controller = new BookController($repository, $renderer);
$router     = new Router();

require dirname(__DIR__) . '/config/routes.php';

try {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $response = $router->dispatch($_SERVER['REQUEST_METHOD'], $path);
} catch (Throwable $error) {
    error_log($error->__toString());
    $response = Response::html('Внутренняя ошибка сервера (500)', 500);
}

$response->send();
