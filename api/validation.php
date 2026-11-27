<?php
declare(strict_types=1);

function validatedJoke(array $input, ?array $current = null, bool $patch = false): array
{
    $allowed = ['type', 'joke', 'setup', 'delivery'];
    if (array_diff(array_keys($input), $allowed) !== [] || ($patch && $input === [])) {
        throw new InvalidArgumentException('Zahtev sadrži nedozvoljena polja ili nema izmena.');
    }

    $type = $patch && !array_key_exists('type', $input) ? $current['type'] : ($input['type'] ?? null);
    if (!in_array($type, ['single', 'twopart'], true)) {
        throw new InvalidArgumentException('Tip šale mora biti single ili twopart.');
    }

    $required = $type === 'single' ? ['joke'] : ['setup', 'delivery'];
    $typeChanged = $patch && array_key_exists('type', $input) && $type !== $current['type'];
    $values = $patch ? array_merge(array_intersect_key($current, array_flip($allowed)), $input) : $input;
    foreach ($required as $field) {
        if (($typeChanged && !array_key_exists($field, $input)) || !isset($values[$field]) || !is_string($values[$field]) || trim($values[$field]) === '') {
            throw new InvalidArgumentException('Nedostaje neprazan tekst u polju ' . $field . '.');
        }
    }

    return [
        'type' => $type,
        'joke' => $type === 'single' ? $values['joke'] : null,
        'setup' => $type === 'twopart' ? $values['setup'] : null,
        'delivery' => $type === 'twopart' ? $values['delivery'] : null,
    ];
}
