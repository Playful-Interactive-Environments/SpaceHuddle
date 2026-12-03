<?php

namespace App\Domain\IdeaTag\Service;

use App\Database\TransactionInterface;
use App\Domain\IdeaTag\Repository\IdeaTagRepository;
use App\Factory\LoggerFactory;

trait IdeaTagServiceTrait
{
    protected IdeaTagRepository $repository;
    protected IdeaTagValidator $validator;

    /**
     * The constructor.
     *
     * @param IdeaTagRepository $repository The repository
     * @param IdeaTagValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        IdeaTagRepository $repository,
        IdeaTagValidator $validator,
        TransactionInterface $transaction,
        LoggerFactory $loggerFactory,
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
