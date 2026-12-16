<?php
namespace InternLink\BL;

/**
 * Thrown by the Business Layer when submitted data is not valid.
 * Holds one message per field, e.g. ['email' => 'Enter a valid email address.'].
 */
class ValidationException extends \Exception
{
    private array $errors;

    public function __construct(array $errors)
    {
        parent::__construct('Please correct the highlighted fields.');
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
