<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

final readonly class BookRepository
{
    public function __construct(private PDO $pdo) {}

    public function all(?string $authorFilter = null): array
    {
        if ($authorFilter !== null && trim($authorFilter) !== '') {
            $stmt = $this->pdo->prepare(
                'SELECT id, isbn, title, author, copies 
                 FROM books 
                 WHERE author LIKE :author 
                 ORDER BY title'
            );
            $stmt->execute(['author' => '%' . trim($authorFilter) . '%']);
            return $stmt->fetchAll();
        }

        return $this->pdo->query(
            'SELECT id, isbn, title, author, copies FROM books ORDER BY title'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, isbn, title, author, copies FROM books WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO books (isbn, title, author, copies) 
             VALUES (:isbn, :title, :author, :copies)'
        );
        $stmt->execute([
            'isbn'   => $data['isbn'],
            'title'  => $data['title'],
            'author' => $data['author'],
            'copies' => $data['copies'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE books 
             SET isbn = :isbn, title = :title, author = :author, copies = :copies 
             WHERE id = :id'
        );
        return $stmt->execute([
            'id'     => $id,
            'isbn'   => $data['isbn'],
            'title'  => $data['title'],
            'author' => $data['author'],
            'copies' => $data['copies'],
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
