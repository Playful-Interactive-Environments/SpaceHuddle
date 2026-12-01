<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\BaseBodyServiceTrait;

/**
 * Service.
 */
final class UserConfirmInvitaton
{
    use BaseBodyServiceTrait;
    use UserServiceJwtTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     * @param array $data Data to be verified.
     * @return void
     * @throws GenericException
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validatePasswordReset($data);
        $token = $data["token"];
        $this->jwtAuth->validateToken($token);
        $tokenData = $this->jwtAuth->createParsedToken($token);
        $email =  $tokenData->claims()->get("username");
        $this->validator->validateUsernameExists($email);
        $action =  $tokenData->claims()->get("action");
        $this->validator->validateTokenAction($action, "invite");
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

        $token = $data["token"];
        $tokenData = $this->jwtAuth->createParsedToken($token);
        $email =  $tokenData->claims()->get("username");
        $user = $this->repository->getUserByName($email);
        $this->repository->confirmInvitation($user->id, (object)$data);

        return (object)[
            "state" => "Success",
            "message" => "The user was successfully confirmed."
        ];
    }
}
