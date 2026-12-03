<?php

namespace App\Domain\Question\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class QuestionSingleReader
{
    use ServiceSingleReaderTrait;
    use QuestionServiceTrait;
}
