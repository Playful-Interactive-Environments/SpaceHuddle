<?php

namespace App\Domain\SessionRole\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\MailTokenTrait;
use App\Domain\Base\Service\ServiceCreatorTrait;

/**
 * Topic create service.
 */
class SessionRoleCreator
{
    use ServiceCreatorTrait;
    use SessionRoleServiceJwtTrait;
    use MailTokenTrait;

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
        $email = $data["username"];
        $sessionId = $data["sessionId"];
        $sessionName = $this->repository->getSessionName($sessionId);
        // Insert entity and get new ID
        $result = $this->repository->insert((object)$data);

        if ($result->invited) {
            $this->sendMailWithTokenUrl(
                $email,
                "You have been invited to a session in #application",
                "Click this link to confirm the invitation.",
                "confirm invitation",
                "invite",
                "invite",
            );
        } else {
            $this->sendMailWithUrl(
                $email,
                "You have been activated as co-moderator for a new session on #application",
                "Log in to join the session.",
                $sessionName,
                "session",
                $sessionId
            );
        }

        return $result;
    }
}
