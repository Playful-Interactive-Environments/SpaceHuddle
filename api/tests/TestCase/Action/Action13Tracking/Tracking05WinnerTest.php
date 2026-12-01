<?php

namespace App\Test\TestCase\Action\Action13Tracking;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Winners of a task (raffle) stored as task_state.has_won.
 *
 * @coversDefaultClass \App\Action\TaskState\TaskStateWinnerUpdateAction
 */
class Tracking05WinnerTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * The moderator draws winners; all participants see the winners in drawing order.
     * @return void
     */
    public function testSetAndReadWinners(): void
    {
        $taskId = $this->createTask("PLAYING");
        $first = $this->newParticipant();
        $second = $this->newParticipant();

        // participants may not set winners
        [$status] = $this->api(
            "PUT",
            "/task/$taskId/winner/",
            ["participantId" => $first["id"]],
            $first["token"]
        );
        $this->assertSame(403, $status);

        [$status, $json] = $this->api(
            "PUT",
            "/task/$taskId/winner/",
            ["participantId" => $second["id"], "parameter" => ["raffle" => 0, "count" => 1]],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertTrue($json->hasWon);
        $this->assertSame($second["id"], $json->participantId);

        // an existing state of the participant is kept and merged
        [$status] = $this->api("PUT", "/task/$taskId/state/", ["points" => 7], $first["token"]);
        $this->assertSame(201, $status);
        [$status, $json] = $this->api(
            "PUT",
            "/task/$taskId/winner/",
            ["participantId" => $first["id"], "parameter" => ["raffle" => 0, "count" => 2]],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame(7, $json->points);

        // all participants see all winners in drawing order
        [$status, $json] = $this->api("GET", "/task/$taskId/winners/", null, $first["token"]);
        $this->assertSame(200, $status, json_encode($json));
        $this->assertCount(2, $json);
        $this->assertSame($second["id"], $json[0]->participantId);
        $this->assertSame($first["id"], $json[1]->participantId);
        $this->assertNotNull($json[0]->avatar);

        // reset a winner
        [$status, $json] = $this->api(
            "PUT",
            "/task/$taskId/winner/",
            ["participantId" => $first["id"], "hasWon" => false],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status);
        $this->assertFalse($json->hasWon);
        [, $json] = $this->api("GET", "/task/$taskId/winners/", null, $this->moderatorToken());
        $this->assertCount(1, $json);
    }

    /**
     * Participants of other sessions can not be marked as winners.
     * @return void
     */
    public function testWinnerOfOtherSession(): void
    {
        $taskId = $this->createTask("PLAYING");
        [$status] = $this->api(
            "PUT",
            "/task/$taskId/winner/",
            ["participantId" => "00000000-0000-0000-0000-000000000000"],
            $this->moderatorToken()
        );
        $this->assertNotSame(201, $status);
    }
}
