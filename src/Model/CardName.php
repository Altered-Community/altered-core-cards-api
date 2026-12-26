<?php

namespace App\Model;

/**
 * Card names from the Equinox export can be empty (FUGUE de/es/it) or "#N/A" (foilers).
 */
final class CardName
{
    /** Placeholders found in the source data in place of a real name. */
    public const array PLACEHOLDERS = ['', '#N/A'];

    public static function isMissing(?string $name): bool
    {
        return $name === null || in_array(trim($name), self::PLACEHOLDERS, true);
    }

    /**
     * Incoming name when usable, else the name already stored, else the English fallback.
     *
     * @param array{name?: ?string, fallbackName?: ?string} $data
     */
    public static function resolve(array $data, ?string $current): ?string
    {
        foreach ([$data['name'] ?? null, $current, $data['fallbackName'] ?? null] as $candidate) {
            if (!self::isMissing($candidate)) {
                return $candidate;
            }
        }

        return $data['name'] ?? null;
    }
}
