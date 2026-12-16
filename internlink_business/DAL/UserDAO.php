<?php
namespace InternLink\DAL;

use InternLink\Entities\User;
use InternLink\Entities\Student;

/**
 * Data access for accounts (tables users + students) – stored procedures only.
 */
class UserDAO
{
    /** CREATE a student (sp_student_create runs one transaction for both tables). */
    public function createStudent(Student $s): int
    {
        $rows = Database::callProcedure('sp_student_create',
            [$s->name, $s->email, $s->passwordHash, $s->studentNumber, $s->major, $s->gpa]);
        return (int) $rows[0]['id'];
    }

    /** CREATE a company or admin account. */
    public function createUser(User $u): int
    {
        $rows = Database::callProcedure('sp_user_create', [$u->name, $u->email, $u->passwordHash, $u->role]);
        return (int) $rows[0]['id'];
    }

    /** READ an account by e-mail (login). */
    public function findByEmail(string $email): ?User
    {
        $rows = Database::callProcedure('sp_user_get_by_email', [$email]);
        return $rows ? $this->toUser($rows[0]) : null;
    }

    /** READ an account by id. */
    public function findById(int $userId): ?User
    {
        $rows = Database::callProcedure('sp_user_get_by_id', [$userId]);
        return $rows ? $this->toUser($rows[0]) : null;
    }

    /** READ one student with student data. */
    public function getStudentById(int $userId): ?Student
    {
        $rows = Database::callProcedure('sp_student_get', [$userId]);
        return $rows ? $this->toStudent($rows[0]) : null;
    }

    /** @return Student[] */
    public function getAllStudents(): array
    {
        return array_map([$this, 'toStudent'], Database::callProcedure('sp_students_get_all'));
    }

    /** @return User[] */
    public function getAllCompanies(): array
    {
        return array_map([$this, 'toUser'], Database::callProcedure('sp_companies_get_all'));
    }

    public function emailExists(string $email): bool
    {
        return (int) Database::callProcedure('sp_user_email_exists', [$email])[0]['total'] > 0;
    }

    public function studentNumberExists(string $number): bool
    {
        return (int) Database::callProcedure('sp_student_number_exists', [$number])[0]['total'] > 0;
    }

    /** DELETE an account. */
    public function delete(int $userId): bool
    {
        return (int) Database::callProcedure('sp_user_delete', [$userId])[0]['affected'] > 0;
    }

    private function toUser(array $r): User
    {
        return new User((int) $r['user_id'], $r['name'], $r['email'], $r['password_hash'], $r['role']);
    }

    private function toStudent(array $r): Student
    {
        return new Student((int) $r['user_id'], $r['name'], $r['email'], $r['password_hash'],
                           $r['student_number'], $r['major'], (float) $r['gpa']);
    }
}
