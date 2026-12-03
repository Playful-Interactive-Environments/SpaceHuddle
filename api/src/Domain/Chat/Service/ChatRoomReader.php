<?php

namespace App\Domain\Chat\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class ChatRoomReader
{
    use ServiceReaderTrait;
    use ChatServiceTrait;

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
        if (array_key_exists("roomId", $data)) {
            $roomID = $data["roomId"];

            // Fetch data from the database
            return $this->repository->getRoomChat($roomID);
        }

        return null;
    }
}
