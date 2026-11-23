<?php use App\Support\Csrf; ?>

<h1><?= e($book['title']) ?></h1>
<div class="card">
    <p><strong>Автор:</strong> <?= e($book['author']) ?></p>
    <p><strong>ISBN:</strong> <?= e($book['isbn']) ?></p>
    <p><strong>Количество экземпляров:</strong> <?= (int) $book['copies'] ?></p>
</div>

<div style="display: flex; gap: 1rem; align-items: center;">
    <a href="/books/<?= (int) $book['id'] ?>/edit">Редактировать</a>

    <form method="POST" action="/books/<?= (int) $book['id'] ?>/delete" onsubmit="return confirm('Удалить книгу?');">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <button type="submit" style="margin-top: 0; color: #dc3545;">Удалить</button>
    </form>
</div>
