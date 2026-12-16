<?php
namespace InternLink\BL;

/**
 * Central exception handling (Business Layer).
 * - Business errors: the message is shown to the user.
 * - System errors (database, files ...): details are written to the log file,
 *   and the user only sees a general safe message.
 */
class ExceptionHandler
{
    public static function userMessage(\Throwable $e): string
    {
        if ($e instanceof BusinessException || $e instanceof ValidationException) {
            return $e->getMessage();
        }
        self::log($e);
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
