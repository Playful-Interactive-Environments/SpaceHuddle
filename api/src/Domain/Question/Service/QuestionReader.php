<?php

namespace App\Domain\Question\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class QuestionReader
{
    use ServiceReaderTrait;
    use QuestionServiceTrait;
}
