<?php

namespace App\Test\TestCase\Action\Action02Session;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Tags and used modules of a session, on which the session overview filters.
 */
class Session06TagModuleActionTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    /**
     * Create a session.
     *
     * @param array<string, mixed> $data Session data
     * @return object The new session
     */
    private function createSession(array $data): object
    {
        [$status, $json] = $this->api(
            "POST",
            "/session/",
            array_merge(["title" => "php unit test tags", "expirationDate" => "2099-01-01"], $data),
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));

        return $json;
    }

    /**
     * A session has several tags; they are replaced by an update and kept if the update has none.
     *
     * @return void
     */
    public function testTags(): void
    {
        $session = $this->createSession(["tags" => ["workshop", " a, b ", "Workshop"]]);
        $this->assertSame(["a, b", "workshop"], $session->tags);

        [$status, $json] = $this->api(
            "PUT",
            "/session/",
            ["id" => $session->id, "tags" => ["Workshop", "new"]],
            $this->moderatorToken()
        );
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame(["new", "Workshop"], $json->tags);

        [, $json] = $this->api(
            "PUT",
            "/session/",
            ["id" => $session->id, "description" => "tags unchanged"],
            $this->moderatorToken()
        );
        $this->assertSame(["new", "Workshop"], $json->tags);

        [$status, $json] = $this->api("GET", "/sessions/tags/", null, $this->moderatorToken());
        $this->assertSame(200, $status);
        $this->assertContains("new", $json);
        $this->assertNotContains("a, b", $json);

        [, $json] = $this->api("PUT", "/session/", ["id" => $session->id, "tags" => []], $this->moderatorToken());
        $this->assertSame([], $json->tags);
    }

    /**
     * Tags must be a list of texts.
     *
     * @return void
     */
    public function testTagValidation(): void
    {
        foreach (["text", [""], [["a"]], [str_repeat("a", 256)]] as $tags) {
            [$status, $json] = $this->api(
                "POST",
                "/session/",
                ["title" => "php unit test tags", "expirationDate" => "2099-01-01", "tags" => $tags],
                $this->moderatorToken()
            );
            $this->assertSame(422, $status);
            $this->assertSame("tags", $json->error->details[0]->field);
        }
    }

    /**
     * The tags of the request replace the tags of the template.
     *
     * @return void
     */
    public function testTemplateTags(): void
    {
        $template = $this->createSession(["tags" => ["template"]]);
        $this->getConnection()->prepare("UPDATE session SET visibility = 'template' WHERE id = ?")
            ->execute([$template->id]);
        $url = "/session/$template->id/template/";
        $data = ["title" => "php unit test from template", "expirationDate" => "2099-01-01"];

        [$status, $json] = $this->api("POST", $url, $data, $this->moderatorToken());
        $this->assertSame(201, $status, json_encode($json));
        $this->assertSame(["template"], $json->tags);

        [, $json] = $this->api("POST", $url, $data + ["tags" => ["x", "y"]], $this->moderatorToken());
        $this->assertSame(["x", "y"], $json->tags);
    }

    /**
     * The session list contains each used module once.
     *
     * @return void
     */
    public function testModules(): void
    {
        $session = $this->createSession([]);
        $this->assertSame([], $session->modules);
        [, $topic] = $this->api("POST", "/session/$session->id/topic/", ["title" => "topic"], $this->moderatorToken());
        foreach ([["PLAYING", "coolit"], ["PLAYING", "coolit"], ["INFORMATION", "quiz"]] as [$taskType, $module]) {
            [$status, $json] = $this->api(
                "POST",
                "/topic/$topic->id/task/",
                ["taskType" => $taskType, "name" => "task", "modules" => [$module]],
                $this->moderatorToken()
            );
            $this->assertSame(201, $status, json_encode($json));
        }

        [, $list] = $this->api("GET", "/sessions/", null, $this->moderatorToken());
        $item = array_values(array_filter($list, fn ($item) => $item->id === $session->id))[0];
        $this->assertSame(["information.quiz", "playing.coolit"], $item->modules);
    }
}
