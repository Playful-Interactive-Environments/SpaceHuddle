<?php

namespace App\Domain\Question\Service;

use App\Domain\Base\Service\ServiceDeleterTrait;

/**
 * Delete room service.
 */
class QuestionDeleter
{
    use ServiceDeleterTrait;
    use QuestionServiceTrait;
}
