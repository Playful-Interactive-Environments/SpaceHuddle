<?php

namespace App\Domain\Folder\Service;

use App\Database\TransactionInterface;
use App\Domain\Folder\Repository\FolderRepository;
use App\Factory\LoggerFactory;

trait FolderServiceTrait
{
    protected FolderRepository $repository;
    protected FolderValidator $validator;

    /**
     * The constructor.
     *
     * @param FolderRepository $repository The repository
     * @param FolderValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        FolderRepository       $repository,
        FolderValidator        $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
