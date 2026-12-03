<?php

namespace App\Domain\RoomMember\Service;

use App\Domain\Base\Service\ServiceReaderTrait;

/**
 * Service to read all session roles for one session.
 */
class RoomMemberReader
{
    use ServiceReaderTrait;
    use RoomMemberServiceTrait;
}
