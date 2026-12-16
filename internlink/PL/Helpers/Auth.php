<?php
namespace InternLink\PL\Helpers;

use InternLink\Entities\User;

/**
 * Session handling for the Presentation tier: login, logout, page access by role, messages.
 */
class Auth
{
    public static function login(User $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->userId;
        $_SESSION['name'] = $user->name;
        $_SESSION['role'] = $user->role;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function role(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public static function userId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    /** BR1: stop the page if the logged-in user does not have the required role. */
    public static function requireRole(string $role): void
    {
        if (self::role() !== $role) {
            header('Location: ' . ($role === 'student' ? 'login.php' : 'staff-login.php'));
            exit;
        }
    }

    /** One-time message shown on the next page. */
    public static function flash(string $text, string $type = 'ok'): void
    {
        $_SESSION['flash'] = ['text' => $text, 'type' => $type];
    }

    public static function takeFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
