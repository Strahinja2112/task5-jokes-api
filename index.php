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
        :root {
            color-scheme: dark;
        }

        * {
            box-sizing: border-box;
        }

        body {
            max-width: 1200px;
            margin: 0 auto;
            padding: clamp(2rem, 6vw, 5rem) clamp(1rem, 4vw, 3rem);
            background: #0b0c0b;
            color: #f2e9da;
            font: 500 1.25rem/1.5 'Bodoni Moda', Georgia, serif;
        }

        h1 {
            max-width: 12ch;
            margin: 0 0 clamp(2rem, 6vw, 5rem);
            font-size: clamp(3.5rem, 9vw, 6rem);
            line-height: 1;
            letter-spacing: -0.035em;
            text-wrap: balance;
        }

        article {
            margin: 0 0 1rem;
            padding: clamp(1.5rem, 4vw, 3rem);
            border: 1px solid #393832;
            background: #181917;
        }

        article p {
            max-width: 32ch;
            margin: 0;
            font-size: clamp(2rem, 4vw, 3.5rem);
            line-height: 1.16;
            letter-spacing: -0.025em;
            overflow-wrap: anywhere;
            text-wrap: pretty;
        }

        article p+p {
            margin-top: 0.7em;
        }

        strong {
            color: #e7bb85;
            font-weight: 700;
        }

        small {
            display: block;
            margin-top: 2rem;
            color: #bfb5a7;
            font-size: 1.15rem;
            font-variant-numeric: tabular-nums;
        }

        .error {
            color: #ffb8aa;
            font-size: 1.5rem;
        }

        ::selection {
            background: #e7bb85;
            color: #0b0c0b;
        }

        @media (max-width: 600px) {
            h1 {
                font-size: clamp(2.6rem, 11vw, 3.5rem);
            }

            article {
                padding: 1.5rem;
            }

            small {
                margin-top: 1.5rem;
            }
        }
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