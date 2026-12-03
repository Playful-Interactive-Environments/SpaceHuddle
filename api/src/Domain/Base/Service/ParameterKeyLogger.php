<?php

namespace App\Domain\Base\Service;

use Psr\Log\LoggerInterface;

/**
 * Checks the keys of the parameter JSON of a request against the known keys of the table
 * (resources/schema/parameter-keys.json). Deviations are only logged as warnings, the request is not rejected.
 * The log shows which keys the clients really write, so the list can be completed and later be enforced.
 */
class ParameterKeyLogger
{
    /**
     * @var array{known: array<string, array<string>>, references: array<string, array<string, string>>}|null
     */
    private static ?array $definition = null;

    /**
     * Log unknown keys and references (ids that belong in columns or tables) of the parameter JSON.
     *
     * @param LoggerInterface|null $logger The logger
     * @param string $table The table of the entity
     * @param array<string, mixed> $data The request data
     * @return array<string> The logged messages
     */
    public static function log(?LoggerInterface $logger, string $table, array $data): array
    {
        if (!array_key_exists("parameter", $data) || is_null($data["parameter"])) {
            return [];
        }
        $definition = self::definition();
        $parameter = $data["parameter"];
        $messages = [];
        if (!is_array($parameter) && !is_object($parameter)) {
            $messages[] = "parameter of $table is not an object: " . gettype($parameter);
        } elseif (isset($definition["known"][$table])) {
            $known = $definition["known"][$table];
            $references = $definition["references"][$table] ?? [];
            foreach (array_keys((array)$parameter) as $key) {
                $key = (string)$key;
                if (array_key_exists($key, $references)) {
                    $messages[] = "parameter.$key of $table is a reference, use $references[$key]";
                } elseif (!in_array($key, $known, true)) {
                    $messages[] = "unknown key parameter.$key of $table";
                }
            }
        }
        foreach ($messages as $message) {
            $logger?->warning("Parameter validation: $message");
        }

        return $messages;
    }

    /**
     * Read the key definition.
     *
     * @return array{known: array<string, array<string>>, references: array<string, array<string, string>>}
     */
    private static function definition(): array
    {
        if (is_null(self::$definition)) {
            $file = __DIR__ . "/../../../../resources/schema/parameter-keys.json";
            $content = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
            self::$definition = [
                "known" => $content["known"] ?? [],
                "references" => $content["references"] ?? [],
            ];
        }

        return self::$definition;
    }
}
