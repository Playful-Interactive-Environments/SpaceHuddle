<?php

namespace App\Domain\Session\Service;

use App\Domain\Base\Service\ServiceClonerTrait;

/**
 * Session create service.
 */
class SessionCloner
{
    use ServiceClonerTrait;
    use SessionServiceTrait;
}
