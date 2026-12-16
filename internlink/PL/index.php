<?php
require_once 'includes/bootstrap.php';
$title = 'Home';
$active = 'index.php';
require 'includes/header.php';
?>
<section class="hero">
  <div>
    <h1>Welcome to InternLink</h1>
    <p>Find internship opportunities, apply online and follow your application status in one place.</p>
    <br><a href="login.php" class="btn">Login</a> <a href="register.php" class="btn light">Register</a>
  </div>
</section>
<h2 style="margin-top:30px">How it works</h2>
<div class="steps-strip">
  <div class="step-box"><b>1</b>Company posts an internship</div>
  <div class="step-box"><b>2</b>Student applies with CV</div>
  <div class="step-box"><b>3</b>Company reviews the application</div>
  <div class="step-box"><b>4</b>Student sees the decision</div>
</div>
<?php require 'includes/footer.php'; ?>
