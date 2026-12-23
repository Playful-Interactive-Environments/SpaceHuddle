<?php

namespace App\Domain\User\Service;

use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Service\ValidatorTrait;
use App\Domain\Session\Type\SessionRoleType;
use App\Domain\User\Repository\UserRepository;
use App\Factory\ValidationFactory;
use Cake\Validation\Validator;
use Selective\Validation\Exception\ValidationException;
use Selective\Validation\ValidationResult;

/**
 * User validation service.
 */
final class UserValidator
{
    use ValidatorTrait {
        ValidatorTrait::validateExists as private genericValidateExists;
    }

    private const MAX_FILTER_LENGTH = 255;

    /**
     * The constructor.
     *
     * @param UserRepository $repository The repository
     * @param ValidationFactory $validationFactory The validation
     */
    public function __construct(UserRepository $repository, ValidationFactory $validationFactory)
    {
        $this->setUp($repository, $validationFactory);
    }

    /**
     * Get the typed repository.
     *
     * @return UserRepository The repository
     */
    protected function getRepository(): UserRepository
    {
        if ($this->repository instanceof UserRepository) {
            return $this->repository;
        }
        throw new \UnexpectedValueException("Invalid repository type: " . $this->repository::class);
    }

    /**
     * Validate create.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateLogin(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("username", "Empty: This field cannot be left empty")
                ->requirePresence("username", message: "Required: This field is required")
                ->email("username", message: "EMail: The username must be an email address.")
                ->notEmptyString("password", "Empty: This field cannot be left empty")
                ->requirePresence("password", message: "Required: This field is required")
        );

        $username = $data["username"];
        $password = $data["password"];
        if (!$this->getRepository()->checkPasswordForUsername($username, $password)) {
            $result = new ValidationResult();
            $result->addError("username or password", "NotExist: Username or password wrong.");
            throw new ValidationException("Please check your input", $result);
        }
        if (!$this->getRepository()->checkUsernameConfirmed($username)) {
            $result = new ValidationResult();
            $result->addError("username", "NotConfirmed: Email was not confirmed.");
            throw new ValidationException("Please confirm your email by clicking the link in the mail", $result);
        }
    }

    /**
     * Validate create.
     *
     * @param array<string, mixed> $data The data
     *
     * @throws GenericException
     * @return void
     */
    public function validateCreate(array $data): void
    {
        $this->validateEntity($data);

        $username = $data["username"];
        if ($this->getRepository()->existsUsername($username, true)) {
            $result = new ValidationResult();
            $result->addError("username", "Exist: User $username already exists.");
            throw new ValidationException("Please check your input", $result);
        }
    }

    /**
     * Validate the filter of the session overview.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateSessionFilter(array $data): void
    {
        $validator = $this->validationFactory->createValidator()
            ->allowEmptyString("orderType")
            ->maxLength("orderType", 50, "NotValid: Unknown sort order.")
            ->allowEmptyString("groupBy")
            ->maxLength("groupBy", 50, "NotValid: Unknown grouping.")
            ->allowEmptyString("view")
            ->maxLength("view", 50, "NotValid: Unknown view.")
            ->boolean("orderAsc", "NotValid: This field must be a boolean.")
            ->allowEmptyString("textFilter")
            ->maxLength("textFilter", self::MAX_FILTER_LENGTH, "NotValid: The text is too long.")
            ->allowEmptyString("role")
            ->inList(
                "role",
                array_map(
                    "strtoupper",
                    [SessionRoleType::OWNER, SessionRoleType::MODERATOR, SessionRoleType::FACILITATOR]
                ),
                "NotValid: Unknown role."
            );
        foreach (["tags", "modules", "states"] as $field) {
            $validator
                ->allowEmptyArray($field)
                ->add($field, "custom", [
                    "rule" => fn ($value) => self::isTextList($value, self::MAX_FILTER_LENGTH),
                    "message" => "NotValid: This field must be a list of texts.",
                ]);
        }
        $this->validateEntity($data, $validator);
    }

    /**
     * Validate if the entity exists.
     *
     * @param string $id The entity id
     * @param string|null $errorMessage Custom error message
     * @throws GenericException
     * @return void
     */
    public function validateExists(string $id, ?string $errorMessage = null): void
    {
        $this->genericValidateExists($id, "NotExist: The logged-in user no longer exists.");
    }

    /**
     * Validate if the entity exists.
     *
     * @param string $username The entity name
     * @param string|null $errorMessage Custom error message
     * @throws GenericException
     * @return void
     */
    public function validateUsernameExists(string $username, ?string $errorMessage = null): void
    {
        if (!$this->getRepository()->exists(["username" => $username])) {
            $result = new ValidationResult();
            if (is_null($errorMessage)) {
                $entityName = $this->getRepository()->getEntityName();
                $errorMessage = "NotExist: $entityName $username is not valid.";
            }
            $result->addError("username", $errorMessage);
            throw new ValidationException("Please check your input", $result);
        }
    }

    /**
     * Validate password update.
     *
     * @param array<string, mixed> $data The data
     *
     * @throws GenericException
     * @return void
     */
    public function validatePasswordUpdate(array $data): void
    {
        $userId = $this->getRepository()->getAuthorisation()->id;
        $this->validateUpdate($userId, $data);

        $oldPassword = $data["oldPassword"];
        if (!$this->getRepository()->checkEncryptTextForId($userId, $oldPassword)) {
            $result = new ValidationResult();
            $result->addError("password", "NotValid: The old password is wrong.");
            throw new ValidationException("Please check your input", $result);
        }
    }

    /**
     * Validate admin.
     *
     * @param array<string, mixed> $data The data
     *
     * @throws GenericException
     * @return void
     */
    public function validateAdmin(array $data): void
    {
        if (!$this->getRepository()->isAdmin()) {
            $result = new ValidationResult();
            $result->addError("role", "NoPermission: Only the admin can view this data.");
            throw new ValidationException("Please check your login", $result);
        }
    }

    /**
     * Validate password update.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validatePasswordReset(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("token", "Empty: This field cannot be left empty")
                ->requirePresence("token", message: "Required: This field is required")
                ->notEmptyString("password", "Empty: This field cannot be left empty")
                ->requirePresence("password", message: "Required: This field is required")
                ->notEmptyString("passwordConfirmation", "Empty: This field cannot be left empty")
                ->requirePresence("passwordConfirmation", message: "Required: This field is required")
                ->minLength("password", 8, "TooShort: Too short")
                ->maxLength("password", 255, "TooLong: Too long")
                ->regex(
                    "password",
                    "/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).*$/",
                    "PatternMatch: Password must contain at least one lowercase and uppercase letter, "
                    . "a number and a special character."
                )
                ->equalToField(
                    "passwordConfirmation",
                    "password",
                    "Comparison: Password and confirmation do not match."
                )
        );
    }

    /**
     * Validate token.
     *
     * @param array<string, mixed> $data The data
     *
     * @return void
     */
    public function validateToken(array $data): void
    {
        $this->validateEntity(
            $data,
            $this->validationFactory->createValidator()
                ->notEmptyString("token", "Empty: This field cannot be left empty")
                ->requirePresence("token", message: "Required: This field is required")
        );
    }

    /**
     * Validate action.
     *
     * @param string $sourceAction Source action
     * @param string $targetAction Target action
     *
     * @throws GenericException
     * @return void
     */
    public function validateTokenAction(string $sourceAction, string $targetAction): void
    {
        if ($sourceAction != $targetAction) {
            $result = new ValidationResult();
            $result->addError("token", "WrongAction: The token was not created for this action.");
            throw new ValidationException("Please check your input", $result);
        }
    }

    /**
     * Create validator.
     *
     * @return Validator The validator
     */
    protected function createValidator(): Validator
    {
        $validator = $this->validationFactory->createValidator();

        return $validator
            ->notEmptyString("username", "Empty: This field cannot be left empty")
            ->requirePresence("username", "create", "Required: This field is required")
            ->email("username", message: "EMail: The username must be an email address.")
            ->notEmptyString("password", "Empty: This field cannot be left empty")
            ->requirePresence("password", message: "Required: This field is required")
            ->notEmptyString("passwordConfirmation", "Empty: This field cannot be left empty")
            ->requirePresence("passwordConfirmation", message: "Required: This field is required")
            ->minLength("password", 8, "TooShort: Too short")
            ->maxLength("password", 255, "TooLong: Too long")
            ->regex(
                "password",
                "/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9])(?=.*?[#?!@$%^&*-]).*$/",
                "PatternMatch: Password must contain at least one lowercase and uppercase letter, "
                . "a number and a special character."
            )
            ->equalToField("passwordConfirmation", "password", "Comparison: Password and confirmation do not match.");
    }
}
