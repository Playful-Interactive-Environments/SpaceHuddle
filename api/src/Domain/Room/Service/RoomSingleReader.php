<?php

namespace App\Domain\Room\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class RoomSingleReader
{
    use ServiceSingleReaderTrait;
    use RoomServiceTrait;
}
