<?php
require_once "config/config.php";
require_once "includes/functions.php";

if (current_user()) {
    audit($pdo, "LOGOUT", "User logged out");
}

$_SESSION = [];
session_destroy();

header("Location: login.php");
exit();
