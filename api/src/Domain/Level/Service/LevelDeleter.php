<?php

namespace App\Domain\Level\Service;

use App\Domain\Base\Service\ServiceDeleterTrait;

/**
 * Delete room service.
 */
class LevelDeleter
{
    use ServiceDeleterTrait;
    use LevelServiceTrait;
}
