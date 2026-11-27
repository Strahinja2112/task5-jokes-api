<?php
declare(strict_types=1);

require __DIR__ . '/../api/validation.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rejects(array $input, ?array $current = null, bool $patch = false): void
{
    try {
        validatedJoke($input, $current, $patch);
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('Neispravan zahtev je prihvaćen.');
}

$single = validatedJoke(['type' => 'single', 'joke' => 'Šala']);
check($single === ['type' => 'single', 'joke' => 'Šala', 'setup' => null, 'delivery' => null], 'POST single');
rejects(['type' => 'single', 'joke' => '  ']);
rejects(['type' => 'single', 'joke' => 'Šala', 'id' => 1]);
rejects([], $single, true);
rejects(['type' => null], $single, true);
rejects(['type' => 'twopart', 'setup' => 'Pitanje'], $single, true);
$twoPart = validatedJoke(['type' => 'twopart', 'setup' => 'Pitanje', 'delivery' => 'Odgovor'], $single, true);
check($twoPart === ['type' => 'twopart', 'joke' => null, 'setup' => 'Pitanje', 'delivery' => 'Odgovor'], 'PATCH promena tipa');
$edited = validatedJoke(['delivery' => 'Novi odgovor'], $twoPart, true);
check($edited['setup'] === 'Pitanje' && $edited['delivery'] === 'Novi odgovor', 'PATCH čuva druga polja');

echo "Validacija: OK\n";
