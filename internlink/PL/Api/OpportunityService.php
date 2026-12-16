<?php
namespace InternLink\PL\Api;

use InternLink\Entities\Opportunity;

/**
 * Presentation-side proxy of the Business tier's OpportunityService (main entity – CRUD).
 * Each method is an HTTP request to the Business tier API.
 */
class OpportunityService
{
    /** READ all */
    public function getAll(): array
    {
        return Mapper::list(ApiClient::call('opportunities_get_all'), 'opportunity');
    }

    /** READ one */
    public function get($id): Opportunity
    {
        return Mapper::opportunity(ApiClient::call('opportunity_get', ['id' => $id]));
    }

    /** READ the opportunities of one company */
    public function getForCompany(int $companyId): array
    {
        return Mapper::list(ApiClient::call('opportunities_get_by_company', ['company_id' => $companyId]), 'opportunity');
    }

    /** BR4 result calculated by the Business tier */
    public function isOpen(Opportunity $o): bool
    {
        return $o->isOpen;
    }

    /** CREATE */
    public function create(int $companyId, array $input): int
    {
        return (int) ApiClient::call('opportunity_create', ['company_id' => $companyId] + $input);
    }

    /** UPDATE */
    public function update(int $companyId, $id, array $input): void
    {
        ApiClient::call('opportunity_update', ['company_id' => $companyId, 'id' => $id] + $input);
    }

    /** DELETE */
    public function delete(int $companyId, $id): void
    {
        ApiClient::call('opportunity_delete', ['company_id' => $companyId, 'id' => $id]);
    }
}
