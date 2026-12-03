<?php

namespace App\Domain\IdeaTag\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\IdeaTag\Repository\IdeaTagRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;
use Selective\Validation\Exception\ValidationException;
use Selective\Validation\ValidationResult;

/**
 * Selection validation service.
 */
class IdeaTagValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param IdeaTagRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(IdeaTagRepository $repository, ValidationFactory $validationFactory)
    {
        $this->setUp($repository, $validationFactory);
    }

    /**
     * Get the typed repository.
     *
     * @return IdeaTagRepository The repository
     */
    protected function getRepository(): IdeaTagRepository
    {
        if ($this->repository instanceof IdeaTagRepository) {
            return $this->repository;
        }
        throw new \UnexpectedValueException("Invalid repository type: " . $this->repository::class);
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
            ->notEmptyString("ideaId", "Empty: This field cannot be left empty")
            ->requirePresence("ideaId", "create", "Required: This field is required");
    }

    /**
     * Validate create.
     *
     * @param array<string, mixed> $data The data
     *
     * @throws GenericException
     * @return void
     */
    public function validateCreate(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("id", "Empty: This field cannot be left empty")
                ->requirePresence("id", "update", "Required: This field is required")
                ->notEmptyString("ideaId", "Empty: This field cannot be left empty")
                ->requirePresence("ideaId", message: "Required: This field is required")
                ->notEmptyString("name", "Empty: This field cannot be left empty")
                ->requirePresence("name", message: "Required: This field is required")
        );

        $ideaId = $data["ideaId"];
        $tag = $data["name"];

        if ($ideaId && !isset($data["id"])) {
            $this->tagExists($ideaId, $tag);
        }
    }

    /**
     * Validate read.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateRead(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("ideaId", "Empty: This field cannot be left empty")
                ->requirePresence("ideaId", message: "Required: This field is required")
        );
    }

    /**
     * Validate voting already done.
     *
     * @param string $ideaId Idea Id to be checked.
     *  @param string $tag Tag to be checked.
     */
    private function tagExists(string $ideaId, string $tag): void
    {
        if ($this->getRepository()->tagExists($ideaId, $tag)) {
            $result = new ValidationResult();
            $result->addError("ideaId, tag", "NotValid: Tag already set.");
            throw new ValidationException("Please check your input", $result);
        }
    }
}
