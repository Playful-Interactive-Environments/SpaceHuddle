<?php

namespace App\Domain\RoomMember\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ServiceCreatorTrait;
use App\Domain\Base\Service\ServiceDeleterTrait;
use App\Domain\Idea\Type\IdeaState;

/**
 * Delete session role service.
 */
class RoomMemberCreatorOwn
{
    use ServiceCreatorTrait;
    use RoomMemberServiceTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     * @param array $data Data to be verified.
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        // Input validation
        $this->validator->createValidatorOwn($data);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @return array|object|null Repository answer.
     * @throws GenericException
     */
    protected function serviceExecution(
        array $data
    ): array|object|null {
        $roomId = $data["roomId"];
        $this->repository->insertOwn($roomId);

        return (object)[
            "state" => "Success",
            "message" => "Room member was successfully inserted."
        ];
    }
}
