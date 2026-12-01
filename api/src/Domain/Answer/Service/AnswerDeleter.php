<?php

namespace App\Domain\Answer\Service;

use App\Domain\Base\Service\ServiceDeleterTrait;

/**
 * Delete room service.
 */
class AnswerDeleter
{
    use ServiceDeleterTrait;
    use AnswerServiceTrait;
}
