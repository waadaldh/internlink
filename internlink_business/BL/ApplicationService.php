<?php
namespace InternLink\BL;

use InternLink\DAL\ApplicationDAO;
use InternLink\DAL\UserDAO;
use InternLink\DAL\Database;
use InternLink\Entities\Application;

/**
 * Business logic for applications: applying, reviewing and deciding.
 */
class ApplicationService
{
    private const MAX_OPEN = 3;      // BR5
    private const MAX_CV_MB = 5;     // BR6
    private const DECISIONS = ['Accepted', 'Rejected'];

    private ApplicationDAO $applicationDAO;
    private UserDAO $userDAO;
    private OpportunityService $opportunityService;

    public function __construct()
    {
        $this->applicationDAO = new ApplicationDAO();
        $this->userDAO = new UserDAO();
        $this->opportunityService = new OpportunityService();
    }

    /**
     * Returns the reason why the student cannot apply, or null if he/she can apply.
     * Checks BR4 (deadline), BR2 (GPA), BR3 (duplicate) and BR5 (open applications).
     */
    public function eligibilityProblem(int $studentId, $opportunityId): ?string
    {
        $opportunity = $this->opportunityService->get($opportunityId);
        $student = $this->userDAO->getStudentById($studentId);
        if (!$student) {
            return 'Student account not found.';
        }
        if (!$this->opportunityService->isOpen($opportunity)) {
            return 'The deadline for this internship has passed.';
        }
        if ($student->gpa < $opportunity->minGpa) {
            return sprintf('Your GPA (%.2f) does not meet the minimum required (%.2f) for this internship.',
                           $student->gpa, $opportunity->minGpa);
        }
        if ($this->applicationDAO->exists($opportunity->opportunityId, $studentId)) {
            return 'You have already applied to this internship.';
        }
        if ($this->applicationDAO->countOpen($studentId) >= self::MAX_OPEN) {
            return 'You already have ' . self::MAX_OPEN . ' open applications. Wait for a decision before applying again.';
        }
        return null;
    }

    /** CREATE an application (server-side validation + all business rules). Returns the new id. */
    public function apply(int $studentId, $opportunityId, array $input, ?array $file): int
    {
        $opportunity = $this->opportunityService->get($opportunityId);
        $problem = $this->eligibilityProblem($studentId, $opportunity->opportunityId);
        if ($problem !== null) {
            throw new BusinessException($problem);
        }

        $v = new Validator($input);
        $note = $v->text('note', 'Note', 0, 500, null, null, false);
        if (($input['agree'] ?? '') !== 'on') {
            $v->addError('agree', 'Please confirm before submitting.');
        }
        $v->pdfFile($file, 'cv', self::MAX_CV_MB);          // BR6
        $v->throwIfErrors();

        // Save the CV outside the public folder with a safe, unique name
        if (!is_dir(CV_FOLDER)) {
            mkdir(CV_FOLDER, 0775, true);
        }
        $fileName = sprintf('cv_%d_%d_%s.pdf', $studentId, time(), bin2hex(random_bytes(4)));
        if (!move_uploaded_file($file['tmp_name'], CV_FOLDER . $fileName)) {
            throw new \RuntimeException('Could not save the uploaded CV.');
        }

        $application = new Application(null, $opportunity->opportunityId, $studentId,
                                       $fileName, $note !== '' ? $note : null);
        try {
            // BR5 is checked again inside one transaction with the insert
            return Database::transaction(function () use ($application, $studentId) {
                if ($this->applicationDAO->countOpen($studentId) >= self::MAX_OPEN) {
                    throw new BusinessException('You already have ' . self::MAX_OPEN . ' open applications.');
                }
                return $this->applicationDAO->create($application);
            });
        } catch (\Throwable $e) {
            @unlink(CV_FOLDER . $fileName);   // do not keep the file if saving failed
            throw $e;
        }
    }

    /** READ: the applications of one student. @return Application[] */
    public function getForStudent(int $studentId): array
    {
        return $this->applicationDAO->getByStudent($studentId);
    }

    /** READ: one application of the logged-in student (BR1). */
    public function getForStudentById(int $studentId, $applicationId): Application
    {
        $application = $this->applicationDAO->getById((int) $applicationId);
        if (!$application || $application->studentId !== $studentId) {
            throw new BusinessException('Application not found.');
        }
        return $application;
    }

    /** READ: applications on the company's opportunities. @return Application[] */
    public function getForCompany(int $companyId): array
    {
        return $this->applicationDAO->getByCompany($companyId);
    }

    /** Open an application for review: Submitted -> Under Review (BR1: owner company only). */
    public function openForReview(int $companyId, $applicationId): Application
    {
        $application = $this->getForCompanyById($companyId, $applicationId);
        if ($application->status === 'Submitted') {
            $this->applicationDAO->updateStatus($application->applicationId, 'Under Review');
            $application->status = 'Under Review';
        }
        return $application;
    }

    /** UPDATE: save the company's decision (BR8: only from Under Review; final). */
    public function decide(int $companyId, $applicationId, array $input): string
    {
        $application = $this->getForCompanyById($companyId, $applicationId);
        $v = new Validator($input);
        $decision = $v->choice('decision', 'decision', self::DECISIONS);
        $note = $v->text('company_note', 'Note', 0, 500, null, null, false);
        $v->throwIfErrors();
        if ($application->status !== 'Under Review') {
            throw new BusinessException('A decision can only be made on an application that is Under Review.');
        }
        $this->applicationDAO->saveDecision($application->applicationId, $decision, $note !== '' ? $note : null);
        return $decision;
    }

    /** Full path of a CV file, only for the owner company or the student who applied (BR1). */
    public function cvPath(string $role, int $userId, $applicationId): string
    {
        $application = $role === 'company'
            ? $this->getForCompanyById($userId, $applicationId)
            : $this->getForStudentById($userId, $applicationId);
        $path = CV_FOLDER . basename($application->cvFile);
        if (!is_file($path)) {
            throw new BusinessException('CV file not found.');
        }
        return $path;
    }

    private function getForCompanyById(int $companyId, $applicationId): Application
    {
        $application = $this->applicationDAO->getById((int) $applicationId);
        if (!$application || $application->companyId !== $companyId) {
            throw new BusinessException('Application not found.');
        }
        return $application;
    }
}
