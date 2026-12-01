<?php

namespace App\Domain\Choice\Service;

use App\Database\TransactionInterface;
use App\Domain\Choice\Repository\ChoiceRepository;
use App\Factory\LoggerFactory;

trait ChoiceServiceTrait
{
    protected ChoiceRepository $repository;
    protected ChoiceValidator $validator;

    /**
     * The constructor.
     *
     * @param ChoiceRepository $repository The repository
     * @param ChoiceValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        ChoiceRepository   $repository,
        ChoiceValidator    $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
