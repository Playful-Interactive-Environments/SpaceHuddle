<?php

namespace App\Domain\LevelTrace\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all session roles for one session.
 */
class LevelTraceReader
{
    use ServiceReaderTrait;
    use LevelTraceTrait;
}
