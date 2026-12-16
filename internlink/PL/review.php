<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\ApplicationService;
use InternLink\PL\Api\ValidationException;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

Auth::requireRole('company');
$applicationService = new ApplicationService();
$id = $_GET['id'] ?? 0;
$error = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $decision = $applicationService->decide(Auth::userId(), $id, $_POST);
        Auth::flash('Decision saved: ' . $decision);
        redirect('company.php');
    } catch (ValidationException $ex) {
        $errors = $ex->getErrors();
        $error = $errors['decision'] ?? $ex->getMessage();
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
    }
}

try {
    // Business Layer: owner company only; opening moves Submitted -> Under Review
    $application = $applicationService->openForReview(Auth::userId(), $id);
} catch (Throwable $ex) {
    Auth::flash(ExceptionHandler::userMessage($ex), 'err');
    redirect('company.php');
}
$decided = in_array($application->status, ['Accepted', 'Rejected'], true);

$title = 'Review Application';
$active = 'company.php';
require 'includes/header.php';
?>
<h1>Review Application</h1>
<p class="sub"><?= e($application->position) ?></p>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="grid g2">
  <div class="card">
    <div class="summary-line"><span>Student</span><span><?= e($application->studentName) ?></span></div>
    <div class="summary-line"><span>Major</span><span><?= e($application->major) ?></span></div>
    <div class="summary-line"><span>GPA</span><span><?= number_format($application->gpa, 2) ?> / 5</span></div>
    <div class="summary-line"><span>CV</span><span><a href="cv.php?id=<?= $application->applicationId ?>" target="_blank">Open CV</a></span></div>
    <div class="summary-line"><span>Student note</span><span><?= $application->note ? e($application->note) : '&mdash;' ?></span></div>
    <div class="summary-line"><span>Status</span>
      <span class="badge <?= statusClass($application->status) ?>"><?= e($application->status) ?></span></div>
  </div>
  <div class="card">
    <?php if ($decided): ?>
      <p class="sub" style="margin:0">Decision saved: <b><?= e($application->status) ?></b></p>
      <?php if ($application->companyNote): ?><p style="margin-top:10px"><?= e($application->companyNote) ?></p><?php endif; ?>
    <?php else: ?>
    <form method="post" data-validate novalidate>
      <label for="company_note" style="margin-top:0">Note to student (optional)</label>
      <textarea id="company_note" name="company_note" rows="4" maxlength="500"<?= inv($errors, 'company_note') ?>><?= old('company_note') ?></textarea>
      <?= err($errors, 'company_note') ?>
      <div class="actions">
        <button class="btn red" name="decision" value="Rejected"
                data-confirm="The student will see that the application was rejected.">Reject</button>
        <button class="btn green" name="decision" value="Accepted"
                data-confirm="The student will see that the application was accepted.">Accept</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
