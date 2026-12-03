<?php

namespace App\Domain\Task\Service;

use App\Domain\Base\Service\BaseManipulationServiceTrait;

/**
 * Delete the test data of moderators (votes, choices, level traces and results, task states) of a task,
 * so the moderators can test the task again.
 */
class TaskModeratorDataDeleter
{
    use BaseManipulationServiceTrait;
    use TaskServiceTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array<string, mixed> $data Data to be verified.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateExists((string)($data["taskId"] ?? ""));
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(array $data): array|object|null
    {
        $count = $this->repository->deleteModeratorData($data["taskId"]);

        return (object)[
            "state" => "Success",
            "message" => "$count moderator test entries were deleted.",
            "count" => $count,
        ];
    }
}
