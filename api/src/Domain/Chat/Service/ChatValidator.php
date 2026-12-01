<?php

namespace App\Domain\Chat\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Chat\Repository\ChatRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Selection validation service.
 */
class ChatValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param ChatRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(ChatRepository $repository, ValidationFactory $validationFactory)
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
            ->notEmptyString("text", "Empty: This field cannot be left empty")
            ->requirePresence("text", "create", "Required: This field is required");
    }
}
