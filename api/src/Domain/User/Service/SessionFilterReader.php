<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Service\ServiceReaderTrait;
use App\Domain\User\Data\SessionFilterData;

/**
 * Reads the session filter of the logged-in user.
 */
final class SessionFilterReader
{
    use ServiceReaderTrait;
    use UserServiceTrait;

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
        return $this->repository->getSessionFilter();
    }
}
