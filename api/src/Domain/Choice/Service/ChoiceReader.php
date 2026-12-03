<?php

namespace App\Domain\Choice\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class ChoiceReader
{
    use ServiceReaderTrait;
    use ChoiceServiceTrait;
}
