<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin_login.php", true, 303);
    exit;
}

verify_csrf_or_fail();
security_log("admin_logout", ["admin_id" => $_SESSION["admin_id"] ?? null]);

$_SESSION = [];
session_destroy();

header("Location: admin_login.php");
exit;
