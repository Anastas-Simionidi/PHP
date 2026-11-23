<?php
declare(strict_types=1);

namespace App\Validation;

final class BookValidator
{
    /** @return array{0: array<string, string>, 1: array<string, mixed>} */
    public static function validate(array $input): array
    {
        $errors = [];

        $isbn   = trim((string) ($input['isbn'] ?? ''));
        $title  = trim((string) ($input['title'] ?? ''));
        $author = trim((string) ($input['author'] ?? ''));
        $copiesRaw = trim((string) ($input['copies'] ?? ''));

        if ($isbn === '' || mb_strlen($isbn) > 20) {
            $errors['isbn'] = 'ISBN обязателен (от 1 до 20 символов).';
        } elseif (!preg_match('/^[0-9Xx\-]+$/', $isbn)) {
            $errors['isbn'] = 'ISBN может содержать только цифры, дефисы и X.';
        }

        if ($title === '' || mb_strlen($title) > 180) {
            $errors['title'] = 'Название обязательно (до 180 символов).';
        }

        if ($author === '' || mb_strlen($author) > 150) {
            $errors['author'] = 'Автор обязателен (до 150 символов).';
        }

        if ($copiesRaw === '' || filter_var($copiesRaw, FILTER_VALIDATE_INT) === false || (int) $copiesRaw < 0) {
            $errors['copies'] = 'Количество экземпляров должно быть целым неотрицательным числом.';
        }

        $data = [
            'isbn'   => $isbn,
            'title'  => $title,
            'author' => $author,
            'copies' => isset($errors['copies']) ? $copiesRaw : (int) $copiesRaw,
        ];

        return [$errors, $data];
    }
}
