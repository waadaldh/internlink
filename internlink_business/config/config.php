<?php
// ===================== BUSINESS TIER SETTINGS =====================
// Every value can be set with an environment variable (see .env.example and docker-compose.yml).
// The defaults below run all tiers on one computer (e.g. XAMPP).

/** Environment variable, or the default when it is not set. */
function env_or(string $name, string $default): string
{
    $value = getenv($name);
    return ($value === false || $value === '') ? $default : $value;
}

// Database server (Data tier). On a separate server, DB_HOST is that server's host name or address
// and DB_USER / DB_PASS are the restricted account created by database/remote_user.sql.
define('DB_HOST', env_or('DB_HOST', 'localhost'));
define('DB_PORT', env_or('DB_PORT', '3306'));
define('DB_NAME', env_or('DB_NAME', 'internlink'));
define('DB_USER', env_or('DB_USER', 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

// Shared key: the Presentation tier must send it with every API request (X-API-Key header).
// Set the same API_KEY value on both tiers. Change it for any real deployment.
define('API_KEY', env_or('API_KEY', 'change-me-local-dev-key'));

// Uploaded CV files are stored on the Business tier, outside the public API folder
define('CV_FOLDER', __DIR__ . '/../storage/cvs/');

// Error log written by the Business Layer's ExceptionHandler
define('LOG_FILE', __DIR__ . '/../logs/app.log');
