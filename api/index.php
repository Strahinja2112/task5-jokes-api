<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require __DIR__ . '/validation.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function findJoke(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT id, type, joke, setup, delivery, created_at FROM jokes WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

try {
    $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $route = substr($path, strlen($base));
    if (!preg_match('~^/api/jokes(?:/([^/]+))?/?$~', $route, $matches)) {
        respond(404, ['error' => 'Ruta ne postoji.']);
    }

    $item = isset($matches[1]);
    $allowed = $item ? ['GET', 'PUT', 'PATCH', 'DELETE'] : ['GET', 'POST'];
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        respond(405, ['error' => 'Metoda nije podržana.']);
    }

    $id = null;
    if ($item) {
        $id = filter_var($matches[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            respond(400, ['error' => 'ID mora biti pozitivan ceo broj.']);
        }
    }

    if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        if (!preg_match('~^application/json(?:\s*;|\s*$)~i', $_SERVER['CONTENT_TYPE'] ?? '')) {
            respond(415, ['error' => 'Content-Type mora biti application/json.']);
        }
        try {
            $body = json_decode(file_get_contents('php://input'), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            respond(400, ['error' => 'JSON nije ispravan.']);
        }
        if (!$body instanceof stdClass) {
            respond(400, ['error' => 'JSON mora biti objekat.']);
        }
        $input = get_object_vars($body);
    }

    $pdo = db();

    if ($method === 'GET' && !$item) {
        respond(200, $pdo->query('SELECT id, type, joke, setup, delivery, created_at FROM jokes ORDER BY id DESC')->fetchAll());
    }

    if ($method === 'POST') {
        try {
            $joke = validatedJoke($input);
        } catch (InvalidArgumentException $e) {
            respond(400, ['error' => $e->getMessage()]);
        }
        $statement = $pdo->prepare('INSERT INTO jokes (type, joke, setup, delivery) VALUES (:type, :joke, :setup, :delivery)');
        $statement->execute($joke);
        $id = (int) $pdo->lastInsertId();
        header('Location: ' . $base . '/api/jokes/' . $id);
        respond(201, ['message' => 'Šala je dodata.', 'data' => findJoke($pdo, $id)]);
    }

    $current = findJoke($pdo, $id);
    if ($current === null) {
        respond(404, ['error' => 'Šala sa traženim ID-em ne postoji.']);
    }
    if ($method === 'GET') {
        respond(200, $current);
    }
    if ($method === 'DELETE') {
        $pdo->prepare('DELETE FROM jokes WHERE id = ?')->execute([$id]);
        respond(200, ['message' => 'Šala je obrisana.']);
    }

    try {
        $joke = validatedJoke($input, $current, $method === 'PATCH');
    } catch (InvalidArgumentException $e) {
        respond(400, ['error' => $e->getMessage()]);
    }
    $statement = $pdo->prepare('UPDATE jokes SET type = :type, joke = :joke, setup = :setup, delivery = :delivery WHERE id = :id');
    $statement->execute($joke + ['id' => $id]);
    respond(200, ['message' => 'Šala je izmenjena.', 'data' => findJoke($pdo, $id)]);
} catch (Throwable $e) {
    error_log((string) $e);
    respond(500, ['error' => 'Neočekivana serverska greška.']);
}
