<?php

namespace App\Domain\LevelResult\Service;

use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\LevelResult\Repository\LevelResultRepository;
use App\Factory\ValidationFactory;

/**
 * Selection validation service.
 */
class LevelResultValidator
{
    use ValidatorTrait{
        ValidatorTrait::validateUpdate as private validateUpdateGeneric;
    }

    /**
     * The constructor.
     *
     * @param LevelResultRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(LevelResultRepository $repository, ValidationFactory $validationFactory)
    {
        $this->setUp($repository, $validationFactory);
    }

    /**
     * Validate update.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateUpdate(array $data): void
    {
        $this->validateEntity($data, newRecord: false);
    }
}
