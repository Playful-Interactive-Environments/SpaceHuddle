<?php

namespace App\Domain\TaskState\Service;

use App\Database\TransactionInterface;
use App\Domain\TaskState\Repository\TaskStateRepository;
use App\Factory\LoggerFactory;

trait TaskStateTrait
{
    protected TaskStateRepository $repository;
    protected TaskStateValidator $validator;

    /**
     * The constructor.
     *
     * @param TaskStateRepository $repository The repository
     * @param TaskStateValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        TaskStateRepository  $repository,
        TaskStateValidator   $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
