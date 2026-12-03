<?php

namespace App\Domain\Chat\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class ChatSingleReader
{
    use ServiceSingleReaderTrait;
    use ChatServiceTrait;
}
