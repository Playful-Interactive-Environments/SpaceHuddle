<?php

namespace App\Domain\Level\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class LevelSingleReader
{
    use ServiceSingleReaderTrait;
    use LevelServiceTrait;
}
