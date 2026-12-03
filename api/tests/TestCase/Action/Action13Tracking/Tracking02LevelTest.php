<?php

namespace App\Test\TestCase\Action\Action13Tracking;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Levels, level traces (runs and steps) and level results.
 */
class Tracking02LevelTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Create a level as moderator.
     *
     * @param string $taskId Task id
     * @param array<string, mixed> $data Additional data
     * @return object The level
     */
    private function createLevel(string $taskId, array $data = []): object
    {
        [$status, $json] = $this->api(
            "POST",
            "/task/$taskId/level/",
            array_merge(["name" => "php unit test level", "isActive" => true, "parameter" => ["items" => []]], $data),
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));

        return $json;
    }

    /**
     * Level CRUD with the v2 columns type and partial update.
     *
     * @return void
     */
    public function testLevel(): void
    {
        $taskId = $this->createTask("PLAYING");
        $level = $this->createLevel($taskId, ["type" => "vehicle"]);
        $this->assertSame("vehicle", $level->type);
        $this->assertTrue($level->isActive);

        [$status, $json] = $this->api(
            "PUT",
            "/level/",
            ["id" => $level->id, "description" => "changed"],
            $this->moderatorToken()
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame("changed", $json->description);
        $this->assertSame("vehicle", $json->type);
        $this->assertTrue($json->isActive);

        [$status, $json] = $this->api("GET", "/task/$taskId/levels/", null, $this->newParticipant()["token"]);
        $this->assertSame(200, $status);
        $this->assertCount(1, $json);
    }

    /**
     * Runs and steps of a participant and the aggregated level result.
     *
     * @return void
     */
    public function testTraceAndResult(): void
    {
        $taskId = $this->createTask("PLAYING");
        $level = $this->createLevel($taskId);
        $participant = $this->newParticipant();
        $other = $this->newParticipant();
        $token = $participant["token"];

        // run 1 with two steps
        [$status, $run] = $this->api("POST", "/level/$level->id/trace/", ["state" => "in_progress"], $token);
        $this->assertSame(201, $status, json_encode($run));
        $this->assertSame(1, $run->run);
        $this->assertNull($run->step);

        [$status, $step] = $this->api(
            "POST",
            "/level/$level->id/trace/",
            ["step" => 1, "state" => "correct", "parameter" => ["hitCount" => 3]],
            $token
        );
        $this->assertSame(201, $status, json_encode($step));
        $this->assertSame(1, $step->run);
        $this->assertSame(1, $step->step);
        $this->api("POST", "/level/$level->id/trace/", ["step" => 2, "state" => "wrong"], $token);

        // finish run 1 (partial update of the run)
        [$status, $json] = $this->api(
            "PUT",
            "/level/$level->id/trace/",
            ["state" => "win", "hasWon" => true, "stars" => 2, "points" => 100, "playtime" => 30],
            $token
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame("win", $json->state);
        $this->assertSame(2, $json->stars);

        // run 2
        [$status, $run2] = $this->api(
            "POST",
            "/level/$level->id/trace/",
            ["stars" => 3, "points" => 50, "playtime" => 20],
            $token
        );
        $this->assertSame(2, $run2->run);

        // another participant
        $this->api("POST", "/level/$level->id/trace/", ["stars" => 1], $other["token"]);

        [$status, $json] = $this->api("GET", "/level/$level->id/trace/last/", null, $token);
        $this->assertSame(200, $status);
        $this->assertSame(2, $json->run);

        // participants only see their own traces
        [$status, $json] = $this->api("GET", "/level/$level->id/trace/", null, $token);
        $this->assertSame(200, $status);
        $this->assertCount(4, $json);

        // moderator: last run of every participant
        [$status, $json] = $this->api("GET", "/level/$level->id/trace/final/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(2, $json);

        [$status, $json] = $this->api("GET", "/level/$level->id/result/", null, $token);
        $this->assertSame(200, $status, json_encode($json));
        $result = is_array($json) ? $json[0] : $json;
        $this->assertSame(2, $result->count);
        $this->assertSame(3, $result->stars);
        $this->assertSame(100, $result->points);
        $this->assertSame(50, $result->playtime);
        $this->assertTrue($result->hasWon);
    }

    /**
     * Participants build own levels; game instances (shopit) can be changed by every participant.
     *
     * @return void
     */
    public function testParticipantLevels(): void
    {
        $taskId = $this->createTask("PLAYING");
        $owner = $this->newParticipant();
        $other = $this->newParticipant();

        [$status, $level] = $this->api("POST", "/task/$taskId/level/", ["name" => "own level"], $owner["token"]);
        $this->assertSame(201, $status, json_encode($level));
        $this->assertSame($owner["id"], $level->participantId);
        [$status] = $this->api("PUT", "/level/", ["id" => $level->id, "name" => "changed"], $owner["token"]);
        $this->assertContains($status, [200, 201]);
        [$status] = $this->api("PUT", "/level/", ["id" => $level->id, "name" => "foreign"], $other["token"]);
        $this->assertNotContains($status, [200, 201]);

        [$status, $game] = $this->api(
            "POST",
            "/task/$taskId/level/",
            ["name" => "game", "type" => "game", "parameter" => ["playerNum" => 1]],
            $owner["token"]
        );
        $this->assertSame(201, $status);
        [$status, $json] = $this->api(
            "PUT",
            "/level/",
            ["id" => $game->id, "parameter" => ["playerNum" => 2]],
            $other["token"]
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        [$status] = $this->api("DELETE", "/level/$game->id/", null, $owner["token"]);
        $this->assertContains($status, [200, 201]);
    }

    /**
     * Deleting a level removes traces and results (foreign keys).
     *
     * @return void
     */
    public function testDeleteLevel(): void
    {
        $taskId = $this->createTask("PLAYING");
        $level = $this->createLevel($taskId);
        $participant = $this->newParticipant();
        $this->api("POST", "/level/$level->id/trace/", ["stars" => 1], $participant["token"]);

        [$status] = $this->api("DELETE", "/level/$level->id/", null, $this->moderatorToken());
        $this->assertContains($status, [200, 201]);
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM level_trace WHERE level_id = ?", [$level->id]));
        $this->assertSame(0, (int)$this->dbValue("SELECT COUNT(*) FROM level_result WHERE level_id = ?", [$level->id]));
    }
}
