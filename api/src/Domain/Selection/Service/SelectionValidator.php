<?php

namespace App\Domain\Selection\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Selection\Repository\SelectionRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;
use Selective\Validation\Exception\ValidationException;
use Selective\Validation\ValidationResult;

/**
 * Selection validation service.
 */
class SelectionValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param SelectionRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(SelectionRepository $repository, ValidationFactory $validationFactory)
    {
        $this->setUp($repository, $validationFactory);
    }

    /**
     * Get the typed repository.
     *
     * @return SelectionRepository The repository
     */
    protected function getRepository(): SelectionRepository
    {
        if ($this->repository instanceof SelectionRepository) {
            return $this->repository;
        }
        throw new \UnexpectedValueException("Invalid repository type: " . $this->repository::class);
    }

    /**
     * Ideas validator.
     *
     * @param array $data Data to be verified.
     * @param bool $lookForConnected If true, only ideas already associated with the category are valid.
     * @return void
     */
    public function validateIdeas(array $data, bool $lookForConnected = false): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("taskId", "Empty: This field cannot be left empty")
                ->requirePresence("taskId", message: "Required: This field is required")
                ->notEmptyArray("ideas", "Empty: This field cannot be left empty")
                ->requirePresence("ideas", message: "Required: This field is required")
        );

        $taskId = $data["taskId"];
        $ideas = $data["ideas"];

        if (!$this->getRepository()->ideasAgreeWithSelection($taskId, $ideas, $lookForConnected)) {
            $result = new ValidationResult();
            $message = "NotValid: Not all ideas are valid idea keys "
                . "or do not belong to the same session as the selection.";
            if ($lookForConnected) {
                $message = "NotValid: Not all ideas are linked to the selection.";
            }
            $result->addError(
                "ideas",
                $message
            );
            throw new ValidationException("Please check your input", $result);
        }
    }
}
