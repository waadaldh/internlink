<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\UserService;
use InternLink\PL\Api\ValidationException;
use InternLink\PL\Api\ExceptionHandler;
use InternLink\PL\Helpers\Auth;

// Login page for company and admin accounts (not linked in the public navigation).
// The role is read from the database by the Business Layer.
$error = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $user = (new UserService())->login($_POST, ['company', 'admin']);
        Auth::login($user);
        redirect($user->role === 'company' ? 'company.php' : 'admin.php');
    } catch (ValidationException $ex) {
        $errors = $ex->getErrors();
    } catch (Throwable $ex) {
        $error = ExceptionHandler::userMessage($ex);
    }
}

$title = 'Staff Login';
require 'includes/header.php';
?>
<div class="auth card">
  <h1>Staff Login</h1>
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
</div>
<?php require 'includes/footer.php'; ?>
