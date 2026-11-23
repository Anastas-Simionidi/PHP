<?php
use App\Support\Flash;

if (!function_exists('e')) {
    function e(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
$flashes = Flash::consume();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Библиотека — Каталог книг</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
        nav { display: flex; gap: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #ccc; margin-bottom: 1.5rem; }
        .flash { padding: 0.75rem; background: #d4edda; color: #155724; border-radius: 4px; margin-bottom: 1rem; }
        .error { color: #dc3545; font-size: 0.9em; }
        .card { border: 1px solid #ddd; padding: 1rem; border-radius: 6px; margin-bottom: 0.75rem; }
        label { display: block; margin-top: 0.75rem; font-weight: bold; }
        input[type="text"], input[type="number"] { width: 100%; padding: 0.4rem; box-sizing: border-box; }
        button { margin-top: 1rem; padding: 0.5rem 1rem; cursor: pointer; }
    </style>
</head>
<body>
<nav>
    <a href="/books">Все книги</a>
    <a href="/books/create">Добавить книгу</a>
</nav>

<?php foreach ($flashes['success'] ?? [] as $msg): ?>
    <div class="flash"><?= e($msg) ?></div>
<?php endforeach; ?>

<main>
    <?= $content ?>
</main>
</body>
</html>
