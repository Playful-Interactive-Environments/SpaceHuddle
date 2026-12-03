<?php

namespace App\Domain\Room\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class RoomReader
{
    use ServiceReaderTrait;
    use RoomServiceTrait;
}
