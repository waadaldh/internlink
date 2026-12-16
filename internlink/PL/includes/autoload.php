<?php
// Presentation tier class loader:
//   InternLink\PL\Helpers\Auth   -> PL/Helpers/Auth.php   (session helper)
//   InternLink\PL\Api\...        -> PL/Api/...            (calls the Business tier API over HTTP)
//   InternLink\Entities\User     -> Entities/User.php     (shared Business Entities)
// The Presentation tier has NO copy of the BL or DAL: it reaches them only through the API.
define('APP_ROOT', dirname(__DIR__, 2));
require_once APP_ROOT . '/config/pl_config.php';

spl_autoload_register(function (string $class) {
    $prefix = 'InternLink\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $file = APP_ROOT . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
