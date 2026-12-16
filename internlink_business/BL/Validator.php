<?php
namespace InternLink\BL;

/**
 * Server-side validation and sanitizing (Business Layer).
 * Each method reads one field from the submitted data, cleans it, checks it,
 * and records an error message if it is not valid.
 * Call throwIfErrors() at the end: it throws a ValidationException with all errors.
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /** Sanitize text: remove HTML tags and control characters, trim, collapse spaces. */
    public static function clean($value): string
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    /** Required text with length limits and an optional pattern. */
    public function text(string $field, string $label, int $min, int $max,
                         ?string $pattern = null, ?string $patternMessage = null, bool $required = true): string
    {
        $value = self::clean($this->data[$field] ?? '');
        if ($value === '') {
            if ($required) {
                $this->errors[$field] = "$label is required.";
            }
            return '';
        }
        $length = mb_strlen($value);
        if ($pattern !== null && !preg_match($pattern, $value)) {
            $this->errors[$field] = $patternMessage ?? "$label has an invalid format.";
        } elseif ($length < $min || $length > $max) {
            $this->errors[$field] = $min === $max
                ? "$label must be exactly $min characters."
                : "$label must be between $min and $max characters.";
        }
        return $value;
    }

    /** Required e-mail address. */
    public function email(string $field = 'email'): string
    {
        $value = strtolower(self::clean($this->data[$field] ?? ''));
        if ($value === '') {
            $this->errors[$field] = 'Email is required.';
        } elseif (mb_strlen($value) > 120 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = 'Enter a valid email address.';
        }
        return $value;
    }

    /** Required decimal number in a range (checks the data type). */
    public function number(string $field, string $label, float $min, float $max): float
    {
        $raw = self::clean($this->data[$field] ?? '');
        if ($raw === '') {
            $this->errors[$field] = "$label is required.";
            return 0;
        }
        if (filter_var($raw, FILTER_VALIDATE_FLOAT) === false) {
            $this->errors[$field] = "$label must be a number.";
            return 0;
        }
        $value = round((float) $raw, 2);
        if ($value < $min || $value > $max) {
            $this->errors[$field] = "$label must be between $min and $max.";
        }
        return $value;
    }

    /** Required date (YYYY-MM-DD), optionally not before a given date. */
    public function date(string $field, string $label, ?string $notBefore = null, ?string $notBeforeMessage = null): string
    {
        $value = self::clean($this->data[$field] ?? '');
        $d = \DateTime::createFromFormat('!Y-m-d', $value);
        if ($value === '') {
            $this->errors[$field] = "$label is required.";
        } elseif (!$d || $d->format('Y-m-d') !== $value) {
            $this->errors[$field] = "$label must be a valid date.";
        } elseif ($notBefore !== null && $value < $notBefore) {
            $this->errors[$field] = $notBeforeMessage ?? "$label cannot be before $notBefore.";
        }
        return $value;
    }

    /** Required value that must be one of a fixed list. */
    public function choice(string $field, string $label, array $allowed): string
    {
        $value = self::clean($this->data[$field] ?? '');
        if ($value === '') {
            $this->errors[$field] = "$label is required.";
        } elseif (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "Choose a valid $label.";
        }
        return $value;
    }

    /** Password: at least 8 characters with letters and numbers (not cleaned, not stored). */
    public function password(string $field = 'password'): string
    {
        $value = is_string($this->data[$field] ?? null) ? $this->data[$field] : '';
        if ($value === '') {
            $this->errors[$field] = 'Password is required.';
        } elseif (strlen($value) < 8 || strlen($value) > 72
                  || !preg_match('/[A-Za-z]/', $value) || !preg_match('/[0-9]/', $value)) {
            $this->errors[$field] = 'Password must be 8–72 characters and include English letters (A-Z) and numbers.';
        }
        return $value;
    }

    /** Uploaded PDF file (type checked from the file content, not only the name). */
    public function pdfFile(?array $file, string $field, int $maxMb): void
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->errors[$field] = 'Please choose your CV.';
            return;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $this->errors[$field] = 'The file could not be uploaded.';
            return;
        }
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($extension !== 'pdf' || $mime !== 'application/pdf') {
            $this->errors[$field] = 'Only PDF files are allowed.';
        } elseif ($file['size'] > $maxMb * 1024 * 1024) {
            $this->errors[$field] = "File size must be less than $maxMb MB.";
        }
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function throwIfErrors(): void
    {
        if ($this->errors) {
            throw new ValidationException($this->errors);
        }
    }
}
