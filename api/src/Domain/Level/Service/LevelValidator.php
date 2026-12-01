<?php

namespace App\Domain\Level\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Level\Repository\LevelRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;
use Selective\Validation\Exception\ValidationException;
use Selective\Validation\ValidationResult;

/**
 * Selection validation service.
 */
class LevelValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param LevelRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(LevelRepository $repository, ValidationFactory $validationFactory)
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
            ->notEmptyString("name", "Empty: This field cannot be left empty")
            ->requirePresence("name", "create", "Required: This field is required");
    }
}
