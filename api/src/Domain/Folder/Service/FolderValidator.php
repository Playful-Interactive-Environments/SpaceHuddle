<?php

namespace App\Domain\Folder\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Folder\Repository\FolderRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Selection validation service.
 */
class FolderValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param FolderRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(FolderRepository $repository, ValidationFactory $validationFactory)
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
