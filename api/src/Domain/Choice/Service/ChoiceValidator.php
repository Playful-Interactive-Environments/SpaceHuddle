<?php

namespace App\Domain\Choice\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Choice\Repository\ChoiceRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;
use Selective\Validation\Exception\ValidationException;
use Selective\Validation\ValidationResult;

/**
 * Selection validation service.
 */
class ChoiceValidator
{
    use ValidatorTrait;

    /**
     * The constructor.
     *
     * @param ChoiceRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(ChoiceRepository $repository, ValidationFactory $validationFactory)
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

        // a choice needs a free answer ("value") or chosen answers ("answers"); "answer" is the v1 compatible field
        return $validator
            ->notEmptyString("id", "Empty: This field cannot be left empty")
            ->requirePresence("id", "update", "Required: This field is required")
            ->requirePresence(
                "answer",
                function (array $context) {
                    $data = $context["data"] ?? [];
                    return $context["newRecord"]
                        && !array_key_exists("value", $data)
                        && !array_key_exists("answers", $data);
                },
                "Required: value or answers is required"
            );
    }
}
