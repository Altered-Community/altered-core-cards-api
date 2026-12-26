<?php

namespace App\Service;

use App\Entity\Artist;
use App\Entity\Card;
use App\Repository\ArtistRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Makes a card's artists match a list of names exactly, creating unknown artists.
 */
final class CardArtistSynchronizer
{
    /** @var array<string, Artist> */
    private array $cache = [];

    public function __construct(
        private readonly ArtistRepository $artistRepository,
        private readonly EntityManagerInterface $em,
    ) {}

    /** @param list<string> $names */
    public function isInSync(Card $card, array $names): bool
    {
        $current = $this->currentNames($card);
        sort($current);
        sort($names);

        return $current === $names;
    }

    /** @param list<string> $names */
    public function sync(Card $card, array $names): void
    {
        foreach ($card->getArtists()->toArray() as $artist) {
            if (!in_array($artist->getReference(), $names, true)) {
                $card->removeArtist($artist);
            }
        }

        $missing = array_diff($names, $this->currentNames($card));
        foreach ($missing as $name) {
            $card->addArtist($this->resolve($name));
        }
    }

    /** @return list<string> */
    public function currentNames(Card $card): array
    {
        return array_values(array_map(
            static fn(Artist $artist): string => $artist->getReference(),
            $card->getArtists()->toArray(),
        ));
    }

    /** Must be called after every EntityManager::clear(), which detaches the cached artists. */
    public function clearCache(): void
    {
        $this->cache = [];
    }

    private function resolve(string $name): Artist
    {
        if (isset($this->cache[$name])) {
            return $this->cache[$name];
        }

        $artist = $this->artistRepository->findOneByReference($name);
        if ($artist === null) {
            $artist = new Artist();
            $artist->setReference($name);
            $artist->setName($name);
            $this->em->persist($artist);
        }

        return $this->cache[$name] = $artist;
    }
}
