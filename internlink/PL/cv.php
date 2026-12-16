<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\ApplicationService;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

// CV files are stored on the Business tier. This page sends one CV
// only to the company that owns the opportunity or to the student who applied (BR1).
$role = Auth::role();
if (!in_array($role, ['company', 'student'], true)) {
    redirect('index.php');
}
try {
    // The CV is stored on the Business tier; it is requested through the API
    $pdf = (new ApplicationService())->cvContent($role, Auth::userId(), $_GET['id'] ?? 0);
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="cv.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
} catch (Throwable $ex) {
    Auth::flash(ExceptionHandler::userMessage($ex), 'err');
    redirect($role === 'company' ? 'company.php' : 'student.php');
}
