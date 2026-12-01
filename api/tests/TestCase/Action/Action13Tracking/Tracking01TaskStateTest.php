<?php

namespace App\Test\TestCase\Action\Action13Tracking;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Task state per participant (table task_state).
 *
 * @coversDefaultClass \App\Action\TaskState\TaskStateUpdateAction
 */
class Tracking01TaskStateTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Each participant only changes its own state; partial updates keep the other values.
     * @return void
     */
    public function testUpdateOwnStateOnly(): void
    {
        $taskId = $this->createTask("BRAINSTORMING");
        $first = $this->newParticipant();
        $second = $this->newParticipant();

        [$status, $json] = $this->api("PUT", "/task/$taskId/state/", ["points" => 10, "stars" => 2], $first["token"]);
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame(10, $json->points);

        [$status] = $this->api("PUT", "/task/$taskId/state/", ["points" => 99], $second["token"]);
        $this->assertSame(201, $status);

        // partial update of the first participant: stars stay
        [$status, $json] = $this->api("PUT", "/task/$taskId/state/", ["isFinished" => true], $first["token"]);
        $this->assertSame(201, $status);
        $this->assertTrue($json->isFinished);
        $this->assertSame(2, $json->stars);
        $this->assertSame(10, $json->points);

        $this->assertSame(
            "99",
            (string)$this->dbValue(
                "SELECT points FROM task_state WHERE task_id = ? AND participant_id = ?",
                [$taskId, $second["id"]]
            )
        );
    }

    /**
     * A moderator writes the state of its moderator participant.
     * @return void
     */
    public function testModeratorState(): void
    {
        $taskId = $this->createTask("BRAINSTORMING");
        [$status, $json] = $this->api("PUT", "/task/$taskId/state/", ["points" => 5], $this->moderatorToken());
        $this->assertSame(201, $status, json_encode($json));

        $participantId = $this->dbValue(
            "SELECT participant_id FROM task_state WHERE task_id = ?",
            [$taskId]
        );
        $this->assertSame(
            1,
            (int)$this->dbValue("SELECT COUNT(*) FROM session_role WHERE participant_id = ?", [$participantId])
        );

        // the moderator reads the states of all participants
        [$status, $json] = $this->api("GET", "/task/$taskId/state/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(1, $json);
    }
}
