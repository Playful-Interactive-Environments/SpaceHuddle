<?php

namespace App\Domain\Session\Service;

use App\Domain\Base\Service\ServiceCreatorTrait;

/**
 * Session create service.
 */
class SessionCreator
{
    use ServiceCreatorTrait;
    use SessionServiceTrait;
}
