<?php
/**
 * Business tier API (web service).
 *
 * This file is the ONLY entry point of the Business tier over the network.
 * The Presentation tier (on another device) sends an HTTP POST request with:
 *   - the header  X-API-Key: <API_KEY>
 *   - the field   action = the operation to run (e.g. 'opportunity_create')
 *   - the form fields of that operation
 * The API calls the Business Layer (BL), which validates the data and calls the
 * Data Access Layer (DAL), which calls the stored procedures on the Data tier.
 * The answer is JSON:  {"ok": true, "data": ...}
 *                  or  {"ok": false, "type": "validation" | "business" | "error", "message": ..., "errors": {...}}
 */
require_once __DIR__ . '/../config/autoload.php';

use InternLink\BL\UserService;
use InternLink\BL\OpportunityService;
use InternLink\BL\ApplicationService;
use InternLink\BL\ValidationException;
use InternLink\BL\BusinessException;
use InternLink\BL\ExceptionHandler;
use InternLink\Entities\User;
use InternLink\Entities\Opportunity;

/** Send a JSON answer and stop. */
function respond(array $body, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Convert entities to plain arrays for JSON (password hashes are never sent). */
function export($value)
{
    if (is_array($value)) {
        return array_map('export', $value);
    }
    if (is_object($value)) {
        $data = get_object_vars($value);
        unset($data['passwordHash']);
        return $data;
    }
    return $value;
}

/** Opportunity + its open/closed state (BR4 is decided here, in the Business tier). */
function exportOpportunity(Opportunity $o, OpportunityService $service): array
{
    $o->isOpen = $service->isOpen($o);
    return export($o);
}

// 1. Only POST requests from the Presentation tier, identified by the shared key
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['ok' => false, 'type' => 'error', 'message' => 'Only POST requests are accepted.'], 405);
}
if (!hash_equals(API_KEY, (string) ($_SERVER['HTTP_X_API_KEY'] ?? ''))) {
    respond(['ok' => false, 'type' => 'error', 'message' => 'Access denied.'], 401);
}

$in = $_POST;
$action = (string) ($in['action'] ?? '');
$int = fn(string $key): int => (int) ($in[$key] ?? 0);

try {
    $users = new UserService();
    $opportunities = new OpportunityService();
    $applications = new ApplicationService();

    switch ($action) {
        // ---------------- Users ----------------
        case 'user_register':
            $data = $users->registerStudent($in);
            break;
        case 'user_login':
            $data = export($users->login($in, (array) ($in['roles'] ?? [])));
            break;
        case 'user_add_account':
            $data = $users->addAccount($in);
            break;
        case 'user_delete':
            $data = $users->deleteAccount($in['user_id'] ?? 0);
            break;
        case 'students_get_all':
            $data = export($users->getStudents());
            break;
        case 'companies_get_all':
            $data = export($users->getCompanies());
            break;

        // ---------------- Opportunities (main entity: CRUD) ----------------
        case 'opportunities_get_all':
            $data = array_map(fn($o) => exportOpportunity($o, $opportunities), $opportunities->getAll());
            break;
        case 'opportunity_get':
            $data = exportOpportunity($opportunities->get($in['id'] ?? 0), $opportunities);
            break;
        case 'opportunities_get_by_company':
            $data = array_map(fn($o) => exportOpportunity($o, $opportunities),
                              $opportunities->getForCompany($int('company_id')));
            break;
        case 'opportunity_create':
            $data = $opportunities->create($int('company_id'), $in);
            break;
        case 'opportunity_update':
            $opportunities->update($int('company_id'), $in['id'] ?? 0, $in);
            $data = true;
            break;
        case 'opportunity_delete':
            $opportunities->delete($int('company_id'), $in['id'] ?? 0);
            $data = true;
            break;

        // ---------------- Applications ----------------
        case 'application_eligibility':
            $data = $applications->eligibilityProblem($int('student_id'), $in['opportunity_id'] ?? 0);
            break;
        case 'application_apply':
            $data = $applications->apply($int('student_id'), $in['opportunity_id'] ?? 0, $in, $_FILES['cv'] ?? null);
            break;
        case 'applications_get_by_student':
            $data = export($applications->getForStudent($int('student_id')));
            break;
        case 'application_get_for_student':
            $data = export($applications->getForStudentById($int('student_id'), $in['id'] ?? 0));
            break;
        case 'applications_get_by_company':
            $data = export($applications->getForCompany($int('company_id')));
            break;
        case 'application_open_for_review':
            $data = export($applications->openForReview($int('company_id'), $in['id'] ?? 0));
            break;
        case 'application_decide':
            $data = $applications->decide($int('company_id'), $in['id'] ?? 0, $in);
            break;
        case 'application_cv':
            // Sends the PDF itself (only to the owner company or the student who applied)
            $path = $applications->cvPath((string) ($in['role'] ?? ''), $int('user_id'), $in['id'] ?? 0);
            header('Content-Type: application/pdf');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;

        default:
            respond(['ok' => false, 'type' => 'error', 'message' => 'Unknown action.'], 400);
    }
    respond(['ok' => true, 'data' => $data]);

} catch (ValidationException $e) {
    respond(['ok' => false, 'type' => 'validation', 'message' => $e->getMessage(), 'errors' => $e->getErrors()]);
} catch (BusinessException $e) {
    respond(['ok' => false, 'type' => 'business', 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    // System errors are logged on the Business tier; the caller only gets a safe message
    respond(['ok' => false, 'type' => 'error', 'message' => ExceptionHandler::userMessage($e)]);
}
