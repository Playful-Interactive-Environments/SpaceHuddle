<?php

namespace App\Test;

/**
 * State shared by all test classes of one test run.
 */
final class TestState
{
    /**
     * Connect responses of the test participants (key: session key + ip).
     *
     * @var array<string, object>
     */
    public static array $participantAccess = [];
}
