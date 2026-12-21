<?php

namespace App\Domain\Base\Service;

use App\Data\AuthorisationData;

/**
 * Description of the common service functionality.
 */
trait BaseManipulationServiceTrait
{
    use BaseUrlServiceTrait;

    /** Attempts of a transaction that is rolled back by the database because of a conflict. */
    private const TRANSACTION_ATTEMPTS = 3;

    /**
     * Functionality of the service.
     *
     * @param AuthorisationData $authorisation Authorisation data
     * @param array<string, mixed> $bodyData Form data from the request body
     * @param array<string, mixed> $urlData Url parameter from the request
     *
     * @return array|object|null Service output
     */
    public function service(
        AuthorisationData $authorisation,
        array $bodyData,
        array $urlData,
    ): array|object|null {
        $this->repository->setAuthorisation($authorisation);
        $this->repository->setLogger($this->logger);

        $data = array_merge($bodyData, $urlData);

        // validation
        $this->serviceValidation($data);
        // unknown parameter keys are only logged
        ParameterKeyLogger::log($this->logger, $this->repository->getEntityName(), $data);

        // Parallel writes of a session (e.g. level result + level trace at the end of a game) update the
        // same sync_state rows via triggers and can deadlock. The database then rolls back one of the
        // transactions; it is repeated as a whole (only if no outer transaction would be affected).
        $retry = !$this->transaction->inTransaction();
        for ($attempt = 1; ; $attempt++) {
            $this->transaction->begin();
            try {
                // Executes the repository instructions assigned to the service.
                $result = $this->serviceExecution($data);
                $this->transaction->commit();
                break;
            } catch (\Throwable $exception) {
                // do not leave an open transaction (and its locks) behind
                if ($this->transaction->inTransaction()) {
                    $this->transaction->rollback();
                }
                if (!$retry || $attempt >= self::TRANSACTION_ATTEMPTS || !self::isTransactionConflict($exception)) {
                    throw $exception;
                }
                // short random pause, so the parallel requests do not collide again
                usleep(random_int(20000, 80000) * $attempt);
            }
        }

        // Logging
        $this->serviceLog($data, $result);

        return $result;
    }

    /**
     * Is the exception a deadlock (1213) or a lock wait timeout (1205) of the database?
     * The transaction can then be repeated.
     *
     * @param \Throwable $exception The exception
     * @return bool Repeat the transaction
     */
    protected static function isTransactionConflict(\Throwable $exception): bool
    {
        for ($current = $exception; $current; $current = $current->getPrevious()) {
            if ($current instanceof \PDOException) {
                $driverCode = (int)($current->errorInfo[1] ?? 0);
                if (in_array($driverCode, [1205, 1213], true) || (string)$current->getCode() === "40001") {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Creates a log entry for successfully performing the service.
     *
     * @param array $inputData Input data.
     * @param object|array|null $resultData Result data.
     * @return void
     */
    protected function serviceLog(array $inputData, object|array|null $resultData): void
    {
        // Service name
        $serviceClass = explode("\\", static::class);
        $serviceName = end($serviceClass);

        // Log message
        $message = "$serviceName successfully";
        if (is_array($resultData)) {
            $resultData = (object)$resultData;
        }
        if (isset($resultData) and isset($resultData->id)) {
            $message = "$message: $resultData->id";
        } elseif (array_key_exists("id", $inputData)) {
            $id = $inputData["id"];
            $message = "$message: $id";
        }

        // Logging
        // $this->logger->info($message);
    }
}
