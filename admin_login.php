<?php
require_once __DIR__ . "/config.php";

if (!empty($_SESSION["admin_id"])) {
    header("Location: admin.php", true, 303);
    exit;
}

$gabimi = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("admin_login", 8, 900);
    verify_csrf_or_fail();

    $username = trim((string) ($_POST["username"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");

    if (!validate_username($username) || $password === "" || strlen($password) > 256) {
        $gabimi = "Emri i përdoruesit ose fjalëkalimi nuk është i saktë.";
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT id, username, password_hash
                 FROM admin_users
                 WHERE username = ? AND active = 1
                 LIMIT 1"
            );
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($admin && password_verify($password, (string) $admin["password_hash"])) {
                session_regenerate_id(true);
                $_SESSION["admin_id"] = (int) $admin["id"];
                $_SESSION["admin_username"] = (string) $admin["username"];
                security_log("admin_login_success", ["admin_id" => (int) $admin["id"]]);
                header("Location: admin.php", true, 303);
                exit;
            }
        } catch (Throwable $exception) {
            security_log("admin_login_error", ["error" => $exception->getMessage()]);
        }

        security_log("admin_login_failed", ["username" => $username]);
        $gabimi = "Emri i përdoruesit ose fjalëkalimi nuk është i saktë.";
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LOKU — Hyrja e administratorit</title>
    <style>
        body { font-family: sans-serif; max-width: 28rem; margin: 5rem auto; padding: 1rem; }
        label, input, button { display: block; width: 100%; margin: .6rem 0; }
        input, button { box-sizing: border-box; padding: .7rem; }
        .error { color: #9b1c31; }
    </style>
</head>
<body>
    <h1>Hyrja e administratorit</h1>
    <?php if ($gabimi !== ""): ?><p class="error"><?= e($gabimi) ?></p><?php endif; ?>
    <form method="post" action="admin_login.php" autocomplete="on">
        <?= csrf_input() ?>
        <label for="username">Emri i përdoruesit</label>
        <input id="username" name="username" maxlength="50" autocomplete="username" value="<?= e($username) ?>" required>
        <label for="password">Fjalëkalimi</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        <button type="submit">Hyr</button>
    </form>
</body>
</html>
