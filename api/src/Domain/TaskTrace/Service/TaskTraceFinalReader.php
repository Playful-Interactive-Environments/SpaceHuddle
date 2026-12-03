<?php

namespace App\Domain\TaskTrace\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Read the last step per participant and idea of a task.
 */
class TaskTraceFinalReader
{
    use ServiceReaderTrait;
    use TaskTraceTrait;

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(array $data): array|object|null
    {
        return $this->repository->getFinalSteps($data["taskId"] ?? "");
    }
}
