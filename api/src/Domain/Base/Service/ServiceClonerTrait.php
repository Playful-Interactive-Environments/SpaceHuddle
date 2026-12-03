<?php

namespace App\Domain\Base\Service;

use App\Domain\Base\Repository\GenericException;
use PhpOffice\PhpSpreadsheet\Writer\Exception;

/**
 * Description of the common insert service functionality.
 */
trait ServiceClonerTrait
{
    use BaseManipulationServiceTrait;

    /**
     * Validates whether the transferred data is suitable for the service.
     *
     * @param array $data Data to be verified.
     * @throws GenericException
     * @return void
     */
    protected function serviceValidation(array $data): void
    {
        // Input validation
        $this->validator->validateExists($data["id"]);
    }

    /**
     * Executes the repository instructions assigned to the service.
     *
     * @param array $data Input data from the request.
     *
     * @throws GenericException|Exception
     * @return object|null The newly created entity.
     */
    protected function serviceExecution(
        array $data,
    ): ?object {
        // Clone an entity by its ID and return the new ID
        $id = $this->repository->clone($data["id"]);
        $result = (object)json_decode("{\"id\": \"$id\"}");

        return $result;
        // return $this->repository->clone($data["id"], $data["userId"], null);
    }
}
