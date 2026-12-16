<?php
namespace InternLink\Entities;

/**
 * A student is a user with a student number, major and GPA.
 */
class Student extends User
{
    public string $studentNumber;
    public string $major;
    public float $gpa;

    public function __construct(?int $userId, string $name, string $email, string $passwordHash,
                                string $studentNumber, string $major, float $gpa)
    {
        parent::__construct($userId, $name, $email, $passwordHash, 'student');
        $this->studentNumber = $studentNumber;
        $this->major = $major;
        $this->gpa = $gpa;
    }
}
