
<?php
require_once __DIR__ . "/config.php";

$gabimi = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("customer_login", 10, 900);
    verify_csrf_or_fail();

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (!validate_username($username) || $password === "" || strlen($password) > 256) {
        $gabimi = "Plotëso emrin e përdoruesit dhe fjalëkalimin.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, emri, password_hash
             FROM klientet
             WHERE username = ?
             LIMIT 1"
        );

        if (!$stmt) {
            $gabimi = "Gabim gjatë kontrollit të llogarisë.";
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();

            $rezultati = $stmt->get_result();
            $klienti = $rezultati->fetch_assoc();

            $stmt->close();

            if (
                $klienti &&
                password_verify($password, $klienti["password_hash"])
            ) {
                session_regenerate_id(true);

                $_SESSION["klient_id"] = (int)$klienti["id"];
                $_SESSION["klient_emri"] = $klienti["emri"];
                security_log("customer_login_success", ["user_id" => (int) $klienti["id"]]);

                header("Location: index.php");
                exit;
            }

            $gabimi = "Emri i përdoruesit ose fjalëkalimi nuk është i saktë.";
            security_log("customer_login_failed", ["username" => $username]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>LOKU — Hyr në llogari</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --bordo: #481b2b;
    --roze: #c98791;
    --ari: #d8b77c;
    --krem: #fff8f1;
    --tekst: #3d2630;
    --muted: #8b747a;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    min-height: 100vh;
    padding: 25px 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: "DM Sans", sans-serif;
    color: var(--tekst);
    background:
        radial-gradient(circle at 12% 15%, #d9a4a34a, transparent 30%),
        radial-gradient(circle at 90% 85%, #a75d7040, transparent 32%),
        linear-gradient(135deg, #fff8f1, #f4e4df 55%, #ead5d2);
}

.kuti {
    width: 100%;
    max-width: 470px;
    position: relative;
    padding: 43px 40px 35px;
    border: 1px solid #ffffffc9;
    border-radius: 28px;
    background: rgba(255, 250, 246, .94);
    box-shadow: 0 25px 70px #481b2b20;
    animation: shfaqja .8s ease both;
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

@keyframes shfaqja {
    from {
        opacity: 0;
        transform: translateY(25px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.logo {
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
    padding: 8px 14px;
    border-radius: 30px;
    color: var(--bordo);
    background: #f0d9d8;
    border: 1px solid #dfb7b6;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.8px;
    margin-bottom: 18px;
}

h1 {
    font-family: "Playfair Display", serif;
    font-size: 38px;
    line-height: 1.2;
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
    margin-bottom: 27px;
}

label {
    display: block;
    color: var(--bordo);
    font-size: 13px;
    font-weight: 700;
    margin: 20px 0 9px;
}

input {
    width: 100%;
    height: 54px;
    padding: 0 16px;
    border: 1px solid #e7d4d0;
    border-radius: 13px;
    background: #fffdfb;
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
}

.button {
    width: 100%;
    height: 56px;
    margin-top: 29px;
    border: none;
    border-radius: 13px;
    color: var(--krem);
    font-family: inherit;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    background: linear-gradient(110deg, #481b2b, #713449 65%, #a76577);
    box-shadow: 0 9px 24px #481b2b30;
    transition: .3s ease;
}

.button:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px #481b2b40;
}

.gabim {
    padding: 14px 15px;
    border-radius: 12px;
    margin-bottom: 20px;
    color: #8e3446;
    background: #fbe6e6;
    border: 1px solid #edc1c4;
    font-size: 13px;
    line-height: 1.6;
}

.links {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 17px;
    margin-top: 29px;
    padding-top: 23px;
    border-top: 1px solid #eadbd6;
    text-align: center;
}

.links p {
    color: var(--muted);
    font-size: 13px;
}

.links a {
    color: #9b5868;
    font-weight: 800;
    text-decoration: none;
}

.links a:hover {
    color: var(--bordo);
}

.kthim {
    font-size: 13px;
}

.siguria {
    margin-top: 26px;
    color: #a58d8e;
    font-size: 11px;
    text-align: center;
}

@media (max-width: 480px) {
    .kuti {
        padding: 34px 23px 29px;
        border-radius: 22px;
    }

    .logo {
        font-size: 33px;
    }

    h1 {
        font-size: 32px;
    }
}
</style>
</head>

<body>

<div class="kuti">

    <div class="logo">LOKU<span>.</span></div>

    <div class="dekor"></div>

    <div class="etiketa">MIRË SE U KTHEVE</div>

    <h1>Hyr në <span>llogari</span></h1>

    <p class="pershkrimi">
        Bukuria jote. Stili yt. Zgjedhja jote.
        Hyr në LOKU dhe gjej shërbimet që të përshtaten.
    </p>

    <?php if ($gabimi !== ""): ?>
        <div class="gabim">
            <?= htmlspecialchars($gabimi, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="hyr.php">
        <?= csrf_input() ?>

        <label for="username">Emri i përdoruesit</label>

        <input
            type="text"
            id="username"
            name="username"
            maxlength="50"
            autocomplete="username"
            placeholder="Shkruaj emrin e përdoruesit"
            value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
            required
        >

        <label for="password">Fjalëkalimi</label>

        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            placeholder="Shkruaj fjalëkalimin"
            required
        >

        <button class="button" type="submit">
            HYR NË LOKU →
        </button>

    </form>

    <div class="links">

        <p>
            Nuk ke llogari?
            <a href="regjistrohu.php">Regjistrohu këtu</a>
        </p>

        <a class="kthim" href="index.php">
            ← Kthehu te faqja kryesore
        </a>

    </div>

    <div class="siguria">
        LOKU — Bukuria fillon me një rezervim.
    </div>

</div>

</body>
</html>
