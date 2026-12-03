<?php

namespace App\Test\TestCase\Action\Action13Tracking;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Task view of the tracking (/task/{taskId}/trace): runs and steps are stored in level_trace,
 * the level is determined by the backend.
 */
class Tracking03TaskTraceTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Runs without level use the generated run level; steps reference ideas.
     *
     * @return void
     */
    public function testRunAndSteps(): void
    {
        $taskId = $this->createTask("BRAINSTORMING");
        $participant = $this->newParticipant();
        $token = $participant["token"];
        [$status, $idea] = $this->api("POST", "/task/$taskId/idea/", ["keywords" => "project"], $token);
        $this->assertSame(201, $status);

        [$status, $run] = $this->api(
            "POST",
            "/task/$taskId/trace/",
            ["state" => "IN_PROGRESS", "parameter" => ["gameplayResult" => ["stars" => 0, "points" => 10]]],
            $token
        );
        $this->assertSame(201, $status, json_encode($run));
        $this->assertSame(1, $run->iteration);
        $this->assertNull($run->step);
        $this->assertSame("IN_PROGRESS", $run->state);
        $this->assertSame(10, $run->parameter->gameplayResult->points);
        $this->assertSame("run", $this->dbValue("SELECT type FROM level WHERE id = ?", [$run->levelId]));

        [$status, $step] = $this->api(
            "POST",
            "/task/$taskId/trace/",
            [
                "iteration" => 1,
                "step" => 1,
                "ideaId" => $idea->id,
                "state" => "NEUTRAL",
                "parameter" => ["points" => 200],
            ],
            $token
        );
        $this->assertSame(201, $status, json_encode($step));
        $this->assertSame($idea->id, $step->ideaId);
        $this->assertSame($run->levelId, $step->levelId);

        [$status, $json] = $this->api(
            "PUT",
            "/task/$taskId/trace/",
            [
                "id" => $run->id,
                "state" => "PARTICIPATED",
                "parameter" => ["gameplayResult" => ["stars" => 1, "points" => 30]],
            ],
            $token
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame("PARTICIPATED", $json->state);

        // second run gets the next number
        [$status, $run2] = $this->api("POST", "/task/$taskId/trace/", ["state" => "IN_PROGRESS"], $token);
        $this->assertSame(2, $run2->iteration);

        [$status, $json] = $this->api("GET", "/task/$taskId/trace/runs/", null, $token);
        $this->assertSame(200, $status);
        $this->assertCount(2, $json);
        [$status, $json] = $this->api("GET", "/task/$taskId/trace/steps/", null, $this->moderatorToken());
        $this->assertCount(1, $json);
        [$status, $json] = $this->api("GET", "/task/$taskId/trace/steps/final/", null, $this->moderatorToken());
        $this->assertCount(1, $json);
    }

    /**
     * Steps of designed levels and vehicles are stored in their level.
     *
     * @return void
     */
    public function testLevelResolution(): void
    {
        $taskId = $this->createTask("PLAYING");
        [$status, $level] = $this->api(
            "POST",
            "/task/$taskId/level/",
            ["name" => "level 1", "isActive" => true],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status);
        $token = $this->newParticipant()["token"];

        [$status, $run] = $this->api(
            "POST",
            "/task/$taskId/trace/",
            ["parameter" => ["levelId" => $level->id]],
            $token
        );
        $this->assertSame($level->id, $run->levelId);
        [$status, $step] = $this->api(
            "POST",
            "/task/$taskId/trace/",
            [
                "step" => 1,
                "ideaId" => $level->id,
                "state" => "CORRECT",
                "parameter" => ["gameplayResult" => ["stars" => 3, "points" => 300]],
            ],
            $token
        );
        $this->assertSame($level->id, $step->levelId);
        $this->assertSame($level->id, $step->ideaId);

        [$status, $vehicle] = $this->api(
            "POST",
            "/task/$taskId/trace/",
            ["parameter" => ["vehicle" => ["category" => "car", "type" => "sport"]]],
            $token
        );
        $this->assertSame(
            "car/sport",
            $this->dbValue("SELECT name FROM level WHERE id = ? AND type = 'vehicle'", [$vehicle->levelId])
        );
        // the same vehicle uses the same level
        [$status, $vehicle2] = $this->api(
            "POST",
            "/task/$taskId/trace/",
            ["parameter" => ["vehicle" => ["category" => "car", "type" => "sport"]]],
            $token
        );
        $this->assertSame($vehicle->levelId, $vehicle2->levelId);
    }
}
