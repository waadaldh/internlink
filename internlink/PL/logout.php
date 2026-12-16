<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Helpers\Auth;

Auth::logout();
redirect('index.php');
