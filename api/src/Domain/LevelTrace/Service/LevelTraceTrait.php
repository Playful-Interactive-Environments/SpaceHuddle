<?php

namespace App\Domain\LevelTrace\Service;

use App\Database\TransactionInterface;
use App\Domain\LevelTrace\Repository\LevelTraceRepository;
use App\Factory\LoggerFactory;

trait LevelTraceTrait
{
    protected LevelTraceRepository $repository;
    protected LevelTraceValidator $validator;

    /**
     * The constructor.
     *
     * @param LevelTraceRepository $repository The repository
     * @param LevelTraceValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        LevelTraceRepository $repository,
        LevelTraceValidator $validator,
        TransactionInterface $transaction,
        LoggerFactory $loggerFactory,
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
