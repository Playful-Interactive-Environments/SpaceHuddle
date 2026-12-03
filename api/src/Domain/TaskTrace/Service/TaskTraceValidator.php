<?php

namespace App\Domain\TaskTrace\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\TaskTrace\Repository\TaskTraceRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Validation of task traces.
 */
class TaskTraceValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param TaskTraceRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation factory
     */
    public function __construct(TaskTraceRepository $repository, ValidationFactory $validationFactory)
    {
        $this->setUp($repository, $validationFactory);
    }

    /**
     * Create validator.
     *
     * @return Validator The validator
     */
    protected function createValidator(): Validator
    {
        return $this->validationFactory->createValidator()
            ->requirePresence("taskId", message: "Required: This field is required")
            ->notEmptyString("id", "Empty: This field cannot be left empty")
            ->requirePresence("id", "update", "Required: This field is required");
    }

    /**
     * Validate update (the trace is checked by the repository).
     *
     * @param array<string, mixed> $data The data
     * @return void
     */
    public function validateUpdate(array $data): void
    {
        $this->validateEntity($data, newRecord: false);
    }
}
