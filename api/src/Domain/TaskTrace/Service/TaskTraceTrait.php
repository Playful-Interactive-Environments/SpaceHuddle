<?php

namespace App\Domain\TaskTrace\Service;

use App\Database\TransactionInterface;
use App\Domain\TaskTrace\Repository\TaskTraceRepository;
use App\Factory\LoggerFactory;

/**
 * Shared constructor of the task trace services.
 */
trait TaskTraceTrait
{
    protected TaskTraceRepository $repository;
    protected TaskTraceValidator $validator;

    /**
     * The constructor.
     *
     * @param TaskTraceRepository $repository The repository
     * @param TaskTraceValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        TaskTraceRepository $repository,
        TaskTraceValidator $validator,
        TransactionInterface $transaction,
        LoggerFactory $loggerFactory,
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
