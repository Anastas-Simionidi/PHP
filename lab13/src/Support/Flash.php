<?php
declare(strict_types=1);

namespace App\Support;

final class Flash
{
    public static function success(string $message): void
    {
        $_SESSION['_flash']['success'][] = $message;
    }

    public static function error(string $message): void
    {
        $_SESSION['_flash']['error'][] = $message;
    }

    public static function consume(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $messages;
    }
}
