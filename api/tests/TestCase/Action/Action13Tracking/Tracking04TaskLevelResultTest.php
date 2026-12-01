<?php

namespace App\Test\TestCase\Action\Action13Tracking;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Highscores per task: /task/{taskId}/level_result(s) with the same level resolution as the task trace.
 *
 * @coversDefaultClass \App\Action\LevelResult\LevelResultTaskUpdateAction
 */
class Tracking04TaskLevelResultTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Highscores for a designed level and for a vehicle; participants only see their own.
     * @return void
     */
    public function testHighscores(): void
    {
        $taskId = $this->createTask("PLAYING");
        [$status, $level] = $this->api("POST", "/task/$taskId/level/", ["name" => "level", "isActive" => true], $this->moderatorToken());
        $this->assertSame(201, $status);
        $participant = $this->newParticipant();
        $other = $this->newParticipant();

        [$status, $json] = $this->api(
            "PUT",
            "/task/$taskId/level_result/",
            ["levelId" => $level->id, "stars" => 2, "playtime" => 50, "parameter" => ["rate" => 0.5]],
            $participant["token"]
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame($level->id, $json->levelId);
        $this->assertSame(2, $json->stars);

        [$status, $json] = $this->api(
            "PUT",
            "/task/$taskId/level_result/",
            ["stars" => 1, "parameter" => ["vehicle" => ["category" => "bus", "type" => "bus"], "percentage" => 0.8]],
            $participant["token"]
        );
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertSame("bus/bus", $this->dbValue("SELECT name FROM level WHERE id = ?", [$json->levelId]));

        $this->api("PUT", "/task/$taskId/level_result/", ["levelId" => $level->id, "stars" => 3], $other["token"]);

        [$status, $json] = $this->api("GET", "/task/$taskId/level_results/", null, $participant["token"]);
        $this->assertSame(200, $status);
        $this->assertCount(2, $json);
        [$status, $json] = $this->api("GET", "/task/$taskId/level_results/", null, $this->moderatorToken());
        $this->assertCount(3, $json);
    }
}
