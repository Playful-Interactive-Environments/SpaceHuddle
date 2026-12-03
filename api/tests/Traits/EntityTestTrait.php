<?php

namespace App\Test\Traits;

/**
 * Entity Test Trait.
 */
trait EntityTestTrait
{
    /**
     * Check whether the entity fulfills all conditions (case-insensitive comparison).
     *
     * @param object $entity The entity
     * @param array $condition The conditions (property => value)
     * @return bool True if all conditions are fulfilled
     */
    private function entityMatchesCondition(object $entity, array $condition): bool
    {
        foreach ($condition as $conditionKey => $conditionValue) {
            if (strtoupper($entity->$conditionKey) != strtoupper($conditionValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get first entity entry from the database.
     *
     * @param string $entityUrl Name of the get api call
     * @param array|null $postData If set, creates a new entry with the specified data if the result is empty
     * @param string|null $token Use alternative Login
     * @param array $condition The WHERE conditions to add with AND.
     * @return object|null First entry
     */
    private function getFirstEntity(
        string $entityUrl,
        ?array $postData = null,
        ?string $token = null,
        array $condition = [],
    ): ?object {
        $request = $this->createJsonRequest(
            "GET",
            "/$entityUrl/"
        );
        $request = $this->withJwtAuth($request, $token);
        $response = $this->app->handle($request);
        $json = json_decode($response->getBody());
        $result = null;
        if (is_array($json) and sizeof($json) > 0 and property_exists($json[0], "id")) {
            if (sizeof($condition) > 0) {
                foreach ($json as $jsonItem) {
                    if ($this->entityMatchesCondition($jsonItem, $condition)) {
                        $result = $jsonItem;
                        break;
                    }
                }
            } else {
                $result = $json[0];
            }
        }

        if (is_null($result) and isset($postData)) {
            // plural to singular: "categories" -> "category", "ideas" -> "idea"
            $entityNameSingular = str_ends_with($entityUrl, "ies")
                ? substr($entityUrl, 0, -3) . "y"
                : substr_replace($entityUrl, "", -1);
            $request = $this->createJsonRequest(
                "POST",
                "/$entityNameSingular/",
                $postData
            );
            $request = $this->withJwtAuth($request, $token);
            $this->app->handle($request);
            $result = $this->getFirstEntity($entityUrl, null, $token, $condition);
        }

        return $result;
    }
}
