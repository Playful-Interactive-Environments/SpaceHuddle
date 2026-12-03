<?php

namespace App\Domain\Media\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class MediaReader
{
    use ServiceReaderTrait;
    use MediaServiceTrait;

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
        $urlParameterName = array_key_first($data);
        if (str_ends_with($urlParameterName, "Id")) {
            $parentId = $data[$urlParameterName];

            // Fetch data from the database
            return $this->repository->getTableMedia(substr($urlParameterName, 0, -2), $parentId);
        }

        return null;
    }
}
