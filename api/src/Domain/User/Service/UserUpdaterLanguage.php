<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Service\BaseManipulationServiceTrait;

/**
 * Service.
 */
final class UserUpdaterLanguage
{
    use BaseManipulationServiceTrait;
    use UserServiceTrait;

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @return object Repository answer.
     */
    protected function serviceExecution(
        array $data,
    ): object {
        $this->repository->updateLanguage($data["language"]);

        return (object)[
            "state" => "Success",
            "message" => "The language has successfully updated.",
        ];
    }
}
