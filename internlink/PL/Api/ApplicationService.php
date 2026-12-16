<?php
namespace InternLink\PL\Api;

use InternLink\Entities\Application;

/**
 * Presentation-side proxy of the Business tier's ApplicationService.
 * Each method is an HTTP request to the Business tier API.
 */
class ApplicationService
{
    public function eligibilityProblem(int $studentId, $opportunityId): ?string
    {
        return ApiClient::call('application_eligibility',
                               ['student_id' => $studentId, 'opportunity_id' => $opportunityId]);
    }

    /** The CV file is forwarded to the Business tier, which validates and stores it. */
    public function apply(int $studentId, $opportunityId, array $input, ?array $file): int
    {
        return (int) ApiClient::call('application_apply',
                                     ['student_id' => $studentId, 'opportunity_id' => $opportunityId] + $input, $file);
    }

    public function getForStudent(int $studentId): array
    {
        return Mapper::list(ApiClient::call('applications_get_by_student', ['student_id' => $studentId]), 'application');
    }

    public function getForStudentById(int $studentId, $applicationId): Application
    {
        return Mapper::application(ApiClient::call('application_get_for_student',
                                                   ['student_id' => $studentId, 'id' => $applicationId]));
    }

    public function getForCompany(int $companyId): array
    {
        return Mapper::list(ApiClient::call('applications_get_by_company', ['company_id' => $companyId]), 'application');
    }

    public function openForReview(int $companyId, $applicationId): Application
    {
        return Mapper::application(ApiClient::call('application_open_for_review',
                                                   ['company_id' => $companyId, 'id' => $applicationId]));
    }

    public function decide(int $companyId, $applicationId, array $input): string
    {
        return ApiClient::call('application_decide', ['company_id' => $companyId, 'id' => $applicationId] + $input);
    }

    /** The PDF bytes of a CV (the Business tier checks that this user may see it). */
    public function cvContent(string $role, int $userId, $applicationId): string
    {
        return ApiClient::download('application_cv', ['role' => $role, 'user_id' => $userId, 'id' => $applicationId]);
    }
}
