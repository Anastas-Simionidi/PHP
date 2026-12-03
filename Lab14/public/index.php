<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

$storageDir = dirname(__DIR__) . '/storage';
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0775, true);
}
ini_set('error_log', $storageDir . '/api.log');

$requestId = bin2hex(random_bytes(16));
header('X-Request-ID: ' . $requestId);

function sendJson(array $body, int $status = 200, array $headers = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    foreach ($headers as $k => $v) {
        header($k . ': ' . $v);
    }
    echo json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

function sendProblem(string $title, int $status, string $code, string $requestId, array $errors = [], array $headers = []): never
{
    $payload = [
        'title'      => $title,
        'status'     => $status,
        'code'       => $code,
        'request_id' => $requestId,
    ];
    if ($errors !== []) {
        $payload['errors'] = $errors;
    }

    http_response_code($status);
    header('Content-Type: application/problem+json; charset=UTF-8');
    foreach ($headers as $k => $v) {
        header($k . ': ' . $v);
    }
    echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonObject(string $requestId): array
{
    $ct = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($ct !== 'application/json') {
        sendProblem('Запрос отклонён', 415, 'unsupported_media_type', $requestId);
    }

    $raw = file_get_contents('php://input', false, null, 0, 65537);
    if ($raw === false || trim($raw) === '') {
        sendProblem('Запрос отклонён', 400, 'empty_body', $requestId);
    }
    if (strlen($raw) > 65536) {
        sendProblem('Запрос отклонён', 413, 'payload_too_large', $requestId);
    }

    try {
        $val = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        sendProblem('Запрос отклонён', 400, 'invalid_json', $requestId);
    }

    if (!$val instanceof stdClass) {
        sendProblem('Запрос отклонён', 400, 'object_required', $requestId);
    }

    return get_object_vars($val);
}

function validateBook(array $input, bool $partial = false): array
{
    $allowed = ['code', 'title', 'copies'];
    $errors = [];
    $data = [];

    foreach (array_diff(array_keys($input), $allowed) as $unknown) {
        $errors[$unknown][] = 'Неизвестное поле';
    }

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $input)) {
            if (!$partial) {
                $errors[$field][] = 'Обязательное поле';
            }
            continue;
        }

        $val = $input[$field];

        if ($field === 'copies') {
            if (!is_int($val) || $val < 1 || $val > 100) {
                $errors[$field][] = 'Ожидается integer от 1 до 100';
            } else {
                $data[$field] = $val;
            }
            continue;
        }

        if (!is_string($val)) {
            $errors[$field][] = 'Ожидается строка';
            continue;
        }

        $trimmed = trim($val);
        $valid = ($field === 'code')
            ? preg_match('/^[A-Z]{2,6}[0-9]{2,4}$/', $trimmed) === 1
            : ($trimmed !== '' && mb_strlen($trimmed) <= 150);

        if (!$valid) {
            $errors[$field][] = 'Недопустимое значение';
        } else {
            $data[$field] = $trimmed;
        }
    }

    if ($partial && $input === []) {
        $errors['_body'][] = 'Нет полей для изменения';
    }

    return [$data, $errors];
}

function normalizeBook(array $row): array
{
    return [
        'id'     => (int)$row['id'],
        'code'   => (string)$row['code'],
        'title'  => (string)$row['title'],
        'copies' => (int)$row['copies'],
    ];
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$path = ($baseDir !== '' && str_starts_with($rawPath, $baseDir))
    ? substr($rawPath, strlen($baseDir))
    : $rawPath;
if ($path === '') {
    $path = '/';
}

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3307;dbname=php_lab14;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    // Маршрут 1 и 2: /api/books (GET, POST)
    if ($path === '/api/books') {
        if ($method === 'GET') {
            if (isset($_GET['limit'])) {
                $lim = $_GET['limit'];
                if (!is_string($lim) || !ctype_digit($lim) || (int)$lim < 1 || (int)$lim > 100) {
                    sendProblem('Запрос отклонён', 400, 'invalid_limit', $requestId, [
                        'limit' => ['Ожидается integer от 1 до 100']
                    ]);
                }
                $stmt = $pdo->prepare('SELECT id, code, title, copies FROM books ORDER BY id ASC LIMIT :lim');
                $stmt->bindValue(':lim', (int)$lim, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $stmt = $pdo->query('SELECT id, code, title, copies FROM books ORDER BY id ASC');
            }
            sendJson(['data' => array_map('normalizeBook', $stmt->fetchAll())], 200);
        }

        if ($method === 'POST') {
            $input = readJsonObject($requestId);
            [$data, $errors] = validateBook($input, false);
            if ($errors !== []) {
                sendProblem('Запрос отклонён', 422, 'validation_error', $requestId, $errors);
            }

            try {
                $stmt = $pdo->prepare('INSERT INTO books (code, title, copies) VALUES (:code, :title, :copies)');
                $stmt->execute($data);
            } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? '') === '23000' && (int)($e->errorInfo[1] ?? 0) === 1062) {
                    sendProblem('Запрос отклонён', 409, 'duplicate_code', $requestId, [
                        'code' => ['Книга с таким code уже существует']
                    ]);
                }
                throw $e;
            }

            $id = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare('SELECT id, code, title, copies FROM books WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $book = normalizeBook($stmt->fetch());

            sendJson(['data' => $book], 201, ['Location' => '/api/books/' . $id]);
        }

        sendProblem('Запрос отклонён', 405, 'method_not_allowed', $requestId, [], ['Allow' => 'GET, POST']);
    }

    // Маршруты 3, 4 и 5: /api/books/{id} (GET, PATCH, DELETE)
    if (preg_match('#^/api/books/([1-9][0-9]*)$#', $path, $m) === 1) {
        $id = (int)$m[1];

        if ($method === 'GET') {
            $stmt = $pdo->prepare('SELECT id, code, title, copies FROM books WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                sendProblem('Запрос отклонён', 404, 'not_found', $requestId);
            }
            sendJson(['data' => normalizeBook($row)], 200);
        }

        if ($method === 'PATCH') {
            $input = readJsonObject($requestId);
            [$data, $errors] = validateBook($input, true);
            if ($errors !== []) {
                sendProblem('Запрос отклонён', 422, 'validation_error', $requestId, $errors);
            }

            $check = $pdo->prepare('SELECT id FROM books WHERE id = :id');
            $check->execute(['id' => $id]);
            if (!$check->fetch()) {
                sendProblem('Запрос отклонён', 404, 'not_found', $requestId);
            }

            $set = [];
            $params = ['id' => $id];
            foreach ($data as $k => $v) {
                $set[] = "{$k} = :{$k}";
                $params[$k] = $v;
            }

            try {
                $pdo->prepare('UPDATE books SET ' . implode(', ', $set) . ' WHERE id = :id')->execute($params);
            } catch (PDOException $e) {
                if (($e->errorInfo[0] ?? '') === '23000' && (int)($e->errorInfo[1] ?? 0) === 1062) {
                    sendProblem('Запрос отклонён', 409, 'duplicate_code', $requestId, [
                        'code' => ['Книга с таким code уже существует']
                    ]);
                }
                throw $e;
            }

            $stmt = $pdo->prepare('SELECT id, code, title, copies FROM books WHERE id = :id');
            $stmt->execute(['id' => $id]);
            sendJson(['data' => normalizeBook($stmt->fetch())], 200);
        }

        if ($method === 'DELETE') {
            $stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() === 0) {
                sendProblem('Запрос отклонён', 404, 'not_found', $requestId);
            }
            http_response_code(204);
            exit;
        }

        sendProblem('Запрос отклонён', 405, 'method_not_allowed', $requestId, [], ['Allow' => 'GET, PATCH, DELETE']);
    }

    sendProblem('Запрос отклонён', 404, 'route_not_found', $requestId);

} catch (Throwable $e) {
    error_log(json_encode([
        'timestamp'       => gmdate('Y-m-d\TH:i:s\Z'),
        'level'           => 'error',
        'request_id'      => $requestId,
        'event'           => 'api_failure',
        'method'          => $method,
        'path'            => $path,
        'exception_class' => get_class($e),
    ], JSON_UNESCAPED_UNICODE));

    sendProblem('Внутренняя ошибка', 500, 'internal_error', $requestId);
}
