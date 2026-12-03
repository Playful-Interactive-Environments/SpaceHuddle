<?php

namespace App\Domain\TaskState\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all session roles for one session.
 */
class TaskStateReader
{
    use ServiceReaderTrait;
    use TaskStateTrait;
}
