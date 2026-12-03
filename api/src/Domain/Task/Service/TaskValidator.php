<?php

namespace App\Domain\Task\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\Task\Type\TaskType;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Task validation service.
 */
class TaskValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param TaskRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(TaskRepository $repository, ValidationFactory $validationFactory)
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
        $validator = $this->validationFactory->createValidator();

        return $validator
            ->notEmptyString("id", "Empty: This field cannot be left empty")
            ->requirePresence("id", "update", "Required: This field is required")
            ->notEmptyString("taskType", "Empty: This field cannot be left empty")
            ->requirePresence("taskType", "create", "Required: This field is required")
            ->notEmptyString("name", "Empty: This field cannot be left empty")
            ->requirePresence("name", "create", "Required: This field is required")
            ->add("taskType", "custom", [
                "rule" => function ($value) {
                    return self::isTypeOption($value, TaskType::class);
                },
                "message" => "Type: Wrong task type.",
            ])
            ->add("input", "ideaInput", [
                "rule" => function ($value, $context) {
                    return $this->isValidInput($value, $context["data"] ?? []);
                },
                "message" => "Input: Only tasks containing ideas can be used as input.",
            ]);
    }

    /**
     * Only tasks which contain ideas can be used as input. Quiz and game tasks store their data in
     * question, answer, choice and level. Exception: modules like raffle use the participants of the input task.
     *
     * @param mixed $value The input list of the request
     * @param array $data The request data
     * @return bool True if all inputs are allowed
     */
    private function isValidInput(mixed $value, array $data): bool
    {
        if (!is_array($value) && !is_object($value)) {
            return false;
        }
        $repository = $this->repository;
        if (!$repository instanceof TaskRepository) {
            return true;
        }
        $modules = isset($data["modules"]) ? (array)$data["modules"] : null;
        if ($repository->acceptsParticipantInput($data["id"] ?? null, $modules)) {
            return true;
        }
        foreach ((array)$value as $input) {
            $input = (array)$input;
            $inputTaskId = $input["taskId"] ?? null;
            if ($inputTaskId && !$repository->providesIdeas($inputTaskId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * State update validator.
     *
     * @param array $data Data to be verified.
     * @return void
     */
    public function validateStateUpdate(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("taskId", "Empty: This field cannot be left empty")
                ->requirePresence("taskId", message: "Required: This field is required")
        );
    }
}
