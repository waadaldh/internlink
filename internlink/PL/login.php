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
        // The Business Layer validates the input and checks the password
        $user = (new UserService())->login($_POST, ['student']);
        Auth::login($user);
        redirect('student.php');
    } catch (ValidationException $ex) {
        $errors = $ex->getErrors();
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
    }
}

$title = 'Login';
$active = 'login.php';
require 'includes/header.php';
?>
<div class="auth card">
  <h1>Student Login</h1>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-validate novalidate>
    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="120" required value="<?= old('email') ?>"<?= inv($errors, 'email') ?>>
    <?= err($errors, 'email') ?>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" minlength="8" required<?= inv($errors, 'password') ?>>
    <?= err($errors, 'password') ?>

    <br><button class="btn dark block">Login</button>
  </form>
  <p style="margin-top:14px;font-size:14px">No account? <a href="register.php"><b>Register</b></a></p>
</div>
<?php require 'includes/footer.php'; ?>
