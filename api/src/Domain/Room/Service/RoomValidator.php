<?php

namespace App\Domain\Room\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Room\Repository\RoomRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Selection validation service.
 */
class RoomValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param RoomRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(RoomRepository $repository, ValidationFactory $validationFactory)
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
