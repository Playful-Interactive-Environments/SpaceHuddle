<?php

namespace App\Domain\RoomMember\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\RoomMember\Repository\RoomMemberRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;

/**
 * Selection validation service.
 */
class RoomMemberValidator
{
    use ValidatorTrait{
        ValidatorTrait::validateUpdate as private validateUpdateGeneric;
    }

    /**
     * The constructor.
     *
     * @param RoomMemberRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(RoomMemberRepository $repository, ValidationFactory $validationFactory)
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
            ->notEmptyString("roomId", "Empty: This field cannot be left empty")
            ->requirePresence("roomId", message: "Required: This field is required")
            ->requirePresence("members", message: "Required: This field is required");
    }

    /**
     * Create validator.
     *
     * @return Validator The validator
     */
    public function createValidatorOwn(): Validator
    {
        $validator = $this->validationFactory->createValidator();

        return $validator
            ->notEmptyString("roomId", "Empty: This field cannot be left empty")
            ->requirePresence("roomId", message: "Required: This field is required");
    }

    /**
     * Validate the creation of the own room membership.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateCreateOwn(array $data): void
    {
        $this->validateEntity($data, $this->createValidatorOwn());
    }

    /**
     * Validate update.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateDelete(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("roomId", "Empty: This field cannot be left empty")
                ->requirePresence("roomId", message: "Required: This field is required")
                ->requirePresence("members", message: "Required: This field is required"),
            newRecord: false
        );
    }

    /**
     * Validate update.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateDeleteOwn(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("roomId", "Empty: This field cannot be left empty")
                ->requirePresence("roomId", message: "Required: This field is required"),
            newRecord: false
        );
    }
}
