
<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php", true, 303);
    exit;
}

verify_csrf_or_fail();
security_log("customer_logout", ["user_id" => $_SESSION["klient_id"] ?? null]);

unset($_SESSION["klient_id"], $_SESSION["klient_emri"]);

session_regenerate_id(true);

header("Location: index.php");
exit;
?>
