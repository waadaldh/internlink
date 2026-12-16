<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\UserService;
use InternLink\PL\Api\ValidationException;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

$error = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Server-side validation, unique e-mail / student ID and saving are done by the Business Layer
        (new UserService())->registerStudent($_POST);
        Auth::flash('Account created successfully. Please log in.');
        redirect('login.php');
    } catch (ValidationException $ex) {
        $errors = $ex->getErrors();
        $error = $ex->getMessage();
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
    }
}

$title = 'Register';
$active = 'register.php';
require 'includes/header.php';
?>
<div class="auth card">
  <h1>Register</h1>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-validate novalidate>
    <label for="name">Full name</label>
    <input id="name" name="name" minlength="3" maxlength="100" required
           pattern="[A-Za-z؀-ۿ ]+" data-msg="Name must contain letters only (at least 3)."
           value="<?= old('name') ?>"<?= inv($errors, 'name') ?>>
    <?= err($errors, 'name') ?>

    <label for="student_number">Student ID</label>
    <input id="student_number" name="student_number" required pattern="[0-9]{9}"
           data-msg="Student ID must be exactly 9 digits." value="<?= old('student_number') ?>"<?= inv($errors, 'student_number') ?>>
    <?= err($errors, 'student_number') ?>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="120" required value="<?= old('email') ?>"<?= inv($errors, 'email') ?>>
    <?= err($errors, 'email') ?>

    <label for="major">Major</label>
    <select id="major" name="major" required<?= inv($errors, 'major') ?>>
      <option value="">Select</option>
      <?php foreach (UserService::MAJORS as $m): ?>
        <option<?= ($_POST['major'] ?? '') === $m ? ' selected' : '' ?>><?= e($m) ?></option>
      <?php endforeach; ?>
    </select>
    <?= err($errors, 'major') ?>

    <label for="gpa">GPA (out of 5)</label>
    <input id="gpa" name="gpa" type="number" step="0.01" min="0" max="5" required value="<?= old('gpa') ?>"<?= inv($errors, 'gpa') ?>>
    <?= err($errors, 'gpa') ?>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" minlength="8" required
           pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" data-msg="Password must be at least 8 characters and include English letters (A-Z) and numbers."<?= inv($errors, 'password') ?>>
    <?= err($errors, 'password') ?>

    <label for="confirm">Confirm password</label>
    <input id="confirm" name="confirm" type="password" required data-match="password"
           data-msg="Passwords do not match."<?= inv($errors, 'confirm') ?>>
    <?= err($errors, 'confirm') ?>

    <br><button class="btn dark block">Register</button>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
