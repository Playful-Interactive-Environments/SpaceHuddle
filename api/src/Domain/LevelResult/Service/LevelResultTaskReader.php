<?php

namespace App\Domain\LevelResult\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Read the results (highscores) of all levels of a task.
 */
class LevelResultTaskReader
{
    use ServiceReaderTrait;
    use LevelResultTrait;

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
