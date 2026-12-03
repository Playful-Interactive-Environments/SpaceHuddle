<?php

namespace App\Domain\LevelResult\Service;

use App\Domain\Base\Service\ServiceUpdaterTrait;

/**
 * Update the result (highscore) of the acting participant for a level of a task.
 */
class LevelResultTaskUpdater
{
    use ServiceUpdaterTrait;
    use LevelResultTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array<string, mixed> $data Data to be verified.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateUpdate($data);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return array|object|null Repository answer.
     */
    protected function serviceExecution(array $data): array|object|null
    {
        return $this->repository->updateForTask((object)$data);
    }
}
