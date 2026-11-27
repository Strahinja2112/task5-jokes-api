<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$error = null;
$jokes = [];

try {
    $pdo = db();
    $expired = $pdo->query('SELECT date_time < NOW() - INTERVAL 5 MINUTE FROM logs ORDER BY id DESC LIMIT 1')->fetchColumn();

    if ($expired === false || (bool) $expired) {
        $url = 'https://v2.jokeapi.dev/joke/Programming?amount=10';
        $pdo->prepare('INSERT INTO logs (url) VALUES (?)')->execute([$url]);

        try {
            $response = (new GuzzleHttp\Client(['timeout' => 10]))->get($url);
            $result = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($result) || ($result['error'] ?? true) !== false || !isset($result['jokes']) || !is_array($result['jokes']) || count($result['jokes']) !== 10) {
                throw new RuntimeException('JokeAPI nije vratio 10 šala.');
            }

            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO jokes (type, joke, setup, delivery) VALUES (?, ?, ?, ?)');
            foreach ($result['jokes'] as $item) {
                if (!is_array($item) || !in_array($item['type'] ?? null, ['single', 'twopart'], true)) {
                    throw new RuntimeException('JokeAPI je vratio neispravnu šalu.');
                }
                $single = $item['type'] === 'single';
                $text = $single ? ($item['joke'] ?? null) : ($item['setup'] ?? null);
                $delivery = $single ? null : ($item['delivery'] ?? null);
                if (!is_string($text) || trim($text) === '' || (!$single && (!is_string($delivery) || trim($delivery) === ''))) {
                    throw new RuntimeException('JokeAPI je vratio neispravnu šalu.');
                }
                $insert->execute([$item['type'], $single ? $text : null, $single ? null : $text, $delivery]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Preuzimanje šala nije uspelo. Prikazane su prethodno sačuvane šale.';
            error_log((string) $e);
        }
    }

    $jokes = $pdo->query('SELECT id, type, joke, setup, delivery, created_at FROM jokes ORDER BY id DESC LIMIT 10')->fetchAll();
} catch (Throwable $e) {
    $error = 'Baza podataka nije dostupna.';
    error_log((string) $e);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Šale o programiranju</title>
    <style>
        body { font: 16px/1.5 system-ui, sans-serif; max-width: 760px; margin: 40px auto; padding: 0 20px; color: #20232a; }
        article { border: 1px solid #ddd; border-radius: 8px; padding: 18px; margin: 16px 0; }
        .error { color: #a11919; }
        small { color: #666; }
    </style>
</head>
<body>
    <h1>Šale o programiranju</h1>
    <?php if ($error !== null): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($jokes === []): ?><p>Još nema sačuvanih šala.</p><?php endif; ?>
    <?php foreach ($jokes as $joke): ?>
        <article>
            <?php if ($joke['type'] === 'single'): ?>
                <p><?= h($joke['joke']) ?></p>
            <?php else: ?>
                <p><?= h($joke['setup']) ?></p>
                <p><strong><?= h($joke['delivery']) ?></strong></p>
            <?php endif; ?>
            <small>#<?= (int) $joke['id'] ?> · <?= h($joke['created_at']) ?></small>
        </article>
    <?php endforeach; ?>
</body>
</html>
