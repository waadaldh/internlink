<?php
namespace InternLink\Entities;

/**
 * A student's application to an internship opportunity.
 */
class Application
{
    public ?int $applicationId;
    public int $opportunityId;
    public int $studentId;
    public string $cvFile;
    public ?string $note;
    public string $status;
    public ?string $companyNote = null;
    public string $appliedAt = '';

    // Extra details filled when read with joins (for display only)
    public int $companyId = 0;
    public string $position = '';
    public string $companyName = '';
    public string $studentName = '';
    public string $major = '';
    public float $gpa = 0;

    public function __construct(?int $applicationId, int $opportunityId, int $studentId,
                                string $cvFile, ?string $note, string $status = 'Submitted')
    {
        $this->applicationId = $applicationId;
        $this->opportunityId = $opportunityId;
        $this->studentId = $studentId;
        $this->cvFile = $cvFile;
        $this->note = $note;
        $this->status = $status;
    }
}
