<?php
namespace InternLink\PL\Api;

use InternLink\Entities\User;

/**
 * Presentation-side proxy of the Business tier's UserService.
 * Same methods as the real service, but each one is an HTTP request to the API.
 */
class UserService
{
    /** Majors offered in the forms (the Business tier validates the chosen value). */
    public const MAJORS = ['Information Technology', 'Computer Science', 'Information Systems'];

    public function registerStudent(array $input): int
    {
        return (int) ApiClient::call('user_register', $input);
    }

    public function login(array $input, array $allowedRoles): User
    {
        return Mapper::user(ApiClient::call('user_login', ['roles' => $allowedRoles] + $input));
    }

    public function addAccount(array $input): string
    {
        return ApiClient::call('user_add_account', $input);
    }

    public function deleteAccount($userId): string
    {
        return ApiClient::call('user_delete', ['user_id' => $userId]);
    }

    public function getStudents(): array
    {
        return Mapper::list(ApiClient::call('students_get_all'), 'student');
    }

    public function getCompanies(): array
    {
        return Mapper::list(ApiClient::call('companies_get_all'), 'user');
    }
}
