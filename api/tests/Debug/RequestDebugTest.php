<?php

namespace App\Test\Debug;

use App\Test\Traits\AppTestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Developer helper (not part of the test suite): executes the requests of a JSON file and prints the responses.
 * File format:
 * [{"method": "POST", "url": "/user/login/", "body": {...}, "token": "<jwt>", "save": "name"}, {"sql": "..."}]
 * In url/body "{name.field}" is replaced by a field of a saved response.
 * Usage: SKIP_DB_REBUILD=1 REQUESTS=file.json vendor/bin/phpunit tests/Debug/RequestDebugTest.php.
 */
class RequestDebugTest extends TestCase
{
    use AppTestTrait;

    /**
     * Replay the requests of the REQUESTS file.
     *
     * @return void
     */
    public function testRequests(): void
    {
        $saved = [];
        $requests = json_decode((string)file_get_contents((string)getenv("REQUESTS")), true);
        foreach ($requests as $item) {
            if (isset($item["sql"])) {
                $this->getConnection()->exec($item["sql"]);
                continue;
            }
            $replace = function (string $text) use (&$saved): string {
                return (string)preg_replace_callback('/\{(\w+)\.([\w.]+)\}/', function ($m) use (&$saved) {
                    $value = $saved[$m[1]] ?? null;
                    foreach (explode(".", $m[2]) as $key) {
                        $value = is_array($value) ? ($value[$key] ?? null) : null;
                    }

                    return is_scalar($value) ? (string)$value : $m[0];
                }, $text);
            };
            $url = $replace($item["url"]);
            $body = isset($item["body"]) ? json_decode($replace(json_encode($item["body"])), true) : null;
            $request = $this->createJsonRequest($item["method"], $url, $body);
            if (isset($item["token"])) {
                $request = $request->withHeader("Authorization", "Bearer " . $replace($item["token"]));
            }
            $response = $this->app->handle($request);
            $content = (string)$response->getBody();
            if (isset($item["save"])) {
                $saved[$item["save"]] = json_decode($content, true) ?? [];
            }
            fwrite(STDERR, sprintf(
                "%s %s -> %d %s\n",
                $item["method"],
                $url,
                $response->getStatusCode(),
                substr($content, 0, (int)(getenv("LEN") ?: 600))
            ));
        }
        $this->addToAssertionCount(1);
    }
}
