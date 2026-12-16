<?php
namespace InternLink\Entities;

/**
 * An internship opportunity published by a company (main entity of the project).
 */
class Opportunity
{
    public ?int $opportunityId;
    public int $companyId;
    public string $position;
    public string $city;
    public float $minGpa;
    public string $deadline;          // YYYY-MM-DD
    public string $companyName = '';  // filled when read with a join
    public int $applicationsCount = 0;
    public bool $isOpen = true;       // BR4 result, filled by the Business tier API

    public function __construct(?int $opportunityId, int $companyId, string $position,
                                string $city, float $minGpa, string $deadline)
    {
        $this->opportunityId = $opportunityId;
        $this->companyId = $companyId;
        $this->position = $position;
        $this->city = $city;
        $this->minGpa = $minGpa;
        $this->deadline = $deadline;
    }
}
