<?php

namespace App\Repository;

use App\Entity\CardGroupTranslation;
use App\Model\CardName;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

class CardGroupTranslationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardGroupTranslation::class);
    }

    /** Names that are empty or a placeholder while the English one is usable. */
    public function countMissingNames(): int
    {
        return (int) $this->getEntityManager()->getConnection()->fetchOne(
            <<<'SQL'
                SELECT COUNT(*)
                FROM card_group_translation t
                JOIN card_group_translation en ON en.card_group_id = t.card_group_id AND en.locale = 'en'
                WHERE (t.name IS NULL OR TRIM(t.name) IN (:missing))
                  AND TRIM(en.name) NOT IN (:missing)
                SQL,
            ['missing' => CardName::PLACEHOLDERS],
            ['missing' => ArrayParameterType::STRING],
        );
    }

    /** @return int number of names replaced by the English one */
    public function fillMissingNames(): int
    {
        return (int) $this->getEntityManager()->getConnection()->executeStatement(
            <<<'SQL'
                UPDATE card_group_translation t
                SET name = en.name
                FROM card_group_translation en
                WHERE en.card_group_id = t.card_group_id
                  AND en.locale = 'en'
                  AND (t.name IS NULL OR TRIM(t.name) IN (:missing))
                  AND TRIM(en.name) NOT IN (:missing)
                SQL,
            ['missing' => CardName::PLACEHOLDERS],
            ['missing' => ArrayParameterType::STRING],
        );
    }
}
