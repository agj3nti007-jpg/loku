
<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: parukeri_hyr.php", true, 303);
    exit;
}

verify_csrf_or_fail();
security_log("provider_logout", ["user_id" => $_SESSION["parukeri_user_id"] ?? null]);

unset(
    $_SESSION["parukeri_user_id"],
    $_SESSION["parukeria_id"],
    $_SESSION["parukeria_emri"]
);

session_regenerate_id(true);

header("Location: parukeri_hyr.php");
exit;
?>
