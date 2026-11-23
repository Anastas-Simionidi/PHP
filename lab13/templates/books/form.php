<?php
use App\Support\Csrf;

$isEdit = ($mode === 'edit');
$action = $isEdit ? '/books/' . (int) $book['id'] . '/edit' : '/books';
?>

<h1><?= $isEdit ? 'Редактирование книги' : 'Новая книга' ?></h1>

<form method="POST" action="<?= e($action) ?>">
    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">

    <label>ISBN
        <input type="text" name="isbn" value="<?= e((string) ($book['isbn'] ?? '')) ?>">
    </label>
    <?php if (isset($errors['isbn'])): ?><div class="error"><?= e($errors['isbn']) ?></div><?php endif; ?>

    <label>Название
        <input type="text" name="title" value="<?= e((string) ($book['title'] ?? '')) ?>">
    </label>
    <?php if (isset($errors['title'])): ?><div class="error"><?= e($errors['title']) ?></div><?php endif; ?>

    <label>Автор
        <input type="text" name="author" value="<?= e((string) ($book['author'] ?? '')) ?>">
    </label>
    <?php if (isset($errors['author'])): ?><div class="error"><?= e($errors['author']) ?></div><?php endif; ?>

    <label>Количество экземпляров
        <input type="number" name="copies" min="0" value="<?= e((string) ($book['copies'] ?? '1')) ?>">
    </label>
    <?php if (isset($errors['copies'])): ?><div class="error"><?= e($errors['copies']) ?></div><?php endif; ?>

    <button type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Добавить книгу' ?></button>
</form>
