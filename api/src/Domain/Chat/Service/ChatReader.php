<?php

namespace App\Domain\Chat\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all resources for one session.
 */
class ChatReader
{
    use ServiceReaderTrait;
    use ChatServiceTrait;
}
