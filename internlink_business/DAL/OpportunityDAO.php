<?php
namespace InternLink\DAL;

use InternLink\Entities\Opportunity;

/**
 * Data access for the opportunities table (main entity) – full CRUD with stored procedures.
 */
class OpportunityDAO
{
    /** CREATE */
    public function create(Opportunity $o): int
    {
        $rows = Database::callProcedure('sp_opportunity_create',
            [$o->companyId, $o->position, $o->city, $o->minGpa, $o->deadline]);
        return (int) $rows[0]['id'];
    }

    /** READ all. @return Opportunity[] */
    public function getAll(): array
    {
        return array_map([$this, 'toOpportunity'], Database::callProcedure('sp_opportunities_get_all'));
    }

    /** READ one. */
    public function getById(int $id): ?Opportunity
    {
        $rows = Database::callProcedure('sp_opportunity_get', [$id]);
        return $rows ? $this->toOpportunity($rows[0]) : null;
    }

    /** READ the opportunities of one company. @return Opportunity[] */
    public function getByCompany(int $companyId): array
    {
        return array_map([$this, 'toOpportunity'],
                         Database::callProcedure('sp_opportunities_get_by_company', [$companyId]));
    }

    /** UPDATE */
    public function update(Opportunity $o): void
    {
        Database::callProcedure('sp_opportunity_update',
            [$o->opportunityId, $o->companyId, $o->position, $o->city, $o->minGpa, $o->deadline]);
    }

    /** DELETE */
    public function delete(int $id, int $companyId): bool
    {
        return (int) Database::callProcedure('sp_opportunity_delete', [$id, $companyId])[0]['affected'] > 0;
    }

    private function toOpportunity(array $r): Opportunity
    {
        $o = new Opportunity((int) $r['opportunity_id'], (int) $r['company_id'], $r['position'],
                             $r['city'], (float) $r['min_gpa'], $r['deadline']);
        $o->companyName = $r['company_name'] ?? '';
        $o->applicationsCount = (int) ($r['applications_count'] ?? 0);
        return $o;
    }
}
