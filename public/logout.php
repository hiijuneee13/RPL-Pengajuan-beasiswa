<?php
require __DIR__ . '/../src/bootstrap.php';

App\Auth::logout();
redirect('login.php');
