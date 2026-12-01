<?php

namespace App\Domain\Answer\Service;

use App\Database\TransactionInterface;
use App\Domain\Answer\Repository\AnswerRepository;
use App\Factory\LoggerFactory;

trait AnswerServiceTrait
{
    protected AnswerRepository $repository;
    protected AnswerValidator $validator;

    /**
     * The constructor.
     *
     * @param AnswerRepository $repository The repository
     * @param AnswerValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        AnswerRepository   $repository,
        AnswerValidator    $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
