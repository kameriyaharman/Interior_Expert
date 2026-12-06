<?php
require __DIR__ . '/lib/bootstrap.php';
admin_session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php');
