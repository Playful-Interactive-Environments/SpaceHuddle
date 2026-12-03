<?php

namespace App\Domain\TaskState\Service;

use App\Domain\Base\Service\ServiceUpdaterTrait;

/**
 * Mark a participant as winner of a task (e.g. raffle).
 */
class TaskStateWinnerUpdater
{
    use ServiceUpdaterTrait;
    use TaskStateTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array<string, mixed> $data Data to be verified.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateWinner($data);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(array $data): array|object|null
    {
        return $this->repository->setWinner(
            $data["taskId"],
            $data["participantId"],
            $data["parameter"] ?? null,
            !array_key_exists("hasWon", $data) || (bool)$data["hasWon"]
        );
    }
}
