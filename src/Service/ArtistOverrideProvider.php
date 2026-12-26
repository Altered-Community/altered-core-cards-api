<?php

namespace App\Service;

/**
 * Artist credits read off the printed cards (datas/artist_overrides.json, reference → names).
 * They take precedence over every import source, which are wrong or silent for these cards.
 */
final class ArtistOverrideProvider
{
    private const string DATA_FILE = __DIR__ . '/../../datas/artist_overrides.json';

    /** @var array<string, list<string>>|null */
    private ?array $overrides = null;

    /** @return array<string, list<string>> */
    public function all(): array
    {
        return $this->overrides ??= json_decode(
            (string) file_get_contents(self::DATA_FILE),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    /** @return list<string>|null null when the card has no override */
    public function forReference(string $reference): ?array
    {
        return $this->all()[$reference] ?? null;
    }
}
