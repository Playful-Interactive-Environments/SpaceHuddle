<?php

namespace App\Domain\Chat\Service;

use App\Domain\Base\Service\ServiceDeleterTrait;

/**
 * Delete room service.
 */
class ChatDeleter
{
    use ServiceDeleterTrait;
    use ChatServiceTrait;
}
