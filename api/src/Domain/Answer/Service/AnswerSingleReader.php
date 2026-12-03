<?php

namespace App\Domain\Answer\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class AnswerSingleReader
{
    use ServiceSingleReaderTrait;
    use AnswerServiceTrait;
}
