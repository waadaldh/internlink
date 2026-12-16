<?php
namespace InternLink\DAL;

use InternLink\Entities\Application;

/**
 * Data access for the applications table – stored procedures only.
 */
class ApplicationDAO
{
    /** CREATE */
    public function create(Application $a): int
    {
        $rows = Database::callProcedure('sp_application_create',
            [$a->opportunityId, $a->studentId, $a->cvFile, $a->note]);
        return (int) $rows[0]['id'];
    }

    /** READ one with details. */
    public function getById(int $id): ?Application
    {
        $rows = Database::callProcedure('sp_application_get', [$id]);
        return $rows ? $this->toApplication($rows[0]) : null;
    }

    /** READ the applications of one student. @return Application[] */
    public function getByStudent(int $studentId): array
    {
        return array_map([$this, 'toApplication'],
                         Database::callProcedure('sp_applications_get_by_student', [$studentId]));
    }

    /** READ the applications on the opportunities of one company. @return Application[] */
    public function getByCompany(int $companyId): array
    {
        return array_map([$this, 'toApplication'],
                         Database::callProcedure('sp_applications_get_by_company', [$companyId]));
    }

    public function exists(int $opportunityId, int $studentId): bool
    {
        return (int) Database::callProcedure('sp_application_exists', [$opportunityId, $studentId])[0]['total'] > 0;
    }

    public function countOpen(int $studentId): int
    {
        return (int) Database::callProcedure('sp_applications_count_open', [$studentId])[0]['total'];
    }

    /** UPDATE the status. */
    public function updateStatus(int $id, string $status): void
    {
        Database::callProcedure('sp_application_update_status', [$id, $status]);
    }

    /** UPDATE: save the company's decision and note. */
    public function saveDecision(int $id, string $status, ?string $companyNote): void
    {
        Database::callProcedure('sp_application_save_decision', [$id, $status, $companyNote]);
    }

    private function toApplication(array $r): Application
    {
        $a = new Application((int) $r['application_id'], (int) $r['opportunity_id'],
                             (int) $r['student_id'], $r['cv_file'], $r['note'], $r['status']);
        $a->companyNote = $r['company_note'];
        $a->appliedAt = $r['applied_at'];
        $a->companyId = (int) $r['company_id'];
        $a->position = $r['position'];
        $a->companyName = $r['company_name'];
        $a->studentName = $r['student_name'];
        $a->major = $r['major'];
        $a->gpa = (float) $r['gpa'];
        return $a;
    }
}
