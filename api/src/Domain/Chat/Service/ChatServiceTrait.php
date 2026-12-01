<?php

namespace App\Domain\Chat\Service;

use App\Database\TransactionInterface;
use App\Domain\Chat\Repository\ChatRepository;
use App\Factory\LoggerFactory;

trait ChatServiceTrait
{
    protected ChatRepository $repository;
    protected ChatValidator $validator;

    /**
     * The constructor.
     *
     * @param ChatRepository $repository The repository
     * @param ChatValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        ChatRepository       $repository,
        ChatValidator        $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
