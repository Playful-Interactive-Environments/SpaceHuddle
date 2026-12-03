<?php

namespace App\Domain\Level\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class LevelReader
{
    use ServiceReaderTrait;
    use LevelServiceTrait;
}
