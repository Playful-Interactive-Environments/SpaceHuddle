<?php

namespace App\Domain\TaskTrace\Service;

use App\Domain\Base\Service\ServiceCreatorTrait;

/**
 * Create a run or step for the task.
 */
class TaskTraceCreator
{
    use ServiceCreatorTrait;
    use TaskTraceTrait;
}
