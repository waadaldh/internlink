<?php
namespace InternLink\BL;

use InternLink\DAL\OpportunityDAO;
use InternLink\Entities\Opportunity;

/**
 * Business logic for internship opportunities (main entity – Create, Read, Update, Delete).
 */
class OpportunityService
{
    private const POSITION_PATTERN = '/^[\p{Arabic}A-Za-z0-9 .,&\/()\-]+$/u';
    private const CITY_PATTERN = '/^[\p{Arabic}A-Za-z ]+$/u';

    private OpportunityDAO $opportunityDAO;

    public function __construct()
    {
        $this->opportunityDAO = new OpportunityDAO();
    }

    /** READ: all opportunities (student page). @return Opportunity[] */
    public function getAll(): array
    {
        return $this->opportunityDAO->getAll();
    }

    /** READ: one opportunity. */
    public function get($id): Opportunity
    {
        $opportunity = $this->opportunityDAO->getById((int) $id);
        if (!$opportunity) {
            throw new BusinessException('Internship opportunity not found.');
        }
        return $opportunity;
    }

    /** READ: the opportunities of one company. @return Opportunity[] */
    public function getForCompany(int $companyId): array
    {
        return $this->opportunityDAO->getByCompany($companyId);
    }

    /** BR4: an opportunity is open until the end of its deadline day. */
    public function isOpen(Opportunity $o): bool
    {
        return $o->deadline >= date('Y-m-d');
    }

    /** CREATE. Returns the new id. */
    public function create(int $companyId, array $input): int
    {
        $v = new Validator($input);
        $o = new Opportunity(null, $companyId,
            $v->text('position', 'Position', 3, 100, self::POSITION_PATTERN, 'Position contains invalid characters.'),
            $v->text('city', 'City', 2, 60, self::CITY_PATTERN, 'City must contain letters only.'),
            $v->number('min_gpa', 'Minimum GPA', 0, 5),
            // BR4: the deadline of a new opportunity must be today or in the future
            $v->date('deadline', 'Deadline', date('Y-m-d'), 'Deadline must be today or a future date.'));
        $v->throwIfErrors();
        return $this->opportunityDAO->create($o);
    }

    /** UPDATE (only the owner company). */
    public function update(int $companyId, $id, array $input): void
    {
        $current = $this->getOwned($companyId, $id);
        $v = new Validator($input);
        // BR7: the deadline can only be extended, never shortened (and not to a past date)
        $minDeadline = max($current->deadline, date('Y-m-d'));
        $o = new Opportunity($current->opportunityId, $companyId,
            $v->text('position', 'Position', 3, 100, self::POSITION_PATTERN, 'Position contains invalid characters.'),
            $v->text('city', 'City', 2, 60, self::CITY_PATTERN, 'City must contain letters only.'),
            $v->number('min_gpa', 'Minimum GPA', 0, 5),
            $v->date('deadline', 'Deadline', $minDeadline,
                     'The deadline can only be extended (not before ' . date('d M Y', strtotime($minDeadline)) . ').'));
        $v->throwIfErrors();
        $this->opportunityDAO->update($o);
    }

    /** DELETE (only the owner company; BR7: not allowed when it has applications). */
    public function delete(int $companyId, $id): void
    {
        $opportunity = $this->getOwned($companyId, $id);
        if ($opportunity->applicationsCount > 0) {
            throw new BusinessException('This opportunity cannot be deleted because it already has applications.');
        }
        $this->opportunityDAO->delete($opportunity->opportunityId, $companyId);
    }

    /** BR1: a company can only change its own opportunities. */
    private function getOwned(int $companyId, $id): Opportunity
    {
        $opportunity = $this->get($id);
        if ($opportunity->companyId !== $companyId) {
            throw new BusinessException('You can only manage your own opportunities.');
        }
        return $opportunity;
    }
}
