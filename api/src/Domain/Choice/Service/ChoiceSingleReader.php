<?php

namespace App\Domain\Choice\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class ChoiceSingleReader
{
    use ServiceSingleReaderTrait;
    use ChoiceServiceTrait;
}
