<?php

namespace App\Command;

use App\EventListener\CardSearchListener;
use App\EventListener\MeilisearchSyncListener;
use App\Repository\CardGroupTranslationRepository;
use App\Repository\CardRepository;
use App\Service\ArtistOverrideProvider;
use App\Service\CardArtistSynchronizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:cards:repair',
    description: 'Fix card artists from datas/artist_overrides.json and fill missing names with the English one',
)]
final class RepairCardDataCommand extends Command
{
    public function __construct(
        private readonly ArtistOverrideProvider $overrides,
        private readonly CardArtistSynchronizer $synchronizer,
        private readonly CardRepository $cardRepository,
        private readonly CardGroupTranslationRepository $groupTranslationRepository,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'List the changes without writing to the database');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io        = new SymfonyStyle($input, $output);
        $dryRun    = (bool) $input->getOption('dry-run');
        $overrides = $this->overrides->all();
        $cards     = $this->cardRepository->findByReferences(array_keys($overrides));

        $rows    = [];
        $changes = [];
        foreach ($cards as $reference => $card) {
            $names = $overrides[$reference];
            if ($this->synchronizer->isInSync($card, $names)) {
                continue;
            }
            $rows[]    = [$reference, implode(' + ', $this->synchronizer->currentNames($card)) ?: '—', implode(' + ', $names)];
            $changes[] = [$card, $names];
        }

        $io->section(sprintf('Artists: %d card(s) to fix', count($rows)));
        if ($rows !== []) {
            $io->table(['Card', 'Current', 'Corrected'], $rows);
        }

        $unknown = array_diff(array_keys($overrides), array_keys($cards));
        if ($unknown !== []) {
            $io->warning('References not in database: ' . implode(', ', $unknown));
        }

        if ($dryRun) {
            $io->section('Names to fill with the English one');
            $io->listing([
                sprintf('%d card translation(s)', $this->cardRepository->countMissingTranslationNames()),
                sprintf('%d card group translation(s)', $this->groupTranslationRepository->countMissingNames()),
            ]);
            $io->success('Dry run: nothing was written.');

            return Command::SUCCESS;
        }

        // The search index holds neither artists nor de/es/it names: no reindex needed.
        MeilisearchSyncListener::$disabled = true;
        CardSearchListener::$disabled      = true;
        try {
            [$cardNames, $groupNames] = $this->em->wrapInTransaction(function () use ($changes): array {
                foreach ($changes as [$card, $names]) {
                    $this->synchronizer->sync($card, $names);
                }

                return [
                    $this->cardRepository->fillMissingTranslationNames(),
                    $this->groupTranslationRepository->fillMissingNames(),
                ];
            });
        } finally {
            MeilisearchSyncListener::$disabled = false;
            CardSearchListener::$disabled      = false;
        }

        $io->success(sprintf(
            '%d card(s) with corrected artists, %d card name(s) and %d group name(s) filled.',
            count($changes),
            $cardNames,
            $groupNames,
        ));

        return Command::SUCCESS;
    }
}
