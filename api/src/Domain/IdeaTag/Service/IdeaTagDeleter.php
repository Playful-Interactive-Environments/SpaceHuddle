<?php

namespace App\Domain\IdeaTag\Service;

use App\Domain\Base\Service\ServiceDeleterTrait;

/**
 * Delete idea_tag service.
 */
class IdeaTagDeleter
{
    use ServiceDeleterTrait;
    use IdeaTagServiceTrait;
}
