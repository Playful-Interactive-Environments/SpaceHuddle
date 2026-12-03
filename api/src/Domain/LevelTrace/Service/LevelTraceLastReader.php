<?php

namespace App\Domain\LevelTrace\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Service to read all session roles for one session.
 */
class LevelTraceLastReader
{
    use ServiceSingleReaderTrait;
    use LevelTraceTrait;

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @throws GenericException
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(
        array $data,
    ): array|object|null {
        if (array_key_exists("levelId", $data)) {
            $taskId = $data["levelId"];

            return $this->repository->getLast($taskId);
        }

        return null;
    }
}
