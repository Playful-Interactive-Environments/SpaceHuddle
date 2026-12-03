<?php

namespace App\Domain\Folder\Service;

use App\Domain\Base\Service\ServiceSingleReaderTrait;

/**
 * Read specific room service.
 */
class FolderSingleReader
{
    use ServiceSingleReaderTrait;
    use FolderServiceTrait;
}
