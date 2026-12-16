<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\OpportunityService;
use InternLink\PL\Api\ApplicationService;
use InternLink\PL\Api\ValidationException;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

Auth::requireRole('company');
$companyId = Auth::userId();
$opportunityService = new OpportunityService();

$tab = in_array($_GET['tab'] ?? '', ['apps', 'opps', 'new'], true) ? $_GET['tab'] : 'apps';
$error = '';
$errors = [];          // errors of the "New Opportunity" form
$editErrors = [];      // errors of the "Edit" dialog
$action = $_POST['action'] ?? '';
$addOld = $action === 'add' ? $_POST : [];       // values to refill each form
$editOld = $action === 'update' ? $_POST : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($action === 'add') {                                   // CREATE
            $opportunityService->create($companyId, $_POST);
            Auth::flash('Opportunity published.');
        } elseif ($action === 'update') {                          // UPDATE
            $opportunityService->update($companyId, $_POST['id'] ?? 0, $_POST);
            Auth::flash('Opportunity updated.');
        } elseif ($action === 'delete') {                          // DELETE
            $opportunityService->delete($companyId, $_POST['id'] ?? 0);
            Auth::flash('Opportunity deleted.');
        }
        redirect('company.php?tab=opps');
    } catch (ValidationException $ex) {
        if ($action === 'update') {
            $editErrors = $ex->getErrors();
            $tab = 'opps';
        } else {
            $errors = $ex->getErrors();
            $tab = 'new';
        }
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
        $tab = 'opps';
    }
}

$applications = (new ApplicationService())->getForCompany($companyId);   // READ
$opportunities = $opportunityService->getForCompany($companyId);          // READ

$title = 'Company Dashboard';
$active = 'company.php';
require 'includes/header.php';
?>
<h1>Company Dashboard</h1>
<p class="sub"><?= e($_SESSION['name']) ?></p>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="card table-wrap">
  <div class="tabs">
    <button class="<?= $tab === 'apps' ? 'on' : '' ?>" onclick="openTab(this,'c1')">Applications</button>
    <button class="<?= $tab === 'opps' ? 'on' : '' ?>" onclick="openTab(this,'c2')">My Opportunities</button>
    <button class="<?= $tab === 'new' ? 'on' : '' ?>" onclick="openTab(this,'c3')">New Opportunity</button>
  </div>

  <div class="tab <?= $tab === 'apps' ? 'on' : '' ?>" id="c1">
    <table>
      <tr><th>Student</th><th>Position</th><th>Applied on</th><th>Status</th><th></th></tr>
      <?php foreach ($applications as $a): ?>
      <tr>
        <td><?= e($a->studentName) ?></td>
        <td><?= e($a->position) ?></td>
        <td><?= fmtDate($a->appliedAt) ?></td>
        <td><span class="badge <?= statusClass($a->status) ?>"><?= e($a->status) ?></span></td>
        <td><a href="review.php?id=<?= $a->applicationId ?>" class="btn sm dark">
              <?= in_array($a->status, ['Accepted', 'Rejected'], true) ? 'View' : 'Review' ?></a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$applications): ?><tr><td colspan="5">No applications yet.</td></tr><?php endif; ?>
    </table>
  </div>

  <div class="tab <?= $tab === 'opps' ? 'on' : '' ?>" id="c2">
    <table>
      <tr><th>Position</th><th>City</th><th>Min GPA</th><th>Deadline</th><th>Applications</th><th></th></tr>
      <?php foreach ($opportunities as $o): ?>
      <tr>
        <td><?= e($o->position) ?></td>
        <td><?= e($o->city) ?></td>
        <td><?= number_format($o->minGpa, 2) ?></td>
        <td><?= fmtDate($o->deadline) ?></td>
        <td><?= $o->applicationsCount ?></td>
        <td>
          <button type="button" class="btn sm light" onclick="openEdit(this)"
                  data-id="<?= $o->opportunityId ?>" data-position="<?= e($o->position) ?>" data-city="<?= e($o->city) ?>"
                  data-gpa="<?= number_format($o->minGpa, 2) ?>" data-deadline="<?= e($o->deadline) ?>">Edit</button>
          <form method="post" style="display:inline" data-confirm="This opportunity will be deleted.">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $o->opportunityId ?>">
            <button class="btn sm red">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$opportunities): ?><tr><td colspan="6">No opportunities yet.</td></tr><?php endif; ?>
    </table>
  </div>

  <div class="tab <?= $tab === 'new' ? 'on' : '' ?>" id="c3">
    <form method="post" data-validate novalidate style="max-width:560px">
      <input type="hidden" name="action" value="add">
      <label for="position">Position</label>
      <input id="position" name="position" minlength="3" maxlength="100" required value="<?= old('position', $addOld) ?>"<?= inv($errors, 'position') ?>>
      <?= err($errors, 'position') ?>

      <label for="city">City</label>
      <input id="city" name="city" minlength="2" maxlength="60" required
             pattern="[A-Za-z؀-ۿ ]+" data-msg="City must contain letters only." value="<?= old('city', $addOld) ?>"<?= inv($errors, 'city') ?>>
      <?= err($errors, 'city') ?>

      <label for="min_gpa">Minimum GPA (out of 5)</label>
      <input id="min_gpa" name="min_gpa" type="number" step="0.01" min="0" max="5" required value="<?= old('min_gpa', $addOld) ?>"<?= inv($errors, 'min_gpa') ?>>
      <?= err($errors, 'min_gpa') ?>

      <label for="deadline">Deadline</label>
      <input id="deadline" name="deadline" type="date" required data-future
             data-msg="Deadline must be today or a future date." value="<?= old('deadline', $addOld) ?>"<?= inv($errors, 'deadline') ?>>
      <?= err($errors, 'deadline') ?>

      <br><button class="btn dark">Publish</button>
    </form>
  </div>
</div>

<!-- Edit opportunity dialog (UPDATE) -->
<div class="modal-bg<?= $editErrors ? ' show' : '' ?>" id="editModal"><div class="modal">
  <h2>Edit opportunity</h2>
  <form method="post" data-validate novalidate>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" id="editId" value="<?= old('id', $editOld) ?>">
    <label for="editPosition">Position</label>
    <input id="editPosition" name="position" minlength="3" maxlength="100" required value="<?= old('position', $editOld) ?>"<?= inv($editErrors, 'position') ?>>
    <?= err($editErrors, 'position') ?>
    <label for="editCity">City</label>
    <input id="editCity" name="city" minlength="2" maxlength="60" required pattern="[A-Za-z؀-ۿ ]+"
           data-msg="City must contain letters only." value="<?= old('city', $editOld) ?>"<?= inv($editErrors, 'city') ?>>
    <?= err($editErrors, 'city') ?>
    <label for="editGpa">Minimum GPA</label>
    <input id="editGpa" name="min_gpa" type="number" step="0.01" min="0" max="5" required value="<?= old('min_gpa', $editOld) ?>"<?= inv($editErrors, 'min_gpa') ?>>
    <?= err($editErrors, 'min_gpa') ?>
    <label for="editDeadline">Deadline (can only be extended)</label>
    <input id="editDeadline" name="deadline" type="date" required data-future
           data-msg="Choose today or a future date." value="<?= old('deadline', $editOld) ?>"<?= inv($editErrors, 'deadline') ?>>
    <?= err($editErrors, 'deadline') ?>
    <br><div class="btns"><button type="button" class="btn light" onclick="closeEdit()">Cancel</button>
    <button class="btn dark">Save</button></div>
  </form>
</div></div>
<?php require 'includes/footer.php'; ?>
