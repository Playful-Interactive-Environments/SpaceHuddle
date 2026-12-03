<?php

namespace App\Domain\Folder\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class FolderReader
{
    use ServiceReaderTrait;
    use FolderServiceTrait;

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
        $parentId = $data["parentId"] ?? null;

        return $this->repository->getAll($parentId);
    }
}
