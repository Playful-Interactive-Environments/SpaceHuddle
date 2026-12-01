<?php

namespace App\Domain\Question\Service;

use App\Database\TransactionInterface;
use App\Domain\Question\Repository\QuestionRepository;
use App\Factory\LoggerFactory;

trait QuestionServiceTrait
{
    protected QuestionRepository $repository;
    protected QuestionValidator $validator;

    /**
     * The constructor.
     *
     * @param QuestionRepository $repository The repository
     * @param QuestionValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     */
    public function __construct(
        QuestionRepository   $repository,
        QuestionValidator    $validator,
        TransactionInterface $transaction,
        LoggerFactory        $loggerFactory
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
    }
}
