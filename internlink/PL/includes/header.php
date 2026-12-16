<?php
use InternLink\PL\Helpers\Auth;

// Navigation links for each role
$navs = [
    'guest'   => ['index.php' => 'Home', 'login.php' => 'Login', 'register.php' => 'Register'],
    'student' => ['student.php' => 'Internships', 'logout.php' => 'Logout'],
    'company' => ['company.php' => 'Dashboard', 'logout.php' => 'Logout'],
    'admin'   => ['admin.php' => 'Users', 'logout.php' => 'Logout'],
];
$labels = ['student' => 'Student', 'company' => 'Company', 'admin' => 'Admin'];
$role = Auth::role() ?? 'guest';
$active = $active ?? '';
$flash = Auth::takeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'InternLink') ?> | InternLink</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header><nav class="nav">
  <a href="index.php" class="logo">Intern<span>Link</span></a>
  <ul>
  <?php foreach ($navs[$role] as $href => $text): ?>
    <li><a href="<?= $href ?>"<?= $href === $active ? ' class="active"' : '' ?>><?= $text ?></a></li>
  <?php endforeach; ?>
  </ul>
  <?php if (isset($labels[$role])): ?><span class="role"><?= $labels[$role] ?></span><?php endif; ?>
</nav></header>
<main>
<?php if ($flash): ?>
  <div class="alert <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
<?php endif; ?>
