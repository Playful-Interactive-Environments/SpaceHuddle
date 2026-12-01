<?php

namespace App\Domain\Room\Service;

use App\Database\TransactionInterface;
use App\Domain\Room\Repository\RoomRepository;
use App\Factory\LoggerFactory;

trait RoomServiceTrait
{
    protected RoomRepository $repository;
    protected RoomValidator $validator;

    /**
     * The constructor.
     *
     * @param RoomRepository $repository The repository
     * @param RoomValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        RoomRepository       $repository,
        RoomValidator        $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
