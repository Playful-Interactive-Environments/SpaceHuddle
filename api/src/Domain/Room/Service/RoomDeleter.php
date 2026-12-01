<?php

namespace App\Domain\Room\Service;

use App\Domain\Base\Service\ServiceDeleterTrait;

/**
 * Delete room service.
 */
class RoomDeleter
{
    use ServiceDeleterTrait;
    use RoomServiceTrait;
}
