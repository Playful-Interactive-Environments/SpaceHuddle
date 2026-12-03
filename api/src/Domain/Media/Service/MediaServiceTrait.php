<?php

namespace App\Domain\Media\Service;

use App\Database\TransactionInterface;
use App\Domain\Media\Repository\MediaRepository;
use App\Factory\LoggerFactory;

trait MediaServiceTrait
{
    protected MediaRepository $repository;
    protected MediaValidator $validator;

    /**
     * The constructor.
     *
     * @param MediaRepository $repository The repository
     * @param MediaValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        MediaRepository $repository,
        MediaValidator $validator,
        TransactionInterface $transaction,
        LoggerFactory $loggerFactory,
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
