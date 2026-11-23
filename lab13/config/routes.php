<?php
declare(strict_types=1);

/** @var \App\Routing\Router $router */
/** @var \App\Controller\BookController $controller */

$router->get('/', fn () => \App\Http\Response::redirect('/books'));
$router->get('/books', fn () => $controller->index($_GET));
$router->get('/books/create', fn () => $controller->create());
$router->post('/books', fn () => $controller->store($_POST));
$router->get('/books/{id}', fn (string $id) => $controller->show($id));
$router->get('/books/{id}/edit', fn (string $id) => $controller->edit($id));
$router->post('/books/{id}/edit', fn (string $id) => $controller->update($id, $_POST));
$router->post('/books/{id}/delete', fn (string $id) => $controller->destroy($id, $_POST));
