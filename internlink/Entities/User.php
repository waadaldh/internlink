<?php
namespace InternLink\Entities;

/**
 * A user account (student, company or admin).
 */
class User
{
    public ?int $userId;
    public string $name;
    public string $email;
    public string $passwordHash;
    public string $role;

    public function __construct(?int $userId, string $name, string $email, string $passwordHash, string $role)
    {
        $this->userId = $userId;
        $this->name = $name;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->role = $role;
    }
}
