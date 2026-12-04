<?php

/**
 * Lightweight entry point of the change feed GET /sync/?since=... (see SyncReadAction).
 *
 * The feed is requested every few seconds by every open frontend, therefore it bypasses the Slim
 * application (container, routing, permission middleware) and only validates the token and executes
 * one indexed query. public/.htaccess rewrites /sync/ to this file; without the rewrite the Slim route
 * SyncReadAction answers the same request.
 */

use App\Data\AuthorisationData;
use App\Domain\Sync\Repository\SyncRepository;
use App\Routing\JwtAuth;
use Cake\Database\Connection;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;

require_once __DIR__ . "/../vendor/autoload.php";

$method = $_SERVER["REQUEST_METHOD"] ?? "GET";
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: " . ($_SERVER["HTTP_ACCESS_CONTROL_REQUEST_HEADERS"] ?? "*"));
header("Access-Control-Allow-Credentials: true");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
if ($method === "OPTIONS") {
    http_response_code(200);

    return;
}

/**
 * Send a JSON response.
 *
 * @param int $status HTTP status
 * @param mixed $data Response data
 * @return void
 */
function syncResponse(int $status, mixed $data): void
{
    http_response_code($status);
    header("Content-Type: application/json");
    echo json_encode($data);
}

try {
    $settings = require __DIR__ . "/../config/settings.php";
    ini_set("display_errors", "0");

    $header = $_SERVER["HTTP_AUTHORIZATION"]
        ?? $_SERVER["REDIRECT_HTTP_AUTHORIZATION"]
        ?? (function_exists("getallheaders") ? (getallheaders()["Authorization"] ?? "") : "");
    $credentials = explode(" ", (string)$header);
    if (($credentials[0] ?? "") !== "Bearer" || empty($credentials[1])) {
        syncResponse(401, ["message" => "Unauthorized"]);

        return;
    }

    $jwtSettings = $settings["jwt"];
    $jwtAuth = new JwtAuth(
        Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::plainText((string)$jwtSettings["private_key"]),
            InMemory::plainText((string)$jwtSettings["public_key"])
        ),
        (string)$jwtSettings["issuer"],
        (int)$jwtSettings["lifetime"]
    );
    try {
        $token = $jwtAuth->validateToken($credentials[1]);
    } catch (Throwable) {
        // malformed token
        $token = null;
    }
    if (!$token) {
        syncResponse(401, ["message" => "Unauthorized"]);

        return;
    }

    $repository = new SyncRepository(new Connection($settings["db"]));
    syncResponse(200, $repository->getChanges(
        new AuthorisationData($token->claims()),
        (int)($_GET["since"] ?? 0)
    ));
} catch (Throwable $exception) {
    error_log("sync: " . $exception->getMessage());
    syncResponse(500, ["message" => "Internal error"]);
}
