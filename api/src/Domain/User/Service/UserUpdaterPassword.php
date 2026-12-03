<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\BaseManipulationServiceTrait;

/**
 * Service.
 */
final class UserUpdaterPassword
{
    use BaseManipulationServiceTrait;
    use UserServiceTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array $data Data to be verified.
     * @throws GenericException
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        $this->validator->validatePasswordUpdate($data);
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
        $this->repository->updatePassword((object)$data);

        return (object)[
            "state" => "Success",
            "message" => "The password was successfully updated.",
        ];
    }
}
