<?php

namespace App\Tests\Unit\Service;

use App\Entity\Artist;
use App\Entity\Card;
use App\Repository\ArtistRepository;
use App\Service\ArtistOverrideProvider;
use App\Service\CardArtistSynchronizer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class CardArtistSynchronizerTest extends TestCase
{
    public function testReplacesPreviousArtists(): void
    {
        $repository = $this->createStub(ArtistRepository::class);
        $repository->method('findOneByReference')->willReturn(null);
        $synchronizer = new CardArtistSynchronizer($repository, $this->createStub(EntityManagerInterface::class));

        $card = new Card();
        foreach (['Zero Wen', 'Tristan Bideau'] as $name) {
            $card->addArtist((new Artist())->setReference($name)->setName($name));
        }

        self::assertFalse($synchronizer->isInSync($card, ['Zero Wen']));
        $synchronizer->sync($card, ['Zero Wen']);
        self::assertSame(['Zero Wen'], $synchronizer->currentNames($card));

        $synchronizer->sync($card, ['Edward Cheekokseang', 'Stephen Y']);
        self::assertTrue($synchronizer->isInSync($card, ['Stephen Y', 'Edward Cheekokseang']));
    }

    public function testOverrideFileIsWellFormed(): void
    {
        $provider = new ArtistOverrideProvider();

        self::assertNotEmpty($provider->all());
        foreach ($provider->all() as $reference => $names) {
            self::assertStringStartsWith('ALT_', $reference);
            self::assertNotEmpty($names);
            self::assertContainsOnlyString($names);
        }
        self::assertSame(['Tristan Bideau'], $provider->forReference('ALT_CYCLONE_B_BR_77_R1'));
        self::assertNull($provider->forReference('ALT_UNKNOWN'));
    }
}
