<?php

namespace App\Domain\SessionRole\Service;

use App\Database\TransactionInterface;
use App\Domain\SessionRole\Repository\SessionRoleRepository;
use App\Factory\LoggerFactory;
use App\Routing\JwtAuth;

trait SessionRoleServiceJwtTrait
{
    protected SessionRoleRepository $repository;
    protected SessionRoleValidator $validator;
    protected JwtAuth $jwtAuth;

    /**
     * The constructor.
     *
     * @param SessionRoleRepository $repository The repository
     * @param SessionRoleValidator $validator The validator
     * @param TransactionInterface $transaction The transaction
     * @param LoggerFactory $loggerFactory The logger factory
     * @param JwtAuth $jwtAuth The jwt authorization
     */
    public function __construct(
        SessionRoleRepository $repository,
        SessionRoleValidator $validator,
        TransactionInterface $transaction,
        LoggerFactory $loggerFactory,
        JwtAuth $jwtAuth,
    ) {
        $this->setUp($transaction, $loggerFactory);
        $this->repository = $repository;
        $this->validator = $validator;
        $this->jwtAuth = $jwtAuth;
    }
}
