<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\BaseBodyServiceTrait;

/**
 * Service.
 */
final class UserConfirmOther
{
    use BaseBodyServiceTrait;
    use UserServiceJwtTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array $data Data to be verified.
     * @throws GenericException
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validateAdmin($data);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @throws GenericException
     * @return object Repository answer.
     */
    protected function serviceExecution(
        array $data,
    ): object {
        $id = $data["id"];
        $this->repository->confirmUser($id);

        return (object)[
            "state" => "Success",
            "message" => "The email was successfully confirmed.",
        ];
    }
}
