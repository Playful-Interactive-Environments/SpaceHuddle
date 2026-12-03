<?php

namespace App\Domain\LevelResult\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all session roles for one session.
 */
class LevelResultReader
{
    use ServiceReaderTrait;
    use LevelResultTrait;
}
