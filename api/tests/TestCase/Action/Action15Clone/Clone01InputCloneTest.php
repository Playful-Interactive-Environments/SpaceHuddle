<?php

namespace App\Test\TestCase\Action\Action15Clone;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Task inputs (table task_input) and cloning of tasks and sessions.
 *
 * @coversDefaultClass \App\Action\Task\TaskCloneAction
 */
class Clone01InputCloneTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Inputs are stored as rows of task_input (incl. filter) and replaced on update.
     * @return void
     */
    public function testTaskInput(): void
    {
        $source = $this->createTask("BRAINSTORMING");
        $target = $this->createTask(
            "CATEGORISATION",
            ["input" => [["taskId" => $source, "maxCount" => 5, "filter" => ["NEW"], "order" => "timestamp"]]]
        );

        [$status, $json] = $this->api("GET", "/task/$target/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(1, $json->input);
        $this->assertSame($source, $json->input[0]->taskId);
        $this->assertSame(["NEW"], $json->input[0]->filter);
        $this->assertSame(5, $json->input[0]->maxCount);

        // partial update without input keeps the inputs
        [$status, $json] = $this->api("PUT", "/task/", ["id" => $target, "name" => "renamed"], $this->moderatorToken());
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertCount(1, $json->input);
        $this->assertTrue($json->isActive);

        // empty list removes the inputs
        [$status, $json] = $this->api("PUT", "/task/", ["id" => $target, "input" => []], $this->moderatorToken());
        $this->assertContains($status, [200, 201], json_encode($json));
        $this->assertCount(0, $json->input);
    }

    /**
     * Cloning a task copies questions with answers.
     * @return void
     */
    public function testCloneTaskWithQuestions(): void
    {
        $taskId = $this->createTask("INFORMATION");
        [$status] = $this->api(
            "POST",
            "/task/$taskId/question/",
            ["title" => "clone question", "answerType" => "singlechoice", "answers" => [["title" => "a"]]],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status);

        [$status, $json] = $this->api("POST", "/task/$taskId/clone/", null, $this->moderatorToken());
        $this->assertContains($status, [200, 201], json_encode($json));
        $newTaskId = is_object($json) ? $json->id : $json;
        $this->assertNotSame($taskId, $newTaskId);

        [$status, $json] = $this->api("GET", "/task/$newTaskId/questions/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertCount(1, $json);
        $this->assertCount(1, $json[0]->answers);
    }

    /**
     * Cloning a session creates new moderator participants for the session roles.
     * @return void
     */
    public function testCloneSession(): void
    {
        $sessionId = $this->getFirstSessionId();
        $this->createTask("BRAINSTORMING");

        [$status, $json] = $this->api("POST", "/session/$sessionId/clone/", null, $this->moderatorToken());
        $this->assertContains($status, [200, 201], json_encode($json));
        $newSessionId = is_object($json) ? $json->id : $json;
        $this->assertNotSame($sessionId, $newSessionId);

        $roles = (int)$this->dbValue("SELECT COUNT(*) FROM session_role WHERE session_id = ?", [$newSessionId]);
        $this->assertGreaterThan(0, $roles);
        // every role has its own moderator participant in the new session
        $this->assertSame($roles, (int)$this->dbValue(
            "SELECT COUNT(*) FROM session_role r JOIN participant p ON p.id = r.participant_id
             WHERE r.session_id = ? AND p.session_id = ? AND p.ip_hash IS NULL",
            [$newSessionId, $newSessionId]
        ));
        $this->assertGreaterThan(0, (int)$this->dbValue(
            "SELECT COUNT(*) FROM task t JOIN topic p ON p.id = t.topic_id WHERE p.session_id = ?",
            [$newSessionId]
        ));
    }
}
