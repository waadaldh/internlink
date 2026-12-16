<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\ApplicationService;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

Auth::requireRole('student');

try {
    $application = (new ApplicationService())->getForStudentById(Auth::userId(), $_GET['id'] ?? 0);
} catch (Throwable $ex) {
    Auth::flash(ExceptionHandler::userMessage($ex), 'err');
    redirect('student.php');
}

$title = 'Application Submitted';
$active = 'student.php';
require 'includes/header.php';
?>
<div class="confirm card">
  <div class="check">&#10003;</div>
  <h1>Application submitted</h1>
  <br>
  <div style="text-align:left">
    <div class="summary-line"><span>Application number</span><b>#<?= $application->applicationId ?></b></div>
    <div class="summary-line"><span>Position</span><span><?= e($application->position) ?></span></div>
    <div class="summary-line"><span>Company</span><span><?= e($application->companyName) ?></span></div>
    <div class="summary-line"><span>Status</span>
      <span class="badge <?= statusClass($application->status) ?>"><?= e($application->status) ?></span></div>
  </div>
  <br>
  <a href="student.php?tab=apps" class="btn dark">Go to My Applications</a>
</div>
<?php require 'includes/footer.php'; ?>
