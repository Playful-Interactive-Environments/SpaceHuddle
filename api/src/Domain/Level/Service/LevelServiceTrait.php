<?php

namespace App\Domain\Level\Service;

use App\Database\TransactionInterface;
use App\Domain\Level\Repository\LevelRepository;
use App\Factory\LoggerFactory;

trait LevelServiceTrait
{
    protected LevelRepository $repository;
    protected LevelValidator $validator;

    /**
     * The constructor.
     *
     * @param LevelRepository $repository The repository
     * @param LevelValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        LevelRepository   $repository,
        LevelValidator    $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
