<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\UserService;
use InternLink\PL\Api\ValidationException;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

Auth::requireRole('admin');
$userService = new UserService();
$tab = in_array($_GET['tab'] ?? '', ['students', 'companies', 'add'], true) ? $_GET['tab'] : 'students';
$error = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            $role = $userService->deleteAccount($_POST['user_id'] ?? 0);
            Auth::flash('Account deleted.');
            redirect('admin.php?tab=' . ($role === 'company' ? 'companies' : 'students'));
        }
        if ($action === 'add') {
            $type = $userService->addAccount($_POST);
            Auth::flash('Account added.');
            redirect('admin.php?tab=' . ($type === 'company' ? 'companies' : 'students'));
        }
    } catch (ValidationException $ex) {
        $errors = $ex->getErrors();
        $error = $ex->getMessage();
        $tab = 'add';
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
    }
}

$students = $userService->getStudents();
$companies = $userService->getCompanies();
$isStudent = ($_POST['type'] ?? '') === 'student';

$title = 'Users';
$active = 'admin.php';
require 'includes/header.php';

function deleteForm(int $id): string
{
    return '<form method="post" style="display:inline" data-confirm="This account will be removed permanently.">'
         . '<input type="hidden" name="action" value="delete">'
         . '<input type="hidden" name="user_id" value="' . $id . '">'
         . '<button class="btn sm red">Delete</button></form>';
}
?>
<h1>Manage Users</h1>
<br>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<div class="card table-wrap">
  <div class="tabs">
    <button class="<?= $tab === 'students' ? 'on' : '' ?>" onclick="openTab(this,'a1')">Students (<?= count($students) ?>)</button>
    <button class="<?= $tab === 'companies' ? 'on' : '' ?>" onclick="openTab(this,'a2')">Companies (<?= count($companies) ?>)</button>
    <button class="<?= $tab === 'add' ? 'on' : '' ?>" onclick="openTab(this,'a3')">Add account</button>
  </div>

  <div class="tab <?= $tab === 'students' ? 'on' : '' ?>" id="a1">
    <table>
      <tr><th>Name</th><th>Student ID</th><th>Email</th><th>Major</th><th></th></tr>
      <?php foreach ($students as $s): ?>
      <tr><td><?= e($s->name) ?></td><td><?= e($s->studentNumber) ?></td><td><?= e($s->email) ?></td>
          <td><?= e($s->major) ?></td><td><?= deleteForm($s->userId) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="tab <?= $tab === 'companies' ? 'on' : '' ?>" id="a2">
    <table>
      <tr><th>Company</th><th>Email</th><th></th></tr>
      <?php foreach ($companies as $c): ?>
      <tr><td><?= e($c->name) ?></td><td><?= e($c->email) ?></td><td><?= deleteForm($c->userId) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="tab <?= $tab === 'add' ? 'on' : '' ?>" id="a3">
    <form method="post" data-validate novalidate style="max-width:520px">
      <input type="hidden" name="action" value="add">
      <label for="type">Account type</label>
      <select id="type" name="type" required onchange="toggleStudentFields(this.value)"<?= inv($errors, 'type') ?>>
        <option value="">Select</option>
        <option value="student"<?= $isStudent ? ' selected' : '' ?>>Student</option>
        <option value="company"<?= ($_POST['type'] ?? '') === 'company' ? ' selected' : '' ?>>Company</option>
      </select>
      <?= err($errors, 'type') ?>

      <label for="name">Name</label>
      <input id="name" name="name" minlength="3" maxlength="100" required value="<?= old('name') ?>"<?= inv($errors, 'name') ?>>
      <?= err($errors, 'name') ?>

      <label for="email">Email</label>
      <input id="email" name="email" type="email" maxlength="120" required value="<?= old('email') ?>"<?= inv($errors, 'email') ?>>
      <?= err($errors, 'email') ?>

      <div id="studentFields" style="display:<?= $isStudent ? 'block' : 'none' ?>">
        <label for="student_number">Student ID</label>
        <input id="student_number" name="student_number" pattern="[0-9]{9}" required<?= $isStudent ? '' : ' disabled' ?>
               data-msg="Student ID must be exactly 9 digits." value="<?= old('student_number') ?>"<?= inv($errors, 'student_number') ?>>
        <?= err($errors, 'student_number') ?>

        <label for="major">Major</label>
        <select id="major" name="major" required<?= $isStudent ? '' : ' disabled' ?><?= inv($errors, 'major') ?>>
          <option value="">Select</option>
          <?php foreach (UserService::MAJORS as $m): ?>
            <option<?= ($_POST['major'] ?? '') === $m ? ' selected' : '' ?>><?= e($m) ?></option>
          <?php endforeach; ?>
        </select>
        <?= err($errors, 'major') ?>

        <label for="gpa">GPA (out of 5)</label>
        <input id="gpa" name="gpa" type="number" step="0.01" min="0" max="5" required<?= $isStudent ? '' : ' disabled' ?>
               value="<?= old('gpa') ?>"<?= inv($errors, 'gpa') ?>>
        <?= err($errors, 'gpa') ?>
      </div>

      <label for="password">Temporary password</label>
      <input id="password" name="password" type="password" minlength="8" required
             pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" data-msg="Password must be at least 8 characters and include English letters (A-Z) and numbers."<?= inv($errors, 'password') ?>>
      <?= err($errors, 'password') ?>

      <br><button class="btn dark">Save</button>
    </form>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
