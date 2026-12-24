
<?php
require_once __DIR__ . "/config.php";

if (!empty($_SESSION["parukeri_user_id"])) {
    header("Location: parukeri_panel.php");
    exit;
}

$gabimi = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("provider_login", 10, 900);
    verify_csrf_or_fail();

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!validate_username($username) || $password === "" || strlen($password) > 256) {
        $gabimi = "Plotëso emrin e përdoruesit dhe fjalëkalimin.";
    } else {
        $stmt = $conn->prepare(
            "SELECT pu.id, pu.parukeria_id, pu.username,
                    p.emri AS parukeria
             FROM parukeri_users pu
             INNER JOIN parukerite p ON p.id = pu.parukeria_id
             WHERE pu.username = ? AND pu.active = 1
             LIMIT 1"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $rezultati = $stmt->get_result();
        $llogaria = $rezultati->fetch_assoc();

        $stmt->close();

        if ($llogaria) {
            $kontrollo = $conn->prepare(
                "SELECT password_hash
                 FROM parukeri_users
                 WHERE id = ?"
            );

            $kontrollo->bind_param("i", $llogaria["id"]);
            $kontrollo->execute();

            $teDhena = $kontrollo->get_result()->fetch_assoc();

            $kontrollo->close();
        } else {
            $teDhena = null;
        }

        if (
            $llogaria &&
            $teDhena &&
            password_verify($password, $teDhena["password_hash"])
        ) {
            session_regenerate_id(true);

            $_SESSION["parukeri_user_id"] = (int)$llogaria["id"];
            $_SESSION["parukeria_id"] = (int)$llogaria["parukeria_id"];
            $_SESSION["parukeria_emri"] = $llogaria["parukeria"];
            security_log("provider_login_success", ["user_id" => (int) $llogaria["id"]]);

            header("Location: parukeri_panel.php");
            exit;
        }

        $gabimi = "Emri i përdoruesit ose fjalëkalimi nuk është i saktë.";
        security_log("provider_login_failed", ["username" => $username]);
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>LOKU — Hyrja e parukerisë</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --bordo: #481b2b;
    --bordo-dark: #28111c;
    --roze: #c98791;
    --roze-light: #e8b9b8;
    --ari: #d8b77c;
    --krem: #fff8f1;
    --tekst: #3d2630;
    --muted: #8b747a;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    font-family: "DM Sans", sans-serif;
    background:
        radial-gradient(circle at 12% 15%, #d9a4a34a, transparent 30%),
        radial-gradient(circle at 90% 85%, #a75d7040, transparent 32%),
        linear-gradient(135deg, #fff8f1, #f4e4df 55%, #ead5d2);
    color: var(--tekst);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px 16px;
    overflow-x: hidden;
    position: relative;
}

body::before,
body::after {
    content: "";
    position: fixed;
    border-radius: 50%;
    pointer-events: none;
    filter: blur(2px);
}

body::before {
    width: 280px;
    height: 280px;
    border: 1px solid #c9879140;
    top: -130px;
    right: -90px;
}

body::after {
    width: 220px;
    height: 220px;
    border: 1px solid #d8b77c70;
    bottom: -110px;
    left: -80px;
}

.kuti {
    width: 100%;
    max-width: 470px;
    background: rgba(255, 250, 246, .93);
    border: 1px solid #ffffffc9;
    border-radius: 28px;
    padding: 43px 40px 35px;
    position: relative;
    z-index: 1;
    box-shadow:
        0 25px 70px #481b2b20,
        0 5px 20px #481b2b0d,
        inset 0 1px 0 #ffffff;
    animation: shfaq 0.8s ease both;
    overflow: hidden;
}

.kuti::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, var(--bordo), var(--roze), var(--ari));
}

@keyframes shfaq {
    from {
        opacity: 0;
        transform: translateY(25px) scale(.98);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.logo {
    display: inline-block;
    font-size: 38px;
    font-weight: 800;
    letter-spacing: 6px;
    color: var(--bordo);
    margin-bottom: 29px;
}

.logo span {
    color: var(--roze);
}

.dekor {
    width: 48px;
    height: 2px;
    background: var(--ari);
    margin-bottom: 23px;
}

.etiketa {
    display: inline-block;
    color: var(--bordo);
    background: #f0d9d8;
    border: 1px solid #dfb7b6;
    padding: 8px 14px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.6px;
    margin-bottom: 18px;
}

h1 {
    font-family: "Playfair Display", serif;
    font-size: 36px;
    line-height: 1.25;
    color: var(--bordo);
    margin-bottom: 13px;
}

h1 span {
    color: #bd7c87;
    font-style: italic;
}

.pershkrimi {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 28px;
}

.grupi {
    margin-bottom: 20px;
}

label {
    display: block;
    color: var(--bordo);
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 9px;
}

input {
    width: 100%;
    height: 54px;
    padding: 0 16px;
    background: #fffdfb;
    border: 1px solid #e7d4d0;
    border-radius: 13px;
    color: var(--tekst);
    font-family: inherit;
    font-size: 14px;
    outline: none;
    transition: .3s;
}

input::placeholder {
    color: #b49fa0;
}

input:focus {
    border-color: var(--roze);
    box-shadow: 0 0 0 4px #c987911c;
    background: white;
}

button {
    width: 100%;
    height: 56px;
    border: none;
    border-radius: 13px;
    padding: 0 16px;
    margin-top: 9px;
    background: linear-gradient(110deg, #481b2b, #713449 65%, #a76577);
    color: var(--krem);
    font-family: inherit;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: .5px;
    cursor: pointer;
    box-shadow: 0 9px 24px #481b2b30;
    transition: .3s ease;
}

button:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px #481b2b40;
    filter: brightness(1.12);
}

button:active {
    transform: scale(.98);
}

.gabim {
    background: #fbe6e6;
    border: 1px solid #edc1c4;
    color: #8e3446;
    padding: 14px 15px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 22px;
}

.kthim {
    text-align: center;
    margin-top: 28px;
    padding-top: 23px;
    border-top: 1px solid #eadbd6;
}

.kthim a {
    color: #9b5868;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
}

.kthim a:hover {
    color: var(--bordo);
}

.poshte {
    text-align: center;
    color: #a58d8e;
    font-size: 11px;
    margin-top: 26px;
    letter-spacing: .4px;
}

@media(max-width: 480px) {
    body {
        padding: 16px;
    }

    .kuti {
        padding: 34px 23px 29px;
        border-radius: 22px;
    }

    h1 {
        font-size: 31px;
    }

    .logo {
        font-size: 33px;
    }
}
</style>
</head>

<body>

<div class="kuti">

    <div class="logo">LOKU<span>.</span></div>

    <div class="dekor"></div>

    <div class="etiketa">HAPËSIRA E BIZNESIT TËND</div>

    <h1>Mirë se u <span>riktheve!</span></h1>

    <p class="pershkrimi">
        Menaxho parukerinë tënde nga një vend i vetëm.
        Kontrollo rezervimet, shërbimet dhe orarin e punës me lehtësi.
    </p>

    <?php if ($gabimi !== ""): ?>
        <div class="gabim">
            <?= htmlspecialchars($gabimi, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <?= csrf_input() ?>

        <div class="grupi">
            <label for="username">Emri i përdoruesit</label>

            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                placeholder="Shkruaj emrin e përdoruesit"
                value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                autocomplete="username"
                required
            >
        </div>

        <div class="grupi">
            <label for="password">Fjalëkalimi</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Shkruaj fjalëkalimin"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit">
            HYR NË PANEL →
        </button>

    </form>

    <div class="kthim">
        <a href="index.php">← Kthehu te faqja kryesore</a>
    </div>

    <div class="poshte">
        © <?= date("Y") ?> LOKU. Të gjitha të drejtat e rezervuara.
    </div>

</div>

</body>
</html>
