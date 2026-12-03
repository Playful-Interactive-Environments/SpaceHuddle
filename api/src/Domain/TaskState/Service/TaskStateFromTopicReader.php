<?php

namespace App\Domain\TaskState\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all participant states for one topic.
 */
class TaskStateFromTopicReader
{
    use ServiceReaderTrait;
    use TaskStateTrait;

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
        if (array_key_exists("topicId", $data)) {
            $topicId = $data["topicId"];

            return $this->repository->getAllFromTopic($topicId);
        }

        return null;
    }
}
