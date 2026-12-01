<?php

namespace App\Domain\Session\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\EncryptTrait;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\KeyGeneratorTrait;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Module\Repository\ModuleRepository;
use App\Domain\Participant\Data\ParticipantInfoData;
use App\Domain\Participant\Repository\ParticipantRepository;
use App\Domain\Participant\Type\AvatarSymbol;
use App\Domain\Room\Repository\RoomRepository;
use App\Domain\Session\Data\SessionInfo;
use App\Domain\Session\Type\SessionVisibilityType;
use App\Domain\SessionRole\Repository\SessionRoleRepository;
use App\Domain\Task\Data\TaskData;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Topic\Data\ExportData;
use App\Domain\Topic\Repository\TopicRepository;
use App\Domain\Topic\Type\ExportType;
use App\Domain\User\Repository\UserRepository;
use App\Domain\Session\Type\SessionRoleType;
use App\Domain\User\Type\UserRoleType;
use App\Factory\QueryFactory;
use App\Domain\Session\Data\SessionData;
use Cake\Database\Query;
use DateTime;
use DomainException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Selective\ArrayReader\ArrayReader;

/**
 * Repository
 */
class SessionRepository implements RepositoryInterface
{
    use KeyGeneratorTrait;
    use RepositoryTrait {
        RepositoryTrait::insert as private genericInsert;
        RepositoryTrait::update as private genericUpdate;
    }
    use EncryptTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "session",
            SessionData::class,
            "user_id",
            UserRepository::class
        );
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @return string|null Role with which the user is authorised to access the entry.
     * @throws GenericException
     */
    public function getAuthorisationRole(?string $id, string | null $detailEntity = null): ?string
    {
        $authorisation = $this->getAuthorisation();
        if (!is_null($authorisation->id)) {
            if ($detailEntity == 'template') {
                return strtoupper(SessionRoleType::FACILITATOR);
            }
            $conditions = [
                "session_id" => $id,
                "user_id" => $authorisation->id,
                "user_type" => $authorisation->type
            ];
            $role = $this->getAuthorisationRoleFromCondition(
                $id,
                $conditions,
                "session_permission",
                false
            );

            if ($authorisation->isParticipant() and $role == strtoupper(SessionRoleType::PARTICIPANT)) {
                $result = $this->get([
                    "session.id" => $id
                ]);
                if (!is_object($result)) {
                    return strtoupper(SessionRoleType::EXPIRED);
                }
            }

            return $role;
        } else {
            $query = $this->queryFactory->newSelect("session");
            $query->select(["'anonymous' AS role"])
                ->andWhere([
                    "id" => $id,
                    "allow_anonymous" => 1,
                ]);
            return $this->getAuthorisationRoleFromQuery($id, $query, false);
        }
    }

    /**
     * Get entity.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return Query The result query.
     * @throws GenericException
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): Query
    {
        if (count($sortConditions) == 0) {
            $sortConditions = ["creation_date"];
        }

        $authorisation = $this->getAuthorisation();
        if (array_key_exists("session.id", $conditions)) {
            $authorisation_conditions = ["OR" => [
                "AND" => ["session_permission.user_id" => $authorisation->id,
                    "session_permission.user_type" => $authorisation->type,
                    "session.visibility !=" => SessionVisibilityType::TEMPLATE],
                ["session.visibility" => SessionVisibilityType::TEMPLATE,
                    "session_permission.role" => SessionRoleType::OWNER]
            ]];
        } else {
            $authorisation_conditions = ["session_permission.user_id" => $authorisation->id,
                    "session_permission.user_type" => $authorisation->type];
        }

        if ($authorisation->isParticipant()) {
            array_push($conditions, "session.expiration_date >= current_timestamp()");
        }

        $subQuery = $this->queryFactory->newSelect("session_tag")
            ->select(["GROUP_CONCAT(session_tag.name) AS tags"])
            ->where(function ($exp, $q) {
                return $exp->equalFields("session_tag.session_id", "session.id");
            });

        $query = $this->queryFactory->newSelect($this->getEntityName());
        if (is_null($authorisation->id)) {
            $authorisation_conditions = [
                "allow_anonymous" => 1,
            ];
            $query->select([
                "session.*",
                "'anonymous' AS role",
                "tags" => $subQuery
            ]);
        } else {
            $query->select([
                "session.*",
                "session_permission.role",
                "tags" => $subQuery
            ])
                ->innerJoin("session_permission", "session_permission.session_id = session.id");
        }

        if ($authorisation->isUser()) {
            $subQueryFolder = $this->queryFactory->newSelect("folder")
                ->innerJoin("folder_session", "folder.id = folder_session.folder_id")
                ->select(["folder.id", "folder.name", "folder_session.session_id"])
                ->andWhere(["folder.user_id" => $authorisation->id]);

            $query->leftJoin(['folder' => $subQueryFolder], "folder.session_id = session.id")
                ->select(["folder.name AS folder_name", "folder.id AS folder_id"]);
        }
        $query->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->order($sortConditions);

        return $query;
    }

    /**
     * get all used session subjects
     * @return array list of session subjects
     * @throws GenericException
     */
    public function getTags(): array
    {
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = [
            "session_permission.user_id" => $authorisation->id,
            "session_permission.user_type" => $authorisation->type
        ];

        $query = $this->queryFactory->newSelect('session_tag');
        $query->select(["session_tag.name as tag"])
            ->innerJoin("session_permission", "session_permission.session_id = session_tag.session_id")
            ->andWhere($authorisation_conditions)
            ->distinct(["session_tag.name"]);

        $rows = $query->execute()->fetchAll("assoc");
        if (is_array($rows) and sizeof($rows) > 0) {
            return array_column($rows, "tag");
        }
        return [];
    }

    /**
     * Has entity changes
     * @param array $conditions The WHERE conditions to add with AND.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function hasChangesByConditions(array $conditions = []): ModificationData
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = [
            "session_permission.user_id" => $authorisation->id,
            "session_permission.user_type" => $authorisation->type
        ];
        if (is_null($authorisation->id)) {
            $authorisation_conditions = [
                "allow_anonymous" => 1,
            ];
        } else {
            $query->innerJoin("session_permission", "session_permission.session_id = session.id");
        }
        $query->select(["timestamp"])
            ->andWhere($authorisation_conditions);
        if (sizeof($conditions) > 0) {
            $query->andWhere($conditions);
        }
        $query->order(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Has changes for the parent ID
     * @param string $parentId The entity parent ID.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function lastModificationByParentId(string $parentId): ModificationData
    {
        return $this->lastModificationByConditions([]);
    }

    /**
     * Get session infos
     * @param SessionData $data Session data
     */
    protected function addResultProperties(SessionData $data): void
    {
        $query = $this->queryFactory->newSelect("topic");
        $query->select(["COUNT(DISTINCT(topic.id)) AS TOPIC_COUNT", "COUNT(task.id) AS TASK_COUNT"])
            ->leftJoin("task", "task.topic_id = topic.id")
            ->andWhere([
                "topic.session_id" => $data->id
            ]);
        $rows = $query->execute()->fetch();
        $reader = new ArrayReader($rows);
        $data->topicCount = $reader->findInt("0") ?? 0;
        $data->taskCount = $reader->findInt("1") ?? 0;
    }

    /**
     * Get session infos modification
     * @param int $sessionId Session data
     * @return ModificationData Modification Data
     */
    private function getInfosModification(int $sessionId): ModificationData
    {
        $query = $this->queryFactory->newSelect("topic");
        $query->select(["timestamp"])
            ->andWhere([
                "topic.session_id" => $sessionId
            ])
            ->order(["timestamp" => "DESC"]);
        $topicTimestamp = $this->getLastModificationTimestamp($query);
        $query = $this->queryFactory->newSelect("topic");
        $query->select(["task.timestamp"])
            ->leftJoin("task", "task.topic_id = topic.id")
            ->andWhere([
                "topic.session_id" => $sessionId
            ])
            ->order(["timestamp" => "DESC"]);
        $taskTimestamp = $this->getLastModificationTimestamp($query);
        return new ModificationData([
            "lastModification" => max($topicTimestamp->lastModification, $taskTimestamp->lastModification),
            "callTimestamp" => min($topicTimestamp->callTimestamp, $taskTimestamp->callTimestamp),
            "rowCount" => $topicTimestamp->rowCount + $taskTimestamp->rowCount
        ]);
    }

    /**
     * Get entity by ID.
     * @param string $id The entity ID.
     * @return SessionData|null The result entity.
     * @throws GenericException
     */
    public function getById(string $id): ?SessionData
    {
        $result = $this->get([
            "session.id" => $id
        ]);
        if (!is_object($result)) {
            throw new DomainException("Entity $this->entityName not found");
        }
        return $result;
    }

    /**
     * Get list of entities for the parent ID.
     * @param string $parentId The entity parent ID.
     * @return array<SessionData> The result entity list.
     * @throws GenericException
     */
    public function getAll(string $parentId): array
    {
        return $this->getList();
    }

    /**
     * Get list all public template sessions.
     * @param bool $findTemplates If true: find templates, if false: find public sessions.
     * @return array<SessionData> The result entity list.
     * @throws GenericException
     */
    public function getPublicSessions(bool $findTemplates = true): array
    {
        $sortConditions = ["title"];
        $authorisation_conditions = [
            "visibility" => $findTemplates ? SessionVisibilityType::TEMPLATE : SessionVisibilityType::PUBLIC
        ];

        $query = $this->queryFactory->newSelect($this->getEntityName())->select(["*"])
            ->andWhere($authorisation_conditions)
            ->order($sortConditions);

        return $this->fetchList($query);
    }

    /**
     * Get list of entities for the connection keys.
     * @param array $keys The entity connection keys.
     * @return array<SessionData> The result entity list.
     * @throws GenericException
     */
    public function getListByKeys(array $keys): array
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["connection_key", "title"])
            ->andWhere(["expiration_date >= current_timestamp()"])
            ->whereInList("connection_key", $keys);

        $rows = $query->execute()->fetchAll("assoc");
        if (is_array($rows) and sizeof($rows) > 0) {
            $result = [];
            foreach ($rows as $resultItem) {
                array_push($result, new SessionInfo($resultItem));
            }
            return $result;
        }
        return [];
    }

    /**
     * Get last modification date of entities for the connection keys.
     * @param array $keys The entity connection keys.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function getListByKeysModification(array $keys): ModificationData
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["timestamp"])
            ->andWhere(["expiration_date >= current_timestamp()"])
            ->whereInList("connection_key", $keys)
            ->order(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Get list of participants for the session ID.
     * @param string $sessionId The session ID.
     * @return array<ParticipantInfoData> The result entity list.
     */
    public function getParticipants(string $sessionId): array
    {
        $subQueryCountIdeas = $this->queryFactory->newSelect("idea")
            ->select(["idea.participant_id", "COUNT(idea.id) AS idea_count"])
            ->innerJoin("participant", "idea.participant_id = participant.id")
            ->andWhere(["participant.session_id" => $sessionId])
            ->group(["idea.participant_id"]);
        $subQueryCountVotes = $this->queryFactory->newSelect("vote")
            ->select(["vote.participant_id", "COUNT(vote.id) AS vote_count"])
            ->innerJoin("participant", "vote.participant_id = participant.id")
            ->andWhere(["participant.session_id" => $sessionId])
            ->group(["vote.participant_id"]);

        $query = $this->queryFactory->newSelect("participant");
        $query->select(["participant.*", "idea_count", "vote_count"])
            ->join([
                "idea" => [
                    "table" => $subQueryCountIdeas,
                    "type" => "LEFT",
                    "conditions" => [
                        "idea.participant_id = participant.id",
                    ]
                ]
            ])
            ->join([
                "vote" => [
                    "table" => $subQueryCountVotes,
                    "type" => "LEFT",
                    "conditions" => [
                        "vote.participant_id = participant.id",
                    ]
                ]
            ])
            ->andWhere([
                "participant.session_id" => $sessionId,
            ])
            // moderator participants (authors of moderator content) are not listed as participants
            ->andWhere(function ($exp) {
                return $exp->notExists(
                    $this->queryFactory->newSelect("session_role")
                        ->select(["session_role.participant_id"])
                        ->where(function ($inner) {
                            return $inner->equalFields("session_role.participant_id", "participant.id");
                        })
                );
            })
            ->order(["participant.timestamp" => "DESC"]);

        return $this->fetchList($query, ParticipantInfoData::class);
    }

    /**
     * Get last modification date of participants for the session ID.
     * @param string $sessionId The session ID.
     * @return ModificationData Modification Data
     */
    public function getParticipantsModification(string $sessionId): ModificationData
    {
        $query = $this->queryFactory->newSelect("participant");
        $query->select(["participant.timestamp"])
            ->andWhere([
                "session_id" => $sessionId,
            ])
            ->order(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Insert session row.
     * @param object $data The session data
     * @param bool $insertDependencies If false, ignore insertDependencies function
     * @return object|null The new session
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        if (!isset($data->connectionKey)) {
            $data->connectionKey = $this->generateNewConnectionKey("connection_key");
        }
        $data->creationDate = date("Y-m-d");
        return $this->genericInsert($data, $insertDependencies);
    }

    /**
     * Update entity row.
     * @param object|array $data The entity to change.
     * @return object|null The result entity.
     * @throws GenericException
     */
    public function update(object|array $data): ?object
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->role != UserRoleType::ADMIN) {
            unset($data->visibility);
        }
        return $this->genericUpdate($data);
    }

    /**
     * Include dependent data.
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter)) {
            $this->insertOwnerRole($id, $parameter->userId);

            $tags = $parameter->tags ?? [];
            foreach ($tags as $tag) {
                $this->queryFactory->newInsert("session_tag", [
                    "session_id" => $id,
                    "name" => $tag
                ])->execute();
            }

            if (isset($parameter->folderId)) {
                $authorisation = $this->getAuthorisation();
                $existCount = $this->queryFactory->newSelect("folder")
                    ->select([1])
                    ->andWhere(["id" => $parameter->folderId, "user_id" => $authorisation->id])
                    ->execute()->rowCount();
                if ($existCount === 1) {
                    $this->queryFactory->newInsert("folder_session", [
                        "folder_id" => $parameter->folderId,
                        "session_id" => $id
                    ])->execute();
                }
            }
        }
    }

    private function insertOwnerRole(string $sessionId, string $userId): void
    {
        $participantRepository = new ParticipantRepository($this->queryFactory);
        $participantRepository->setAuthorisation($this->getAuthorisation());
        // default avatar of the owner
        $participant = $participantRepository->insertModerator($sessionId, "#000000", "user-tie");

        $this->queryFactory->newInsert("session_role", [
            "session_id" => $sessionId,
            "user_id" => $userId,
            "participant_id" => $participant->id,
            "role" => strtoupper(SessionRoleType::OWNER)
        ])->execute();
    }

    /**
     * Update dependent data.
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function updateDependencies(string $id, array|object|null $parameter): void
    {
        if (property_exists($parameter, "tags")) {
            $tags = $parameter->tags ?? [];
            $query = $this->queryFactory->newDelete("session_tag")
                ->andWhere(["session_id" => $id]);
            if (sizeof($tags) > 0) {
                $query->whereNotInList("name", $tags);
            }
            $query->execute();

            $query = $this->queryFactory->newSelect("session_tag")
                ->select(["name"])
                ->andWhere(["session_id" => $id]);
            if (sizeof($tags) > 0) {
                $query->whereInList("name", $tags);
            }
            $rows = $query->execute()
                ->fetchAll("assoc");
            $existingTags = array_column($rows, "name");

            $newTags = array_diff($tags, $existingTags);
            foreach ($newTags as $tag) {
                $this->queryFactory->newInsert("session_tag", [
                    "session_id" => $id,
                    "name" => $tag
                ])->execute();
            }
        }

        if (isset($parameter->folderId)) {
            $existCount = $this->queryFactory->newSelect("folder_session")
                ->select([1])
                ->andWhere(["session_id" => $id, "folder_id" => $parameter->folderId])
                ->execute()->rowCount();
            if ($existCount > 0) {
                // if folder already exists, do not insert again
                return;
            }
            $this->queryFactory->newDelete("folder_session")
                ->andWhere(["session_id" => $id])
                ->execute();

            $authorisation = $this->getAuthorisation();
            $existCount = $this->queryFactory->newSelect("folder")
                ->select([1])
                ->andWhere(["id" => $parameter->folderId, "user_id" => $authorisation->id])
                ->execute()->rowCount();
            if ($existCount === 1) {
                $this->queryFactory->newInsert("folder_session", [
                    "folder_id" => $parameter->folderId,
                    "session_id" => $id
                ])->execute();
            }
        } elseif (property_exists($parameter, "folderId")) {
            // if no folder is set, delete all folder_session entries
            $this->queryFactory->newDelete("folder_session")
                ->andWhere(["session_id" => $id])
                ->execute();
        }
    }

    /**
     * Delete dependent data.
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $query = $this->queryFactory->newSelect("participant");
        $query->select(["id"]);
        $query->andWhere(["session_id" => $id]);

        $result = $query->execute()->fetchAll("assoc");
        if (is_array($result)) {
            $participant = new ParticipantRepository($this->queryFactory);
            foreach ($result as $resultItem) {
                $participantId = $resultItem["id"];
                $participant->deleteById($participantId);
            }
        }

        $query = $this->queryFactory->newSelect("topic");
        $query->select(["id"]);
        $query->andWhere(["session_id" => $id]);

        $result = $query->execute()->fetchAll("assoc");
        if (is_array($result)) {
            $topic = new TopicRepository($this->queryFactory);
            foreach ($result as $resultItem) {
                $topicId = $resultItem["id"];
                $topic->deleteById($topicId);
            }
        }

        $this->queryFactory->newDelete("room")
            ->andWhere(["session_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("session_role")
            ->andWhere(["session_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("session_tag")
            ->andWhere(["session_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("folder_session")
            ->andWhere(["session_id" => $id])
            ->execute();
    }

    /**
     * Export all session data as spread sheet
     * @param string $id Id of the session to be exported
     * @param string $exportType Export output format
     * @return ExportData | null string converted export data
     * @throws Exception|\PhpOffice\PhpSpreadsheet\Exception
     */
    public function export(string $id, string $exportType): ExportData | null
    {
        $path = "export";
        if (!is_dir($path)) {
            mkdir($path);
        }
        $path = $path . DIRECTORY_SEPARATOR . $id;
        if (!is_dir($path)) {
            mkdir($path);
        } else {
            $files = glob($path . DIRECTORY_SEPARATOR . "*", GLOB_MARK);
            foreach ($files as $file) {
                if (!is_dir($file)) {
                    unlink($file);
                }
            }
        }
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        //get topics
        $query = $this->queryFactory->newSelect("topic");
        $query->select(["id"])
            ->andWhere(["session_id" => $id])
            ->order("order");
        $rows = $query->execute()->fetchAll("assoc");
        if (is_array($rows) and sizeof($rows) > 0) {
            $topic = new TopicRepository($this->queryFactory);
            $topic->setAuthorisation($this->getAuthorisation());
            $topicList = array_column($rows, "id");
            foreach ($topicList as $index => $detailId) {
                $topic->fillSpreadsheet($spreadsheet, $detailId, $path);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        $url = null;
        switch (strtolower($exportType)) {
            case ExportType::XLSX:
                $url = $path . DIRECTORY_SEPARATOR . "session-export-$id.xlsx";
                $writer = new Xlsx($spreadsheet);
                $writer->save($url);
                break;
            case ExportType::XLS:
                $url = $path . DIRECTORY_SEPARATOR . "session-export-$id.xls";
                $writer = new Xls($spreadsheet);
                $writer->save($url);
                break;
            case ExportType::ODS:
                $url = $path . DIRECTORY_SEPARATOR . "session-export-$id.ods";
                $writer = new Ods($spreadsheet);
                $writer->save($url);
                break;
        }

        return new ExportData($url, $path);
    }

    /**
     * Check if there is something to export
     * @param string $id Id of the topic to be exported
     * @return bool If true, export is valid
     */
    public function hasExportData(string $id): bool
    {
        $query = $this->queryFactory->newSelect("topic");
        $query->select(["*"])
            ->andWhere(["session_id" => $id]);
        return $query->execute()->count() > 0;
    }

    /**
     * Convert to array.
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        $result = [
            "id" => $data->id ?? null,
            "title" => $data->title ?? null,
            "description" => $data->description ?? null,
            "theme" => $data->theme ?? null,
            "connection_key" => $data->connectionKey ?? null,
            "public_screen_task_id" => $data->publicScreenTaskId ?? null,
            "max_participants" => $data->maxParticipants ?? null,
            "topic_activation" => $data->topicActivation ?? null,
            "visibility" => $data->visibility ?? null, // database default: private
            "allow_anonymous" => isset($data->allowAnonymous) ?
                $this->convertBoolToTinyInt($data->allowAnonymous) :
                null,
            "calculate_points" => isset($data->calculatePoints) ?
                $this->convertBoolToTinyInt($data->calculatePoints) :
                null,
            "start_points" => $data->startPoints ?? null,
            "allow_participant_customization" => isset($data->allowParticipantCustomization) ?
                $this->convertBoolToTinyInt($data->allowParticipantCustomization) :
                null,
            "expiration_date" => $data->expirationDate ?? null,
        ];

        if (property_exists($data, "creationDate")) {
            $result["creation_date"] = $data->creationDate;
        }

        return $result;
    }

    /**
     * Sets the active session task displayed on the public screen.
     * @param string $sessionId The session id to be updated.
     * @param string|null $taskId The active task id on the public screen.
     * @return object|null The updated session.
     * @throws GenericException
     */
    public function setPublicScreen(string $sessionId, ?string $taskId): object|null
    {
        $row = [
            "id" => $sessionId,
            "public_screen_task_id" => $taskId
        ];
        return $this->update($row);
    }

    /**
     * Evaluates whether there is a valid module for the task to be set.
     * @param string $sessionId The session id to be updated.
     * @param string $taskId The active task id on the public screen.
     * @return bool true if the task is valid
     */
    public function isPossiblePublicScreenTask(string $sessionId, string $taskId): bool
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["task.id"])
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->andWhere([
                "task.id" => $taskId,
                "topic.session_id" => $sessionId
            ]);

        return $query->execute()->count() > 0;
    }

    /**
     * Check custom connection key.
     * @param string $connectionKey custom connection key
     * @return bool key is usable
     */
    public function isConnectionKeyFree(string $connectionKey): bool
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select("id")->andWhere(["connection_key" => $connectionKey]);
        if ($query->execute()->fetch("assoc")) {
            return false;
        }
        return true;
    }

    /**
     * Get the active session task displayed on the public screen.
     * @param string $sessionId The session id.
     * @return object|null The result entity.
     */
    public function getPublicScreen(string $sessionId): ?object
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["task.*", "topic.order as topic_order"])
            ->innerJoin("session", "task.id = session.public_screen_task_id")
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->andWhere([
                "session.id" => $sessionId
            ]);

        $result = $this->fetchData($query, TaskData::class);

        if (is_array($result)) {
            if (sizeof($result) > 0) {
                $result = $result[0];
            } else {
                $result = null;
            }
        }

        if (is_object($result)) {
            $this->addModuleData($result);
        }
        return $result;
    }

    /**
     * Get the active session task displayed on the public screen.
     * @param string $sessionId The session id.
     * @return ModificationData Modification Data
     */
    public function getPublicScreenModification(string $sessionId): ModificationData
    {
        $query = $this->queryFactory->newSelect("task");
        $query->select(["task.timestamp"])
            ->innerJoin("session", "task.id = session.public_screen_task_id")
            ->andWhere([
                "session.id" => $sessionId
            ])
            ->order(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Get list of connected modules
     * @param TaskData $data Task data
     */
    private function addModuleData(TaskData $data): void
    {
        $moduleRepository = new ModuleRepository($this->queryFactory);
        $data->modules = $moduleRepository->getAll($data->id);
    }

    /**
     * create session from Template.
     * @param object $data The session data
     * @return object|null The new session
     */
    public function createFromTemplate(object $data): ?object
    {
        $templateId = $data->templateId;
        if (!isset($data->connectionKey)) {
            $data->connectionKey = $this->generateNewConnectionKey("connection_key");
        }
        $data->creationDate = date("Y-m-d");
        $data->publicScreenTaskId = null;
        $data->visibility = "private";

        $data->id = uuid_create();

        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->formatDatabaseInput($data);
        $row = $this->unsetUnused($row, $usedKeys);

        $itemCount = $this->queryFactory->newInsert($this->getEntityName(), $row)
            ->execute()->rowCount();

        if ($itemCount > 0) {
            $batchId = uuid_create();
            $this->queryFactory->newInsert(
                'clone_helper',
                [
                    'batch_id' => $batchId,
                    'target_id' => $data->id,
                    'source_id' => $templateId,
                    'table_name' => $this->getEntityName()
                ]
            )->execute();
            $this->cloneDependencies($templateId, $data->id, $batchId, false);

            return $this->getById($data->id);
        }
        return (object)[];
    }

    /**
     * Clone entity row.
     * @param string $oldId Old table primary key
     * @param string | null $newParentId New parent key value to be inserted
     * @param bool $cloneDependencies If false, ignore cloneDependencies function
     * @param string | null $batchId The batch id the clone belongs to
     * @param bool $fromTemplate If true, clone from template. If false, clone from own session.
     * @return string | null The new created entity id
     */
    public function clone(
        string $oldId,
        ?string $newParentId = null,
        bool $cloneDependencies = true,
        ?string &$batchId = null,
        bool $fromTemplate = false
    ): ?string {
        $connectionKey = $this->generateNewConnectionKey("connection_key");
        $parentIdColumn = ["connection_key", "expiration_date", "creation_date", "visibility"];
        $newParentId = [
            $connectionKey,
            (new DateTime())->modify('+1 month')->format("Y-m-d"),
            date("Y-m-d"),
            "private"
        ];
        $newId = $this->queryFactory->newClone(
            $this->getEntityName(),
            ["id" => $oldId],
            $this->cloneColumns(),
            $parentIdColumn,
            $newParentId
        );

        if ($newId) {
            $batchId = uuid_create();
            $this->queryFactory->newInsert(
                'clone_helper',
                [
                    'batch_id' => $batchId,
                    'target_id' => $newId,
                    'source_id' => $oldId,
                    'table_name' => $this->getEntityName()
                ]
            )->execute();

            if ($cloneDependencies) {
                $this->cloneDependencies($oldId, $newId, $batchId, !$fromTemplate);
            }
        }
        return $newId;
    }

    /**
     * Include dependent data.
     * @param string $oldId Old table primary key
     * @param string $newId Old table primary key
     * @param string $batchId The batch id the clone belongs to
     * @param bool $cloneRoles Clone roles
     * @return void
     */
    protected function cloneDependencies(string $oldId, string $newId, string $batchId, bool $cloneRoles = true): void
    {
        $authorisation = $this->getAuthorisation();
        if ($cloneRoles) {
            $sessionRoleRepository = new SessionRoleRepository($this->queryFactory);
            $sessionRoleRepository->setAuthorisation($authorisation);
            $sessionRoleRepository->clone(
                $oldId,
                $newId,
                false
            );
        } else {
            $this->insertOwnerRole($newId, $authorisation->id);
        }

        $this->queryFactory->newClone(
            "session_tag",
            ["session_id" => $oldId],
            ["name"],
            "session_id",
            $newId,
            false
        );

        $topics = array_column(
            $this->queryFactory->newSelect("topic")
                ->select([
                    "id"
                ])
                ->andWhere([
                    "session_id" => $oldId,
                ])
                ->execute()
                ->fetchAll("assoc"),
            "id"
        );
        if (sizeof($topics) > 0) {
            $topicRepository = new TopicRepository($this->queryFactory);
            $topicRepository->setAuthorisation($authorisation);
            foreach ($topics as $topicId) {
                $topicRepository->clone($topicId, $newId, true, $batchId);
            }
        }

        $rooms = array_column(
            $this->queryFactory->newSelect("room")
                ->select([
                    "id"
                ])
                ->andWhere([
                    "session_id" => $oldId,
                ])
                ->execute()
                ->fetchAll("assoc"),
            "id"
        );
        if (sizeof($rooms) > 0) {
            $roomRepository = new RoomRepository($this->queryFactory);
            $roomRepository->setAuthorisation($authorisation);
            foreach ($rooms as $roomId) {
                $roomRepository->clone($roomId, $newId, true, $batchId);
            }
        }

        $tasks = array_column(
            $this->queryFactory->newSelect("task")
                ->select([
                    "task.id",
                ])
                ->innerJoin("topic", "topic.id = task.topic_id")
                ->andWhere([
                    "topic.session_id" => $newId,
                ])
                ->execute()
                ->fetchAll("assoc"),
            "id"
        );
        if (sizeof($tasks) > 0) {
            $taskRepository = new TaskRepository($this->queryFactory);
            $taskRepository->setAuthorisation($authorisation);
            foreach ($tasks as $taskId) {
                $taskRepository->correctParameter($taskId, $batchId);
            }
        }

        $this->cleanupCloneHelper($batchId);
    }

    /**
     * List of columns to be cloned
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "title",
            "description",
            "theme",
            "max_participants",
            "topic_activation",
            "allow_anonymous",
            "calculate_points",
            "start_points",
            "allow_participant_customization"
        ];
    }
}
