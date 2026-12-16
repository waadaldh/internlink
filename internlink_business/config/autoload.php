<?php
// Business tier class loader (one folder per layer):
//   InternLink\BL\UserService   -> BL/UserService.php   (Business Layer)
//   InternLink\DAL\UserDAO      -> DAL/UserDAO.php      (Data Access Layer)
//   InternLink\Entities\User    -> Entities/User.php    (shared Business Entities)
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';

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
