<h1>Каталог книг</h1>

<form method="GET" action="/books" style="margin-bottom: 1.5rem; display: flex; gap: 0.5rem;">
    <input type="text" name="author" placeholder="Фильтр по автору..." value="<?= e($author) ?>">
    <button type="submit" style="margin-top: 0;">Найти</button>
    <?php if ($author !== ''): ?>
        <a href="/books" style="align-self: center;">Сбросить</a>
    <?php endif; ?>
</form>

<?php if ($books === []): ?>
    <p>Книги не найдены.</p>
<?php else: ?>
    <?php foreach ($books as $book): ?>
        <article class="card">
            <strong><a href="/books/<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a></strong><br>
            Автор: <?= e($book['author']) ?> | ISBN: <?= e($book['isbn']) ?> | Экземпляров: <?= (int) $book['copies'] ?>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
