<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\OpportunityService;
use InternLink\PL\Api\ApplicationService;
use InternLink\PL\Api\ValidationException;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

Auth::requireRole('student');
$applicationService = new ApplicationService();
$opportunityId = $_GET['id'] ?? 0;

try {
    $opportunity = (new OpportunityService())->get($opportunityId);
} catch (Throwable $ex) {
    Auth::flash(ExceptionHandler::userMessage($ex), 'err');
    redirect('student.php');
}

$error = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Business Layer: GPA, deadline, duplicate, open-applications limit, PDF type/size, note length
        $id = $applicationService->apply(Auth::userId(), $opportunityId, $_POST, $_FILES['cv'] ?? null);
        redirect('confirmation.php?id=' . $id);
    } catch (ValidationException $ex) {
        $errors = $ex->getErrors();
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
    }
}

// Business rules checked before showing the form (BR2, BR3, BR4, BR5)
$problem = $applicationService->eligibilityProblem(Auth::userId(), $opportunity->opportunityId);

$title = 'Apply';
$active = 'student.php';
require 'includes/header.php';
?>
<h1>Apply for Internship</h1>
<p class="sub"><?= e($opportunity->position) ?> &middot; <?= e($opportunity->companyName) ?></p>
<?php if ($problem !== null): ?>
  <div class="alert err" style="max-width:720px"><?= e($problem) ?></div>
  <a href="student.php" class="btn light">Back to Internships</a>
<?php else: ?>
<?php if ($error): ?><div class="alert err" style="max-width:720px"><?= e($error) ?></div><?php endif; ?>
<div class="stepper" style="max-width:720px"><div class="on">1. Details</div><div>2. Upload CV</div><div>3. Submit</div></div>

<form class="card" method="post" enctype="multipart/form-data" data-validate novalidate style="max-width:720px">
  <div class="step on" data-step="1">
    <div class="summary-line"><span>Company</span><span><?= e($opportunity->companyName) ?></span></div>
    <div class="summary-line"><span>Position</span><span><?= e($opportunity->position) ?></span></div>
    <div class="summary-line"><span>City</span><span><?= e($opportunity->city) ?></span></div>
    <div class="summary-line"><span>Minimum GPA</span><span><?= number_format($opportunity->minGpa, 2) ?></span></div>
    <div class="summary-line"><span>Deadline</span><span><?= fmtDate($opportunity->deadline) ?></span></div>
    <div class="actions"><a href="student.php" class="btn light">Cancel</a>
      <button type="button" class="btn dark" onclick="nextStep()">Next</button></div>
  </div>

  <div class="step" data-step="2">
    <label for="cv">CV (PDF, max 5 MB)</label>
    <input id="cv" name="cv" type="file" accept=".pdf" required data-maxsize="5"
           onchange="showFileName(this)"<?= inv($errors, 'cv') ?>>
    <?= err($errors, 'cv') ?>

    <label for="note">Why are you interested? (optional)</label>
    <textarea id="note" name="note" rows="3" maxlength="500"<?= inv($errors, 'note') ?>><?= old('note') ?></textarea>
    <?= err($errors, 'note') ?>

    <div class="actions"><button type="button" class="btn light" onclick="prevStep()">Back</button>
      <button type="button" class="btn dark" onclick="nextStep()">Next</button></div>
  </div>

  <div class="step" data-step="3">
    <div class="summary-line"><span>Position</span><span><?= e($opportunity->position) ?></span></div>
    <div class="summary-line"><span>Company</span><span><?= e($opportunity->companyName) ?></span></div>
    <div class="summary-line"><span>CV</span><span id="cvName">&mdash;</span></div>
    <label style="font-weight:400;margin-top:16px"<?= inv($errors, 'agree') ?>><input type="checkbox" name="agree" style="width:auto" required
           data-msg="Please confirm before submitting."> I confirm that my information is correct.</label>
    <?= err($errors, 'agree') ?>
    <div class="actions"><button type="button" class="btn light" onclick="prevStep()">Back</button>
      <button class="btn">Submit application</button></div>
  </div>
</form>
<?php if ($errors): ?><script>document.addEventListener("DOMContentLoaded", function () { showStep(2); });</script><?php endif; ?>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
