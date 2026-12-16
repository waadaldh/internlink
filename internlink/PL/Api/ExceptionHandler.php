<?php
namespace InternLink\PL\Api;

/**
 * Turns an exception into a message for the page.
 * Business and validation messages come from the Business tier and are shown as they are.
 * Other errors are written to the Presentation tier log and a general message is shown.
 */
class ExceptionHandler
{
    public static function userMessage(\Throwable $e): string
    {
        if ($e instanceof BusinessException || $e instanceof ValidationException) {
            return $e->getMessage();
        }
        self::log($e);
        if ($e instanceof ConnectionException) {
            return 'The server is not reachable right now. Please try again later.';
        }
        return 'Something went wrong, please try again later.';
    }

    public static function log(\Throwable $e): void
    {
        $line = sprintf("[%s] %s: %s in %s:%d\n", date('Y-m-d H:i:s'), get_class($e),
                        $e->getMessage(), $e->getFile(), $e->getLine());
        if (!is_dir(dirname(LOG_FILE))) {
            mkdir(dirname(LOG_FILE), 0775, true);
        }
        error_log($line, 3, LOG_FILE);
    }
}
