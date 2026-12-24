
<?php
require_once __DIR__ . "/config.php";

$gabimi = "";
$suksesi = "";

csrf_token();

$emri = "";
$qyteti = "";
$adresa = "";
$telefoni = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("provider_registration", 5, 3600);
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $gabimi = "Kërkesa nuk është e vlefshme. Rifresko faqen.";
    } else {
        $emri = trim($_POST["emri"] ?? "");
        $qyteti = trim($_POST["qyteti"] ?? "");
        $adresa = trim($_POST["adresa"] ?? "");
        $telefoni = trim($_POST["telefoni"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if (
            !validate_text($emri, 120) ||
            !validate_text($qyteti, 80) ||
            !validate_text($adresa, 200) ||
            !validate_phone($telefoni) ||
            !validate_username($username) ||
            !validate_password($password)
        ) {
            $gabimi = "Kontrollo fushat. Fjalëkalimi duhet të ketë të paktën 12 karaktere.";
        } else {
            try {
                $conn->begin_transaction();

                $stmt = $conn->prepare(
                    "INSERT INTO parukerite (emri, qyteti, adresa, telefoni)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssss",
                    $emri,
                    $qyteti,
                    $adresa,
                    $telefoni
                );

                $stmt->execute();

                $parukeria_id = $conn->insert_id;
                $stmt->close();

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO parukeri_users
                     (parukeria_id, username, password_hash)
                     VALUES (?, ?, ?)"
                );

                $stmt->bind_param(
                    "iss",
                    $parukeria_id,
                    $username,
                    $hash
                );

                $stmt->execute();
                $stmt->close();

                $conn->commit();

                $suksesi = "Regjistrimi u krye me sukses! Tani mund të hysh në llogarinë tënde.";
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                $emri = "";
                $qyteti = "";
                $adresa = "";
                $telefoni = "";
                $username = "";

            } catch (Throwable $e) {
                $conn->rollback();

                if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062) {
                    $gabimi = "Ky emër përdoruesi është përdorur. Zgjidh një tjetër.";
                } else {
                    $gabimi = "Regjistrimi nuk u krye. Kontrollo të dhënat dhe provo përsëri.";
                }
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
<title>LOKU — Regjistro parukerinë</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --wine: #54283b;
    --wine-dark: #321a29;
    --rose: #bd8294;
    --rose-light: #f3e2e7;
    --champagne: #d8bd9a;
    --cream: #fbf7f4;
    --white: #fff;
    --text: #34252d;
    --muted: #93858a;
    --border: #eee2e5;
    --green: #397c60;
    --red: #b94e5c;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    min-height: 100vh;
    padding: 35px 18px;
    font-family: 'DM Sans', sans-serif;
    color: var(--text);
    background:
        radial-gradient(circle at 10% 10%, #ead2dc 0, transparent 32%),
        radial-gradient(circle at 90% 90%, #e9d9c9 0, transparent 32%),
        var(--cream);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow-x: hidden;
}

body::before,
body::after {
    content: "";
    position: fixed;
    width: 280px;
    height: 280px;
    border-radius: 50%;
    filter: blur(100px);
    opacity: .23;
    pointer-events: none;
}

body::before {
    background: var(--rose);
    top: -120px;
    left: -100px;
}

body::after {
    background: var(--champagne);
    bottom: -130px;
    right: -100px;
}

.kuti {
    width: 100%;
    max-width: 650px;
    position: relative;
    z-index: 1;
    padding: 42px;
    border: 1px solid #ffffff;
    border-radius: 25px;
    background: rgba(255,255,255,.91);
    box-shadow:
        0 25px 80px #54283b12,
        0 0 45px #bd829410;
    animation: hyrja .7s ease;
    backdrop-filter: blur(12px);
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
    font-family: 'Playfair Display', serif;
    font-size: 37px;
    font-weight: 700;
    letter-spacing: 5px;
    margin-bottom: 26px;
    color: var(--wine);
}

.logo span {
    color: var(--rose);
}

.ornament {
    color: var(--champagne);
    font-size: 18px;
    margin-left: 8px;
}

.etiketa {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 30px;
    color: var(--wine);
    background: var(--rose-light);
    border: 1px solid #e9cbd5;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 16px;
}

h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(28px, 5vw, 38px);
    line-height: 1.2;
    margin-bottom: 12px;
    color: var(--wine-dark);
    font-weight: 600;
}

h1 span {
    color: var(--rose);
}

.pershkrimi {
    color: var(--muted);
    line-height: 1.8;
    font-size: 13px;
    margin-bottom: 27px;
    max-width: 510px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.fusha {
    min-width: 0;
}

.fusha.gjere {
    grid-column: 1 / -1;
}

label {
    display: block;
    color: var(--wine-dark);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 9px;
}

input {
    width: 100%;
    height: 49px;
    padding: 0 15px;
    border: 1px solid #eadde1;
    border-radius: 11px;
    background: #fdfafb;
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
    outline: none;
    transition: .25s;
}

input::placeholder {
    color: #b2a5aa;
}

input:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 4px #bd82941c;
    background: white;
}

.button {
    width: 100%;
    min-height: 54px;
    margin-top: 25px;
    border: none;
    border-radius: 12px;
    color: white;
    font-family: inherit;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    background: linear-gradient(110deg, #54283b, #8c536a, #bd8294);
    box-shadow: 0 8px 25px #75475a25;
    transition: .3s;
}

.button:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px #75475a40;
    filter: brightness(1.08);
}

.button:active {
    transform: scale(.98);
}

.gabim,
.mire {
    padding: 14px 16px;
    border-radius: 11px;
    margin-bottom: 20px;
    font-size: 12px;
    line-height: 1.7;
}

.gabim {
    color: #a33e50;
    background: #fff0f1;
    border: 1px solid #f1d1d5;
}

.mire {
    color: #28734d;
    background: #eaf5ee;
    border: 1px solid #cfe8d7;
}

.links {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}

.links a,
.sukses-link {
    color: var(--wine);
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    transition: .2s;
}

.links a:hover,
.sukses-link:hover {
    color: var(--rose);
}

.sukses-link {
    display: inline-block;
    margin-top: 3px;
    font-size: 13px;
}

.siguria {
    margin-top: 19px;
    color: #ad9fa5;
    font-size: 10px;
    text-align: center;
    letter-spacing: .5px;
}

@media (max-width: 520px) {
    body {
        padding: 18px 12px;
    }

    .kuti {
        padding: 27px 20px;
        border-radius: 19px;
    }

    .form-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .fushe.gjere {
        grid-column: auto;
    }

    .logo {
        font-size: 32px;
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

    <div class="logo">LOKU<span>.</span><span class="ornament">✧</span></div>

    <div class="etiketa">Bashkohu me LOKU</div>

    <h1>Regjistro <span>parukerinë</span></h1>

    <p class="pershkrimi">
        Krijo llogarinë e biznesit tënd dhe bëhu pjesë e LOKU,
        platformës ku klientet zbulojnë parukeritë dhe rezervojnë
        shërbimet e tyre të preferuara.
    </p>

    <?php if ($gabimi !== ""): ?>
        <div class="gabim">
            <?= htmlspecialchars($gabimi, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <?php if ($suksesi !== ""): ?>

        <div class="mire">
            ✓ &nbsp; <?= htmlspecialchars($suksesi, ENT_QUOTES, "UTF-8") ?>
        </div>

        <a class="sukses-link" href="parukeri_hyr.php">
            Hyr në llogarinë e parukerisë →
        </a>

    <?php else: ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="form-grid">

                <div class="fushe gjere">
                    <label for="emri">Emri i parukerisë</label>
                    <input
                        id="emri"
                        name="emri"
                        maxlength="150"
                        placeholder="P.sh. Beauty Studio"
                        value="<?= htmlspecialchars($emri, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >
                </div>

                <div class="fushe">
                    <label for="qyteti">Qyteti</label>
                    <input
                        id="qyteti"
                        name="qyteti"
                        maxlength="100"
                        placeholder="P.sh. Fier"
                        value="<?= htmlspecialchars($qyteti, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >
                </div>

                <div class="fushe">
                    <label for="telefoni">Telefoni</label>
                    <input
                        id="telefoni"
                        name="telefoni"
                        type="tel"
                        maxlength="30"
                        placeholder="Numri i kontaktit"
                        value="<?= htmlspecialchars($telefoni, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >
                </div>

                <div class="fushe gjere">
                    <label for="adresa">Adresa</label>
                    <input
                        id="adresa"
                        name="adresa"
                        maxlength="255"
                        placeholder="Adresa e parukerisë"
                        value="<?= htmlspecialchars($adresa, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >
                </div>

                <div class="fushe gjere">
                    <label for="username">Emri i përdoruesit</label>
                    <input
                        id="username"
                        name="username"
                        minlength="3"
                        maxlength="50"
                        pattern="[a-zA-Z0-9_.-]+"
                        autocomplete="username"
                        placeholder="Zgjidh emrin e përdoruesit"
                        value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >
                </div>

                <div class="fushe gjere">
                    <label for="password">Fjalëkalimi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Të paktën 8 karaktere"
                        required
                    >
                </div>

            </div>

            <button class="button" type="submit">
                Krijo llogarinë e parukerisë &nbsp; →
            </button>

        </form>

    <?php endif; ?>

    <div class="links">
        <a href="index.php">← Kthehu te LOKU</a>
        <a href="parukeri_hyr.php">Ke llogari? Hyr këtu</a>
    </div>

    <div class="siguria">
        LOKU · Platforma jote për rezervime bukurie
    </div>

</div>

</body>
</html>
