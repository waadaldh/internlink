<?php
// ===================== PRESENTATION TIER SETTINGS =====================
// Every value can be set with an environment variable (see .env.example and docker-compose.yml).
// The defaults below run all tiers on one computer (e.g. XAMPP).

/** Environment variable, or the default when it is not set. */
function pl_env_or(string $name, string $default): string
{
    $value = getenv($name);
    return ($value === false || $value === '') ? $default : $value;
}

// Address of the Business tier API.
define('BUSINESS_API_URL', pl_env_or('BUSINESS_API_URL', 'http://localhost/internlink_business/API/business_api.php'));

// Shared key sent with every request. Must match API_KEY on the Business tier.
define('API_KEY', pl_env_or('API_KEY', 'change-me-local-dev-key'));

// Errors of the Presentation tier (e.g. Business tier not reachable)
define('LOG_FILE', __DIR__ . '/../logs/pl.log');
