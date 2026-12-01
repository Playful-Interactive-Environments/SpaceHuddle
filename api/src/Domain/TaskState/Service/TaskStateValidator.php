<?php

namespace App\Domain\TaskState\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Idea\Type\IdeaSortOrder;
use App\Domain\TaskState\Repository\TaskStateRepository;
use App\Factory\ValidationFactory;
use Selective\Validation\Exception\ValidationException;
use Selective\Validation\ValidationResult;

/**
 * Selection validation service.
 */
class TaskStateValidator
{
    use ValidatorTrait{
        ValidatorTrait::validateUpdate as private validateUpdateGeneric;
    }

    /**
     * The constructor.
     *
     * @param TaskStateRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(TaskStateRepository $repository, ValidationFactory $validationFactory)
    {
        $this->setUp($repository, $validationFactory);
    }

    /**
     * Validate update.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateUpdate(array $data): void
    {
        $this->validateEntity($data, newRecord: false);
    }

    /**
     * Validate setting a winner.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateWinner(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("taskId", "Empty: This field cannot be left empty")
                ->requirePresence("taskId", message: "Required: This field is required")
                ->notEmptyString("participantId", "Empty: This field cannot be left empty")
                ->requirePresence("participantId", message: "Required: This field is required")
        );
    }
}
