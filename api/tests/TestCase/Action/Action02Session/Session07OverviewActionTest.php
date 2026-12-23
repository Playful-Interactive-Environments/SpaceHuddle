<?php

namespace App\Test\TestCase\Action\Action02Session;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Progress of the tasks and member counts in the session list (/sessions/).
 */
class Session07OverviewActionTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Read the session from the session list.
     *
     * @param string $id Session id
     * @return object The session of the list
     */
    private function getFromList(string $id): object
    {
        [$status, $list] = $this->api("GET", "/sessions/", null, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($list));

        return array_values(array_filter($list, fn ($item) => $item->id === $id))[0];
    }

    /**
     * Create an entity as moderator.
     *
     * @param string $url Url
     * @param array<string, mixed> $data Data
     * @return object The new entity
     */
    private function create(string $url, array $data): object
    {
        [$status, $json] = $this->api("POST", $url, $data, $this->moderatorToken());
        $this->assertSame(201, $status, json_encode($json));

        return $json;
    }

    /**
     * The tasks are listed in their order; opened tasks have results and can be switched off.
     *
     * @return void
     */
    public function testProgress(): void
    {
        $session = $this->create("/session/", ["title" => "php unit test overview", "expirationDate" => "2099-01-01"]);
        $item = $this->getFromList($session->id);
        $this->assertSame([], $item->tasks);
        $this->assertSame(0, $item->participantCount);
        $this->assertSame(1, $item->userCount);

        $tasks = [];
        foreach ([1, 2] as $topicOrder) {
            $topic = $this->create("/session/$session->id/topic/", ["title" => "topic", "order" => $topicOrder]);
            foreach (["INFORMATION", "SELECTION"] as $order => $taskType) {
                $tasks[] = $this->create("/topic/$topic->id/task/", [
                    "taskType" => $taskType,
                    "name" => "task",
                    "order" => $order,
                    "modules" => ["default"],
                ])->id;
            }
        }
        $connection = $this->getConnection();
        $connection->prepare(
            "UPDATE task INNER JOIN topic ON topic.id = task.topic_id
             SET task.is_active = 1, topic.is_active = 1 WHERE topic.session_id = ?"
        )->execute([$session->id]);

        $item = $this->getFromList($session->id);
        $this->assertSame(
            ["INFORMATION", "SELECTION", "INFORMATION", "SELECTION"],
            array_column($item->tasks, "taskType")
        );
        $this->assertSame([true, true, true, true], array_column($item->tasks, "isActive"));
        $this->assertSame([false, false, false, false], array_column($item->tasks, "hasResults"));

        // a participant opens the first task
        [$status, $participant] = $this->api(
            "POST",
            "/participant/connect/",
            ["sessionKey" => $session->connectionKey, "ip" => "localhost"]
        );
        $this->assertSame(202, $status);
        [$status] = $this->api("GET", "/task/$tasks[0]/state/", null, $participant->token->accessToken);
        $this->assertSame(200, $status);
        // the moderator assigns an idea to the selection
        $idea = $this->create("/task/$tasks[0]/idea/", ["keywords" => "idea"]);
        $connection->prepare("INSERT INTO idea_selection (task_id, idea_id) VALUES (?, ?)")
            ->execute([$tasks[1], $idea->id]);
        // switched off, timer expired
        $connection->prepare("UPDATE task SET is_active = 0 WHERE id = ?")->execute([$tasks[0]]);
        $connection->prepare("UPDATE task SET expiration_time = '2020-01-01' WHERE id = ?")->execute([$tasks[2]]);

        $item = $this->getFromList($session->id);
        $this->assertSame([false, true, false, true], array_column($item->tasks, "isActive"));
        $this->assertSame([true, true, false, false], array_column($item->tasks, "hasResults"));
        $this->assertSame(1, $item->participantCount);
        $this->assertSame(1, $item->userCount);
    }

    /**
     * The progress belongs to the list only.
     *
     * @return void
     */
    public function testSingleSession(): void
    {
        $id = $this->getFirstSessionId();
        [$status, $json] = $this->api("GET", "/session/$id/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertNull($json->tasks);
        $this->assertNull($json->participantCount);
    }
}
