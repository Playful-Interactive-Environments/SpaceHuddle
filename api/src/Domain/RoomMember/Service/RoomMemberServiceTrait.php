<?php

namespace App\Domain\RoomMember\Service;

use App\Database\TransactionInterface;
use App\Domain\RoomMember\Repository\RoomMemberRepository;
use App\Factory\LoggerFactory;

trait RoomMemberServiceTrait
{
    protected RoomMemberRepository $repository;
    protected RoomMemberValidator $validator;

    /**
     * The constructor.
     *
     * @param RoomMemberRepository $repository The repository
     * @param RoomMemberValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        RoomMemberRepository $repository,
        RoomMemberValidator $validator,
        TransactionInterface $transaction,
        LoggerFactory $loggerFactory,
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
