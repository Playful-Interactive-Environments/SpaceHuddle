<?php

namespace App\Domain\TaskState\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Read the winners (e.g. raffle) of a task.
 */
class TaskStateWinnerReader
{
    use ServiceReaderTrait;
    use TaskStateTrait;

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(array $data): array|object|null
    {
        return $this->repository->getWinners($data["taskId"] ?? "");
    }
}
