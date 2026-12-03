<?php

namespace App\Domain\Infrastructure\Repository;

use App\Domain\Answer\Repository\AnswerRepository;
use App\Domain\Base\Repository\AuthorisationTrait;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\InstantiateTrait;
use App\Domain\Category\Repository\CategoryRepository;
use App\Domain\Chat\Repository\ChatRepository;
use App\Domain\Choice\Repository\ChoiceRepository;
use App\Domain\Folder\Repository\FolderRepository;
use App\Domain\Hierarchy\Repository\HierarchyRepository;
use App\Domain\Idea\Repository\IdeaRepository;
use App\Domain\IdeaTag\Repository\IdeaTagRepository;
use App\Domain\Level\Repository\LevelRepository;
use App\Domain\LevelResult\Repository\LevelResultRepository;
use App\Domain\LevelTrace\Repository\LevelTraceRepository;
use App\Domain\Media\Repository\MediaRepository;
use App\Domain\Module\Repository\ModuleRepository;
use App\Domain\Participant\Repository\ParticipantRepository;
use App\Domain\Question\Repository\QuestionRepository;
use App\Domain\Room\Repository\RoomRepository;
use App\Domain\RoomMember\Repository\RoomMemberRepository;
use App\Domain\Selection\Repository\SelectionRepository;
use App\Domain\Session\Repository\SessionRepository;
use App\Domain\SessionRole\Repository\SessionRoleRepository;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\TaskState\Repository\TaskStateRepository;
use App\Domain\Topic\Repository\TopicRepository;
use App\Domain\Tutorial\Repository\TutorialRepository;
use App\Domain\User\Repository\UserRepository;
use App\Domain\View\Repository\ViewRepository;
use App\Domain\Vote\Repository\VoteRepository;
use App\Factory\QueryFactory;

/**
 * Repository.
 */
class InfrastructureRepository
{
    use AuthorisationTrait;
    use InstantiateTrait;

    protected QueryFactory $queryFactory;
    protected array $repositoryMapping = [
        "session" => SessionRepository::class,
        "topic" => TopicRepository::class,
        "task" => TaskRepository::class,
        "module" => ModuleRepository::class,
        "idea" => IdeaRepository::class,
        "view" => ViewRepository::class,
        "category" => CategoryRepository::class,
        "hierarchy" => HierarchyRepository::class,
        "selection" => SelectionRepository::class,
        "media" => MediaRepository::class,
        "vote" => VoteRepository::class,
        "room" => RoomRepository::class,
        "level" => LevelRepository::class,
        "result" => LevelResultRepository::class,
        "trace" => LevelTraceRepository::class,
        "question" => QuestionRepository::class,
        "answer" => AnswerRepository::class,
        "choice" => ChoiceRepository::class,
        "idea_tag" => IdeaTagRepository::class,
        "session_role" => SessionRoleRepository::class,
        "folder" => FolderRepository::class,
        "parent" => FolderRepository::class,
        "user" => UserRepository::class,
        "participant" => ParticipantRepository::class,
        "state" => TaskStateRepository::class,
        "tutorial" => TutorialRepository::class,
        "member" => RoomMemberRepository::class,
        "chat" => ChatRepository::class,
    ];

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->queryFactory = $queryFactory;
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     *
     * @param string $entityName Name of the database table.
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationRole(string $entityName, ?string $id, ?string $detailEntity = null): ?string
    {
        $repository = $this->copy($this->repositoryMapping[$entityName]);

        return $repository->getAuthorisationRole($id, $detailEntity);
    }

    /**
     * Checks whether the user is authorised to delete the entry with the specified primary key.
     *
     * @param string $entityName Name of the database table.
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationDeleteRole(string $entityName, ?string $id, ?string $detailEntity = null): ?string
    {
        $repository = $this->copy($this->repositoryMapping[$entityName]);

        // The delete role does not depend on the detail entity.
        return $repository->getAuthorisationDeleteRole($id);
    }

    /**
     * Checks whether the user is authorised to read the entry with the specified primary key.
     *
     * @param string $entityName Name of the database table.
     * @param string|null $id Primary key to be checked.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationReadRole(string $entityName, ?string $id): ?string
    {
        $repository = $this->copy($this->repositoryMapping[$entityName]);

        return $repository->getAuthorisationReadRole($id);
    }
}
