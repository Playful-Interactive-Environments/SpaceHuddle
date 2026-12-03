<?php

namespace App\Domain\Media\Repository;

use App\Domain\Answer\Repository\AnswerRepository;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Idea\Repository\IdeaRepository;
use App\Domain\Level\Repository\LevelRepository;
use App\Domain\Media\Data\MediaData;
use App\Domain\Participant\Repository\ParticipantRepository;
use App\Domain\Question\Repository\QuestionRepository;
use App\Domain\Session\Type\SessionRoleType;
use App\Factory\QueryFactory;

/**
 * Repository.
 */
class MediaRepository implements RepositoryInterface
{
    use RepositoryTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "media",
            MediaData::class
        );
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationRole(
        ?string $id,
        ?string $detailEntity = null,
        bool $checkReadRole = false,
    ): ?string {
        $parent_id = $this->queryFactory->newSelect("idea_media")
            ->select(["idea_id"])
            ->andWhere(["media_id" => $id])
            ->execute()->fetchColumn(0);
        if ($parent_id) {
            $parentRepository = new IdeaRepository($this->queryFactory);
            $parentRepository->setAuthorisation($this->getAuthorisation());

            return $parentRepository->getAuthorisationRole(
                $parent_id,
                $detailEntity
            );
        }

        $parent_id = $this->queryFactory->newSelect("answer")
            ->select(["id"])
            ->andWhere(["media_id" => $id])
            ->execute()->fetchColumn(0);
        if ($parent_id) {
            $parentRepository = new AnswerRepository($this->queryFactory);
            $parentRepository->setAuthorisation($this->getAuthorisation());

            return $parentRepository->getAuthorisationRole(
                $parent_id,
                $detailEntity
            );
        }

        $parent_id = $this->queryFactory->newSelect("question")
            ->select(["id"])
            ->andWhere(["media_id" => $id])
            ->execute()->fetchColumn(0);
        if ($parent_id) {
            $parentRepository = new QuestionRepository($this->queryFactory);
            $parentRepository->setAuthorisation($this->getAuthorisation());

            return $parentRepository->getAuthorisationRole(
                $parent_id,
                $detailEntity
            );
        }

        $parent_id = $this->queryFactory->newSelect("level")
            ->select(["id"])
            ->andWhere(["media_id" => $id])
            ->execute()->fetchColumn(0);
        if ($parent_id) {
            $parentRepository = new LevelRepository($this->queryFactory);
            $parentRepository->setAuthorisation($this->getAuthorisation());

            return $parentRepository->getAuthorisationRole(
                $parent_id,
                $detailEntity
            );
        }
        $parent_id = $this->queryFactory->newSelect("participant")
            ->select(["id"])
            ->andWhere(["media_id" => $id])
            ->execute()->fetchColumn(0);
        if ($parent_id) {
            $parentRepository = new ParticipantRepository($this->queryFactory);
            $parentRepository->setAuthorisation($this->getAuthorisation());

            return $parentRepository->getAuthorisationRole(
                $parent_id,
                $detailEntity
            );
        }

        return strtoupper(SessionRoleType::UNKNOWN);
    }

    /**
     * Get list of entities for the parent ID.
     *
     * @param string $table The table name.
     * @param string $id The entity table ID.
     * @throws GenericException
     * @return array<object>|object|null The result entity list.
     */
    public function getTableMedia(string $table, string $id): array|object|null
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["media.*"]);
        if ($table === "idea") {
            $query->innerJoin("idea_media", ["idea_media.media_id = media.id"]);
            $query->andWhere(["idea_media.idea_id" => $id]);

            return $this->fetchList($query);
        }
        $query->innerJoin($table, ["media.id = $table.media_id"]);
        $query->andWhere([$table . ".id" => $id]);

        return $this->fetchData($query);
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $this->queryFactory->newDelete("idea_media")
            ->andWhere(["media_id" => $id])
            ->execute();

        $this->queryFactory->newUpdate("question", ["media_id" => null, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["media_id" => $id])
            ->execute();

        $this->queryFactory->newUpdate("answer", ["media_id" => null, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["media_id" => $id])
            ->execute();

        $this->queryFactory->newUpdate("participant", ["media_id" => null, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["media_id" => $id])
            ->execute();
        $this->queryFactory->newUpdate("level", ["media_id" => null, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["media_id" => $id])
            ->execute();
    }

    /**
     * Insert entity row.
     *
     * @param object $data The data to be inserted
     * @param bool $insertDependencies If false, ignore insertDependencies function
     * @return object|null The new created entity
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $authorisation = $this->getAuthorisation();
        $isOtherParticipant = isset($data->participantId)
            && $authorisation->isParticipant()
            && $data->participantId !== $authorisation->id;
        if ($isOtherParticipant) {
            throw new \DomainException("Participants can only change their own avatar.");
        }
        if (isset($data->questionId)) {
            $media_id = $this->queryFactory->newSelect("question")
                ->select(["media_id"])
                ->andWhere(["id" => $data->questionId])
                ->execute()
                ->fetchColumn(0);

            if ($media_id) {
                $data->id = $media_id;

                return $this->update($data);
            }
        }
        if (isset($data->answerId)) {
            $media_id = $this->queryFactory->newSelect("answer")
                ->select(["media_id"])
                ->andWhere(["id" => $data->answerId])
                ->execute()
                ->fetchColumn(0);

            if ($media_id) {
                $data->id = $media_id;

                return $this->update($data);
            }
        }
        if (isset($data->participantId)) {
            $media_id = $this->queryFactory->newSelect("participant")
                ->select(["media_id"])
                ->andWhere(["id" => $data->participantId])
                ->execute()
                ->fetchColumn(0);

            if ($media_id) {
                $data->id = $media_id;

                return $this->update($data);
            }
        }

        $data->id = uuid_create();

        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->formatDatabaseInput($data);
        $row = $this->unsetUnused($row, $usedKeys);

        $itemCount = $this->queryFactory->newInsert($this->getEntityName(), $row)
            ->execute()->rowCount();

        if ($insertDependencies && $itemCount > 0 and array_key_exists("id", $row)) {
            $this->insertDependencies($data->id, $data);
        }

        return $this->getById($data->id);
    }

    /**
     * Include dependent data.
     *
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter) && isset($parameter->ideaId)) {
            $this->queryFactory->newInsert("idea_media", [
                "media_id" => $id,
                "idea_id" => $parameter->ideaId,
            ])->execute();
        }
        if (is_object($parameter) && isset($parameter->questionId)) {
            $this->queryFactory->newUpdate("question", [
                "media_id" => $id,
                "timestamp" => date('Y-m-d H:i:s'),
            ])->andWhere(["id" => $parameter->questionId])->execute();
        }
        if (is_object($parameter) && isset($parameter->answerId)) {
            $this->queryFactory->newUpdate("answer", [
                "media_id" => $id,
                "timestamp" => date('Y-m-d H:i:s'),
            ])->andWhere(["id" => $parameter->answerId])->execute();
        }
        if (is_object($parameter) && isset($parameter->participantId)) {
            $this->queryFactory->newUpdate("participant", [
                "media_id" => $id,
                "timestamp" => date('Y-m-d H:i:s'),
            ])->andWhere(["id" => $parameter->participantId])->execute();
        }
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "type" => $data->type ?? null,
            "name" => $data->name ?? null,
            "description" => $data->description ?? null,
            "data" => $data->data ?? null,
            "url" => $data->url ?? null,
            "timestamp" => $data->timestamp ?? date("Y-m-d H:i:s"),
        ];
    }

    /**
     * List of columns to be cloned.
     *
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "type",
            "name",
            "description",
            "data",
            "url",
        ];
    }
}
