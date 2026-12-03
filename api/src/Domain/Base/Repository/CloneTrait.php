<?php

namespace App\Domain\Base\Repository;

/**
 * Trait that provides the clone database entries functionality.
 */
trait CloneTrait
{
    /**
     * Clone entity row.
     *
     * @param string $oldId Old table primary key
     * @param string|null $newParentId New parent key value to be inserted
     * @param bool $cloneDependencies If false, ignore cloneDependencies function
     * @param string|null $batchId The batch id the clone belongs to
     * @return string|null The new created entity id
     */
    public function clone(
        string $oldId,
        ?string $newParentId = null,
        bool $cloneDependencies = true,
        ?string &$batchId = null,
    ): ?string {
        $newId = $this->queryFactory->newClone(
            $this->getEntityName(),
            ["id" => $oldId],
            $this->cloneColumns(),
            $this->parentIdName,
            $newParentId
        );
        $cleanup = !$batchId;

        if ($newId) {
            if (!$batchId) {
                $batchId = uuid_create();
            }
            $this->queryFactory->newInsert(
                'clone_helper',
                [
                    'batch_id' => $batchId,
                    'target_id' => $newId,
                    'source_id' => $oldId,
                    'table_name' => $this->getEntityName(),
                ]
            )->execute();

            if ($cloneDependencies) {
                $this->cloneDependencies($oldId, $newId, $batchId);
            }
        }
        if ($cleanup) {
            $this->cleanupCloneHelper($batchId);
        }

        return $newId;
    }

    /**
     * Include dependent data.
     *
     * @param string $oldId Old table primary key
     * @param string $newId Old table primary key
     * @param string $batchId The batch id the clone belongs to
     * @return void
     */
    protected function cloneDependencies(string $oldId, string $newId, string $batchId): void
    {
    }

    /**
     * Cleanup the clone helper table.
     *
     * @param string $batchId The batch id the clone belongs to
     * @return void
     */
    protected function cleanupCloneHelper(string $batchId): void
    {
        $this->queryFactory->newDelete("clone_helper")
            ->andWhere(["batch_id" => $batchId])->execute();
    }

    /**
     * List of columns to be cloned.
     *
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [];
    }
}
