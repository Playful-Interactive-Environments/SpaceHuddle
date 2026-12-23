<?php

namespace App\Test\TestCase\Action\Action01User;

use App\Test\Traits\ApiTestTrait;
use App\Test\Traits\AppTestTrait;
use App\Test\Traits\UserTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Stored filter of the session overview (/user/session_filter/).
 */
class User05SessionFilterActionTest extends TestCase
{
    use AppTestTrait;
    use UserTestTrait;
    use ApiTestTrait;

    private const URL = "/user/session_filter/";

    /**
     * The filter is stored as a whole and missing values get their default.
     *
     * @return void
     */
    public function testStoreFilter(): void
    {
        $filter = [
            "orderType" => "alphabetical",
            "orderAsc" => true,
            "textFilter" => "wörkshop",
            "tags" => ["one", "two, three"],
            "modules" => ["playing.coolit", "information.quiz"],
            "role" => "OWNER",
            "states" => ["running", "planned"],
            "groupBy" => "tag",
            "view" => "list",
        ];
        [$status, $json] = $this->api("PUT", self::URL, $filter, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        [$status, $json] = $this->api("GET", self::URL, null, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        $this->assertSame($filter, (array)$json);

        // empty values are valid and reset the filter
        $empty = [
            "orderType" => "chronological",
            "orderAsc" => false,
            "textFilter" => "",
            "tags" => [],
            "modules" => [],
            "role" => "",
            "states" => [],
            "groupBy" => "state",
            "view" => "cards",
        ];
        [$status, $json] = $this->api("PUT", self::URL, $empty, $this->moderatorToken());
        $this->assertSame(200, $status, json_encode($json));
        $this->api("PUT", self::URL, [], $this->moderatorToken());
        [, $json] = $this->api("GET", self::URL, null, $this->moderatorToken());
        $this->assertSame($empty, (array)$json);
    }

    /**
     * Invalid values are rejected.
     *
     * @return void
     */
    public function testValidation(): void
    {
        $invalid = [
            "orderAsc" => "sometimes",
            "textFilter" => str_repeat("a", 256),
            "tags" => "one",
            "modules" => [["name" => "coolit"]],
            "role" => "PARTICIPANT",
            "states" => "running",
            "groupBy" => str_repeat("a", 51),
            "view" => str_repeat("a", 51),
        ];
        foreach ($invalid as $field => $value) {
            [$status, $json] = $this->api("PUT", self::URL, [$field => $value], $this->moderatorToken());
            $this->assertSame(422, $status, $field);
            $this->assertSame($field, $json->error->details[0]->field);
            $this->assertStringStartsWith("NotValid:", $json->error->details[0]->message);
        }
    }

    /**
     * Only logged-in users have a filter.
     *
     * @return void
     */
    public function testAuthorisation(): void
    {
        $participant = $this->newParticipant();
        foreach (["GET", "PUT"] as $method) {
            [$status] = $this->api($method, self::URL, []);
            $this->assertSame(401, $status);
            [$status] = $this->api($method, self::URL, [], $participant["token"]);
            $this->assertSame(403, $status);
        }
    }
}
