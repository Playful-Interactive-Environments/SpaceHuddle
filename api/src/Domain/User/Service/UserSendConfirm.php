<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\BaseBodyServiceTrait;
use App\Domain\Base\Service\MailTokenTrait;

/**
 * Service.
 */
final class UserSendConfirm
{
    use BaseBodyServiceTrait;
    use UserServiceJwtTrait;
    use MailTokenTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array $data Data to be verified.
     * @throws GenericException
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateUsernameExists($data["email"]);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @throws GenericException
     * @return array Repository answer.
     */
    protected function serviceExecution(
        array $data,
    ): array {
        // Insert user and get new user ID
        $result = $this->repository->getUserByName($data["email"]);

        $this->sendMailWithTokenUrl(
            $result->username,
            "Confirm your email for #application",
            "Click this link to confirm your email.",
            "confirm email",
            "confirm",
            "confirm"
        );

        return [
            "message" => "Successful send mail",
            "expiresIn" => $this->jwtAuth->getLifetime(),
        ];
    }
}
