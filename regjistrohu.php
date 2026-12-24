
<?php
require_once __DIR__ . "/config.php";

$gabimi = "";
$suksesi = "";

$emri = "";
$telefoni = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("customer_registration", 5, 3600);
    verify_csrf_or_fail();

    $emri = trim($_POST["emri"] ?? "");
    $telefoni = trim($_POST["telefoni"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        !validate_text($emri, 100) ||
        !validate_phone($telefoni) ||
        !validate_username($username) ||
        !validate_password($password)
    ) {
        $gabimi = "Plotëso fushat dhe përdor fjalëkalim me të paktën 8 karaktere.";
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO klientet
                (emri, telefoni, username, password_hash)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $emri,
                $telefoni,
                $username,
                $hash
            );

            if ($stmt->execute()) {
            $suksesi = "Llogaria u krijua me sukses!";
            security_log("customer_registration_success", ["username" => $username]);
                $emri = "";
                $telefoni = "";
                $username = "";
            }

            $stmt->close();

        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                $gabimi = "Ky emër përdoruesi ekziston. Zgjidh një tjetër.";
            } else {
                $gabimi = "Ndodhi një gabim gjatë regjistrimit. Provo përsëri.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>LOKU | Krijo llogari</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --wine: #702b40;
    --wine-dark: #421b2b;
    --wine-deep: #29131f;
    --rose: #c78391;
    --rose-light: #f0d5d9;
    --champagne: #e5c99d;
    --cream: #fbf5f0;
    --white: #fffdfb;
    --text: #392832;
    --muted: #927f85;
    --line: #eddee0;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    min-height: 100vh;
    padding: 30px 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow-x: hidden;
    color: var(--text);
    font-family: "DM Sans", sans-serif;
    background:
        radial-gradient(ellipse at 10% 10%, #e7c3c74d, transparent 38%),
        radial-gradient(ellipse at 90% 90%, #c7839130, transparent 38%),
        linear-gradient(135deg, #fcf6f2, #f1e3e2);
}

body::before,
body::after {
    content: "";
    position: fixed;
    width: 300px;
    height: 300px;
    border-radius: 50%;
    filter: blur(110px);
    opacity: .23;
    pointer-events: none;
}

body::before {
    background: #a9516b;
    top: -130px;
    left: -100px;
}

body::after {
    background: #d9a6a8;
    bottom: -130px;
    right: -100px;
}

.kuti {
    width: 100%;
    max-width: 490px;
    position: relative;
    z-index: 1;
    padding: 39px 38px;
    border: 1px solid #ffffff;
    border-radius: 25px;
    background: linear-gradient(145deg, #fffdfb, #fbf0ed);
    box-shadow:
        0 25px 70px #57283a18,
        0 0 35px #c7839110;
    animation: hyrja .7s ease;
}

@keyframes hyrja {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.logo {
    display: inline-block;
    color: var(--wine);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 43px;
    font-weight: 700;
    letter-spacing: 5px;
    margin-bottom: 27px;
    text-shadow: 0 3px 15px #702b401c;
}

.logo span {
    color: var(--rose);
}

.ornament {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 22px;
    color: #a66b78;
    font-size: 12px;
    letter-spacing: 2px;
}

.ornament::before,
.ornament::after {
    content: "";
    width: 35px;
    height: 1px;
    background: #d8b5b9;
}

.etiketa {
    display: inline-block;
    padding: 8px 14px;
    margin-bottom: 16px;
    color: var(--wine);
    border: 1px solid #e7c8ce;
    border-radius: 30px;
    background: #f7e8e9;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

h1 {
    margin-bottom: 12px;
    color: var(--wine-dark);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 34px;
    font-weight: 500;
}

h1 span {
    color: var(--rose);
}

.pershkrimi {
    margin-bottom: 25px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
}

label {
    display: block;
    margin-top: 18px;
    margin-bottom: 9px;
    color: #654a55;
    font-size: 12px;
    font-weight: 700;
}

input {
    width: 100%;
    height: 51px;
    padding: 0 15px;
    color: var(--text);
    border: 1px solid #ead9dc;
    border-radius: 11px;
    background: #fffdfb;
    font-size: 13px;
    outline: none;
    transition: .25s;
}

input::placeholder {
    color: #b7a5a9;
}

input:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px #c783911f;
    background: white;
}

.ndihme {
    margin-top: 8px;
    color: #a18e94;
    font-size: 10px;
    line-height: 1.6;
}

.button {
    width: 100%;
    height: 54px;
    margin-top: 25px;
    color: #fff9f5;
    border: 1px solid #8b4359;
    border-radius: 12px;
    background: linear-gradient(110deg, #9d536b, #702b40, #4e2033);
    box-shadow: 0 8px 22px #702b4029, inset 0 1px #ffffff30;
    cursor: pointer;
    font-size: 13px;
    font-weight: 800;
    transition: .3s;
}

.button:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px #702b4038;
    filter: brightness(1.1);
}

.button:active {
    transform: scale(.98);
}

.gabim,
.mire {
    padding: 14px 15px;
    margin-bottom: 19px;
    border-radius: 11px;
    font-size: 12px;
    line-height: 1.7;
}

.gabim {
    color: #913c45;
    border: 1px solid #efc9ce;
    background: #fff0f1;
}

.mire {
    color: #285c35;
    border: 1px solid #c8dfc8;
    background: #edf7ec;
}

.sukses-link {
    display: block;
    padding: 14px;
    color: white;
    border-radius: 10px;
    background: var(--wine);
    text-align: center;
    font-size: 13px;
    font-weight: 700;
    transition: .2s;
}

.sukses-link:hover {
    background: var(--rose);
}

.links {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    margin-top: 27px;
    padding-top: 22px;
    border-top: 1px solid var(--line);
    text-align: center;
}

.links p {
    color: var(--muted);
    font-size: 12px;
}

.links a {
    color: var(--wine);
    font-weight: 700;
    text-decoration: none;
    transition: .2s;
}

.links a:hover {
    color: var(--rose);
}

.kthimi {
    font-size: 12px;
}

.siguria {
    margin-top: 24px;
    color: #a18e94;
    font-size: 10px;
    text-align: center;
    letter-spacing: .3px;
}

@media (max-width: 480px) {
    .kuti {
        padding: 29px 22px;
        border-radius: 20px;
    }

    .logo {
        font-size: 36px;
    }

    h1 {
        font-size: 29px;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>
</head>

<body>

<div class="kuti">

    <div class="logo">LOKU<span>.</span></div>

    <div class="ornament">✧ MIRË SE VJEN ✧</div>

    <div class="etiketa">Bëhu pjesë e LOKU</div>

    <h1>Krijo <span>llogarinë</span></h1>

    <p class="pershkrimi">
        Regjistrohu në LOKU dhe zbulo parukeritë,
        shërbimet dhe mundësitë e rezervimit në qytetin tënd.
    </p>

    <?php if ($gabimi !== ""): ?>
        <div class="gabim">
            <?= htmlspecialchars($gabimi, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <?php if ($suksesi !== ""): ?>

        <div class="mire">
            <?= htmlspecialchars($suksesi, ENT_QUOTES, "UTF-8") ?>
        </div>

        <a class="sukses-link" href="hyr.php">
            Hyr në llogarinë tënde →
        </a>

    <?php else: ?>

        <form method="POST">
        <?= csrf_input() ?>

            <label for="emri">Emri yt</label>

            <input
                type="text"
                id="emri"
                name="emri"
                maxlength="100"
                autocomplete="name"
                placeholder="Si quhesh?"
                value="<?= htmlspecialchars($emri, ENT_QUOTES, "UTF-8") ?>"
                required
            >

            <label for="telefoni">Numri i telefonit</label>

            <input
                type="tel"
                id="telefoni"
                name="telefoni"
                maxlength="30"
                autocomplete="tel"
                placeholder="Numri yt (opsional)"
                value="<?= htmlspecialchars($telefoni, ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="username">Emri i përdoruesit</label>

            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                autocomplete="username"
                placeholder="Zgjidh një emër përdoruesi"
                value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                required
            >

            <label for="password">Fjalëkalimi</label>

            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                placeholder="Të paktën 8 karaktere"
                required
            >

            <div class="ndihme">
                Fjalëkalimi duhet të ketë të paktën 8 karaktere.
            </div>

            <button class="button" type="submit">
                ✧ &nbsp; KRIJO LLOGARINË
            </button>

        </form>

    <?php endif; ?>

    <div class="links">

        <p>
            Ke tashmë një llogari?
            <a href="hyr.php">Hyr këtu</a>
        </p>

        <a class="kthimi" href="index.php">
            ← Kthehu te LOKU
        </a>

    </div>

    <div class="siguria">
        LOKU · Bukuria fillon me një rezervim ✧
    </div>

</div>

</body>
</html>
