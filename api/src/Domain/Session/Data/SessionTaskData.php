<?php

namespace App\Domain\Session\Data;

use Selective\ArrayReader\ArrayReader;

/**
 * Progress of a task in the session overview.
 *
 * @OA\Schema(description="Progress of a task in the session overview")
 */
final class SessionTaskData
{
    /**
     * The type of the task.
     *
     * @var string
     * @OA\Property(ref="#/components/schemas/TaskType")
     */
    public string $taskType;

    /**
     * Can participants work on the task at the moment?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $isActive;

    /**
     * Was the task already used, i.e. opened by a participant or, for tasks of the
     * moderator (selection, categorisation), have ideas been assigned?
     *
     * @var bool
     * @OA\Property()
     */
    public bool $hasResults;

    /**
     * Creates a new session task.
     *
     * @param array<string, mixed> $data Task data.
     */
    public function __construct(array $data = [])
    {
        $reader = new ArrayReader($data);
        $this->taskType = strtoupper($reader->findString("task_type") ?? "");
        $this->isActive = $reader->findBool("is_active") ?? false;
        $this->hasResults = $reader->findBool("has_results") ?? false;
    }
}
