<?php

namespace App\Domain\RoomMember\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\MailTrait;
use App\Domain\Base\Service\ServiceCreatorTrait;

/**
 * Topic create service.
 */
class RoomMemberCreator
{
    use ServiceCreatorTrait;
    use RoomMemberServiceTrait;
}
