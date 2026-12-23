<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Service\BaseManipulationServiceTrait;
use App\Domain\User\Data\SessionFilterData;

/**
 * Stores the session filter of the logged-in user.
 */
final class SessionFilterUpdater
{
    use BaseManipulationServiceTrait;
    use UserServiceTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array $data Data to be verified.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateSessionFilter($data);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @return SessionFilterData The filter.
     */
    protected function serviceExecution(
        array $data,
    ): SessionFilterData {
        return $this->repository->updateSessionFilter(new SessionFilterData($data));
    }
}
