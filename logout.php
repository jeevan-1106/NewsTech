<?php
require 'db.php';
$_SESSION = [];
session_destroy();
session_start();
set_flash('Logged out.');
header('Location: login.php');
exit;
