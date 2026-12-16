<?php
namespace InternLink\PL\Api;

/**
 * Field errors returned by the Business tier's server-side validation,
 * e.g. ['email' => 'This email is already registered.'].
 */
class ValidationException extends \Exception
{
    private array $errors;

    public function __construct(array $errors, string $message = '')
    {
        parent::__construct($message !== '' ? $message : 'Please correct the highlighted fields.');
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
