<?php

namespace App\Domain\Media\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Media\Repository\MediaRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Selection validation service.
 */
class MediaValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param MediaRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(MediaRepository $repository, ValidationFactory $validationFactory)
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
            ->notEmptyString("type", "Empty: This field cannot be left empty")
            ->requirePresence("type", "create", "Required: This field is required");
    }
}
