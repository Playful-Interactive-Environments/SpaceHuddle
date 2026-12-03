<?php

namespace App\Domain\Answer\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class AnswerReader
{
    use ServiceReaderTrait;
    use AnswerServiceTrait;
}
