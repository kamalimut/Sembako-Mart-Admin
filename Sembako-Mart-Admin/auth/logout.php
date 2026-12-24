<?php require_once __DIR__.'/../config/database.php';

$_SESSION=[];
 session_destroy();
 header('Location: '.BASE_URL.(STAF?'/auth/login_admin.php':'/auth/login.php'));

