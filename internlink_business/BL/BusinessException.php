<?php
namespace InternLink\BL;

/**
 * Thrown when an action breaks a business rule (BR1–BR8).
 * Its message is safe to show to the user.
 */
class BusinessException extends \Exception
{
}
