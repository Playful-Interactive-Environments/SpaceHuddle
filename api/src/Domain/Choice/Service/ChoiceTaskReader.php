<?php

namespace App\Domain\Choice\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Read all choices of the questions of a task.
 */
class ChoiceTaskReader
{
    use ServiceReaderTrait;
    use ChoiceServiceTrait;

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(array $data): array|object|null
    {
        return $this->repository->getAllForTask($data["taskId"] ?? "");
    }
}
