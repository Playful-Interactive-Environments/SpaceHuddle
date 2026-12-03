<?php

namespace App\Domain\Base\Repository;

use App\Factory\QueryFactory;
use Psr\Log\LoggerInterface;

/**
 * Description of the common repository functionality.
 */
trait RepositoryTrait
{
    use GenericTrait;
    use AuthorisationRoleTrait;
    use SelectTrait;
    use InsertTrait;
    use UpdateTrait;
    use CloneTrait;
    use DeleteTrait;
    use CheckTrait;
    use AuthorisationTrait;
    use ModificationTrait;
    use ActingParticipantTrait;

    protected QueryFactory $queryFactory;

    /**
     * Basic setup for constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     * @param string|null $entityName Name of the database table
     * @param string|null $resultClass Name of the result class
     * @param string|null $parentIdName Column name of the parent ID.
     * @param string|null $parentRepository The parent repository class.
     * @return void
     */
    protected function setUp(
        QueryFactory $queryFactory,
        ?string $entityName = null,
        ?string $resultClass = null,
        ?string $parentIdName = null,
        ?string $parentRepository = null,
    ): void {
        $this->queryFactory = $queryFactory;
        $this->setGenerics($queryFactory, $entityName, $resultClass, $parentIdName, $parentRepository);
    }

    /**
     * Convert a boolean into the database tinyint representation.
     *
     * @param bool|null $value The boolean value
     *
     * @return int|null 1, 0 or null
     */
    protected function convertBoolToTinyInt(?bool $value): ?int
    {
        if (!isset($value)) {
            return null;
        }
        if ($value) {
            return 1;
        }

        return 0;
    }

    protected LoggerInterface $logger;

    /**
     * Set the logger.
     *
     * @param LoggerInterface $logger The logger
     *
     * @return void
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}
