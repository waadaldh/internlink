<?php
namespace InternLink\BL;

use InternLink\DAL\UserDAO;
use InternLink\Entities\User;
use InternLink\Entities\Student;

/**
 * Business logic for accounts: registration, login, admin management.
 */
class UserService
{
    public const MAJORS = ['Information Technology', 'Computer Science', 'Information Systems'];
    private const NAME_PATTERN = '/^[\p{Arabic}A-Za-z ]+$/u';

    private UserDAO $userDAO;

    public function __construct()
    {
        $this->userDAO = new UserDAO();
    }

    /** Register a new student. Returns the new user id. */
    public function registerStudent(array $input): int
    {
        $v = new Validator($input);
        $student = $this->validateStudent($v, $input);
        if (($input['confirm'] ?? '') !== ($input['password'] ?? '') && !$v->hasError('password')) {
            $v->addError('confirm', 'Passwords do not match.');
        }
        $v->throwIfErrors();
        return $this->userDAO->createStudent($student);
    }

    /**
     * Log in. $allowedRoles decides which accounts may use this login page
     * (students on login.php, companies and admins on staff-login.php).
     */
    public function login(array $input, array $allowedRoles): User
    {
        $v = new Validator($input);
        $email = $v->email();
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if ($password === '') {
            $v->addError('password', 'Password is required.');
        }
        $v->throwIfErrors();

        $user = $this->userDAO->findByEmail($email);
        if (!$user || !in_array($user->role, $allowedRoles, true)
            || !password_verify($password, $user->passwordHash)) {
            throw new BusinessException('Invalid email or password.');
        }
        return $user;
    }

    /** Admin: add a student or company account. Returns the account type. */
    public function addAccount(array $input): string
    {
        $v = new Validator($input);
        $type = $v->choice('type', 'Account type', ['student', 'company']);
        if ($type === 'student') {
            $student = $this->validateStudent($v, $input);
            $v->throwIfErrors();
            $this->userDAO->createStudent($student);
        } else {
            $name = $v->text('name', 'Name', 3, 100);
            $email = $this->validateNewEmail($v);
            $password = $v->password();
            $v->throwIfErrors();
            $this->userDAO->createUser(new User(null, $name, $email, password_hash($password, PASSWORD_DEFAULT), 'company'));
        }
        return $type;
    }

    /** Admin: delete an account (admin accounts cannot be deleted). Returns the role. */
    public function deleteAccount($userId): string
    {
        $user = $this->userDAO->findById((int) $userId);
        if (!$user) {
            throw new BusinessException('Account not found.');
        }
        if ($user->role === 'admin') {
            throw new BusinessException('Admin accounts cannot be deleted.');
        }
        $this->userDAO->delete($user->userId);
        return $user->role;
    }

    /** @return Student[] */
    public function getStudents(): array
    {
        return $this->userDAO->getAllStudents();
    }

    /** @return User[] */
    public function getCompanies(): array
    {
        return $this->userDAO->getAllCompanies();
    }

    // ---------------------------------------------------------------

    /** Validate all student fields and build a Student object. */
    private function validateStudent(Validator $v, array $input): Student
    {
        $name = $v->text('name', 'Full name', 3, 100, self::NAME_PATTERN, 'Name must contain letters only.');
        $number = $v->text('student_number', 'Student ID', 9, 9, '/^[0-9]{9}$/', 'Student ID must be exactly 9 digits.');
        $email = $this->validateNewEmail($v);
        $major = $v->choice('major', 'Major', self::MAJORS);
        $gpa = $v->number('gpa', 'GPA', 0, 5);
        $password = $v->password();

        // Unique student number
        if (!$v->hasError('student_number') && $this->userDAO->studentNumberExists($number)) {
            $v->addError('student_number', 'This student ID is already registered.');
        }
        return new Student(null, $name, $email, password_hash($password, PASSWORD_DEFAULT), $number, $major, $gpa);
    }

    /** E-mail must be valid and not used by another account (unique username). */
    private function validateNewEmail(Validator $v): string
    {
        $email = $v->email();
        if (!$v->hasError('email') && $this->userDAO->emailExists($email)) {
            $v->addError('email', 'This email is already registered.');
        }
        return $email;
    }
}
