<?php

namespace App\Domain\Base\Repository;

/**
 * Trait that provides the delete database entries functionality.
 */
trait DeleteTrait
{
    /**
     * Delete entity row.
     *
     * @param string $id The entity ID.
     * @param bool $returnParent If true, return parentId
     * @throws GenericException
     * @return string|null
     */
    public function deleteById(string $id, bool $returnParent = false): ?string
    {
        $this->deleteDependencies($id);
        $parentId = null;
        if ($returnParent) {
            $parentId = $this->getInvalidParentId($id);
        }

        $this->queryFactory->newDelete($this->getEntityName())
            ->andWhere(["id" => $id])
            ->execute();
        $this->deleteOrphanedMedia();

        return $parentId;
    }

    /**
     * Delete media which are no longer referenced. Media rows are referenced by idea_media, participant,
     * question, answer and level; deleting these rows (directly or by foreign key cascades) leaves the media.
     *
     * @return void
     */
    protected function deleteOrphanedMedia(): void
    {
        $references = [
            "idea_media" => "media_id",
            "participant" => "media_id",
            "question" => "media_id",
            "answer" => "media_id",
            "level" => "media_id",
        ];
        $query = $this->queryFactory->newDelete("media");
        foreach ($references as $table => $column) {
            $query->andWhere("NOT EXISTS (SELECT 1 FROM `$table` WHERE `$table`.`$column` = media.id)");
        }
        $query->execute();
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
    }

    /**
     * get parent for deleting object.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return string|null
     */
    protected function getInvalidParentId(string $id): ?string
    {
        if ($this->getParentIdName()) {
            $result = $this->queryFactory->newSelect($this->getEntityName())
                ->select([$this->getParentIdName()])
                ->andWhere(["id" => $id])
                ->execute()
                ->fetchAll();
            if (sizeof($result) > 0) {
                return $result[0][0];
            }
        }

        return null;
    }
}
