<?php

namespace App\Domain\IdeaTag\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific idea_tag service.
 */
class IdeaTagSingleReader
{
    use ServiceSingleReaderTrait;
    use IdeaTagServiceTrait;
}
