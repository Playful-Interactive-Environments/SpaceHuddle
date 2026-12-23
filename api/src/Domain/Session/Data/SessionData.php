<?php

namespace App\Domain\Session\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Describes a session.
 *
 * @OA\Schema(description="session description")
 */
class SessionData
{
    /**
     * The entity ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $id = null;

    /**
     * The session title.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $title;

    /**
     * The session description.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $description;

    /**
     * The entity folder ID.
     *
     * @var string|null
     * @OA\Property(example="uuid")
     */
    public ?string $folderId = null;

    /**
     * The entity folder name.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $folderName = null;

    /**
     * The session tags.
     *
     * @var array<string>
     * @OA\Property(
     *        type="array",
     *        @OA\Items(
     *          type="string"
     *        )
     *      )
     */
    public array $tags = [];

    /**
     * The different modules used in the tasks of the session ("{task type}.{module name}").
     *
     * @var array<string>
     * @OA\Property(type="array", @OA\Items(type="string", example="playing.coolit"))
     */
    public array $modules = [];

    /**
     * The session theme.
     *
     * @var string|null
     * @OA\Property()
     */
    public ?string $theme;

    /**
     * The key with which the participants can connect to the session.
     *
     * @var string|null
     * @OA\Property(example="ABCD1234")
     */
    public ?string $connectionKey;

    /**
     * Public screen task ID.
     *
     * @var string|null
     * @OA\Property(example=null)
     */
    public ?string $publicScreenTaskId;

    /**
     * What is the maximum number of users allowed to participate in the session?
     *
     * @var int|null
     * @OA\Property(example=1000)
     */
    public ?int $maxParticipants;

    /**
     * The session topic activation type.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/TopicActivation")
     */
    public ?string $topicActivation;

    /**
     * Visibility of the session.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/SessionVisibilityType")
     */
    public ?string $visibility;

    /**
     * Allow everyone to view public screen.
     *
     * @var bool
     * @OA\Property()
     */
    public bool $allowAnonymous;

    /**
     * should the session calculate points for player motivation?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $calculatePoints;

    /**
     * with how many points should the session start?
     *
     * @var int
     * @OA\Property()
     */
    public int $startPoints;

    /**
     * allow the participants to customize their avatar?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $allowParticipantCustomization;

    /**
     * How long is the session valid?
     *
     * @var string|null
     * @OA\Property(format="date")
     */
    public ?string $expirationDate;

    /**
     * When was the session created?
     *
     * @var string|null
     * @OA\Property(format="date")
     */
    public ?string $creationDate;

    /**
     * Role in the session.
     *
     * @var string|null
     * @OA\Property(ref="#/components/schemas/SessionRoleType")
     */
    public ?string $role;

    /**
     * Number of topics assigned to the session.
     *
     * @var int
     * @OA\Property()
     */
    public int $topicCount;

    /**
     * Number of tasks assigned to the session.
     *
     * @var int
     * @OA\Property()
     */
    public int $taskCount;

    /**
     * The tasks of the session in their order (only in the session list, otherwise null).
     *
     * @var array<SessionTaskData>|null
     * @OA\Property(type="array", nullable=true, @OA\Items(ref="#/components/schemas/SessionTaskData"))
     */
    public ?array $tasks = null;

    /**
     * Number of participants without moderators (only in the session list, otherwise null).
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $participantCount = null;

    /**
     * Number of users with a role in the session (only in the session list, otherwise null).
     *
     * @var int|null
     * @OA\Property()
     */
    public ?int $userCount = null;

    /**
     * Creates a new Participant.
     *
     * @param array $data Participant data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->id = $reader->findString("id");
        $this->title = $reader->findString("title");
        $this->description = $reader->findString("description");
        $this->folderId = $reader->findString("folder_id");
        $this->folderName = $reader->findString("folder_name");
        $this->theme = $reader->findString("theme");
        $this->connectionKey = $reader->findString("connection_key");
        $this->publicScreenTaskId = $reader->findString("public_screen_task_id");
        $this->maxParticipants = $reader->findInt("max_participants");
        $this->topicActivation = $reader->findString("topic_activation");
        $this->visibility = $reader->findString("visibility");
        $this->allowAnonymous = $reader->findBool("allow_anonymous") ?? false;
        $this->calculatePoints = $reader->findBool("calculate_points") ?? false;
        $this->startPoints = $reader->findInt("start_points") ?? 0;
        $this->allowParticipantCustomization = $reader->findBool("allow_participant_customization") ?? false;
        $this->expirationDate = $reader->findString("expiration_date");
        $this->creationDate = $reader->findString("creation_date");
        $this->role = $reader->findString("role");
        $this->topicCount = $reader->findInt("topic_count") ?? 0;
        $this->taskCount = $reader->findInt("task_count") ?? 0;

        if (isset($this->role)) {
            $this->role = strtoupper($this->role);
        }
    }
}
