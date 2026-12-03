<?php

namespace App\Domain\TaskTrace\Service;

use App\Domain\Base\Service\ServiceUpdaterTrait;

/**
 * Update a run or step of the task.
 */
class TaskTraceUpdater
{
    use ServiceUpdaterTrait;
    use TaskTraceTrait;

    /**
     * Validation.
     *
     * @param array<string, mixed> $data Input data from the request.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateUpdate($data);
    }
}
