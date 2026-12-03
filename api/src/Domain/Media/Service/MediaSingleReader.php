<?php

namespace App\Domain\Media\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class MediaSingleReader
{
    use ServiceSingleReaderTrait;
    use MediaServiceTrait;
}
