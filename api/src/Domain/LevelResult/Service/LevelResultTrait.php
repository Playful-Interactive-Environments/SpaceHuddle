<?php

namespace App\Domain\LevelResult\Service;

use App\Database\TransactionInterface;
use App\Domain\LevelResult\Repository\LevelResultRepository;
use App\Factory\LoggerFactory;

trait LevelResultTrait
{
    protected LevelResultRepository $repository;
    protected LevelResultValidator $validator;

    /**
     * The constructor.
     *
     * @param LevelResultRepository $repository The repository
     * @param LevelResultValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        LevelResultRepository  $repository,
        LevelResultValidator   $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
