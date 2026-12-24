
<?php
require_once __DIR__ . "/config.php";

$parukeria_id = require_provider();
$mesazhi = "";
$lloji_mesazhit = "sukses";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("provider_services", 60, 3600);
    verify_csrf_or_fail();
    $veprimi = $_POST["veprimi"] ?? "";

    if ($veprimi === "shto") {
        $emri = trim($_POST["emri"] ?? "");
        $pershkrimi = trim($_POST["pershkrimi"] ?? "");
        $cmimi_input = trim($_POST["cmimi"] ?? "");
        $kohezgjatja = (int) ($_POST["kohezgjatja_minuta"] ?? 30);

        if (
            !validate_text($emri, 150) ||
            !validate_text($pershkrimi, 1000, false) ||
            !preg_match('/^(?:0|[0-9]+(?:\.[0-9]{1,2})?)$/', $cmimi_input) ||
            (float)$cmimi_input < 0 ||
            $kohezgjatja < 1 ||
            $kohezgjatja > 1440
        ) {
            $mesazhi = "Kontrollo fushat dhe provo përsëri.";
            $lloji_mesazhit = "gabim";
        } else {
            $cmimi = (float)$cmimi_input;

            $stmt = $conn->prepare(
                "INSERT INTO sherbimet
                 (parukeria_id, emri, pershkrimi, cmimi, kohezgjatja_minuta)
                 VALUES (?, ?, ?, ?, ?)"
            );

            if ($stmt) {
                $stmt->bind_param(
                    "issdi",
                    $parukeria_id,
                    $emri,
                    $pershkrimi,
                    $cmimi,
                    $kohezgjatja
                );

                if ($stmt->execute()) {
                    $mesazhi = "Shërbimi u shtua me sukses!";
                } else {
                    $mesazhi = "Nuk u ruajt shërbimi. Provo përsëri.";
                    $lloji_mesazhit = "gabim";
                }

                $stmt->close();
            } else {
                $mesazhi = "Gabim gjatë lidhjes me databazën.";
                $lloji_mesazhit = "gabim";
            }
        }
    } elseif ($veprimi === "fshi") {
        $id = (int) ($_POST["id"] ?? 0);

        if ($id > 0) {
            $stmt = $conn->prepare(
                "DELETE FROM sherbimet
                 WHERE id = ? AND parukeria_id = ?"
            );

            if ($stmt) {
                $stmt->bind_param("ii", $id, $parukeria_id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $mesazhi = "Shërbimi u fshi me sukses.";
                } else {
                    $mesazhi = "Shërbimi nuk u fshi ose nuk u gjet.";
                    $lloji_mesazhit = "gabim";
                }

                $stmt->close();
            } else {
                $mesazhi = "Gabim gjatë lidhjes me databazën.";
                $lloji_mesazhit = "gabim";
            }
        } else {
            $mesazhi = "Shërbimi nuk u gjet.";
            $lloji_mesazhit = "gabim";
        }
    }
}

$stmt = $conn->prepare(
    "SELECT id, emri, pershkrimi, cmimi, kohezgjatja_minuta
     FROM sherbimet
     WHERE parukeria_id = ?
     ORDER BY id DESC"
);

$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$sherbimet = $stmt->get_result();
$total_sherbime = $sherbimet->num_rows;
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LOKU | Shërbimet</title>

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
    --red: #a9444b;
    --green: #39734d;
}

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    min-height: 100vh;
    color: var(--text);
    font-family: "DM Sans", sans-serif;
    background:
        radial-gradient(ellipse at 85% 0%, #fffdfb 0%, transparent 38%),
        linear-gradient(135deg, #fcf6f2, #f2e5e3);
}

a {
    text-decoration: none;
}

button,
input,
textarea {
    font-family: inherit;
}

.layout {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 250px minmax(0, 1fr);
}

/* SIDEBAR */

.sidebar {
    position: sticky;
    top: 0;
    height: 100vh;
    display: flex;
    flex-direction: column;
    padding: 25px 17px;
    color: #fff5f2;
    background:
        radial-gradient(ellipse at 20% 0%, #98566a 0%, transparent 35%),
        linear-gradient(160deg, #4b2032, #25131e 75%);
    border-right: 1px solid #d7a8a9;
    box-shadow: 5px 0 25px #4b20320c;
}

.brand {
    padding: 8px 0 35px;
    text-align: center;
}

.crown {
    color: var(--champagne);
    font-size: 27px;
    margin-bottom: 2px;
}

.brand-name {
    color: #f4d9c7;
    font-family: "Playfair Display", Georgia, serif;
    font-size: 43px;
    letter-spacing: 5px;
    text-shadow: 0 3px 0 #572b3a, 0 0 24px #e5c99d45;
}

.brand-sub {
    margin-top: 7px;
    color: #e7c3bd;
    font-size: 9px;
    letter-spacing: 4px;
}

.nav {
    display: grid;
    gap: 9px;
}

.nav a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 12px;
    color: #f0dfe2;
    border: 1px solid transparent;
    border-radius: 12px;
    font-size: 13px;
    transition: .25s;
}

.nav a:hover,
.nav a.active {
    color: #fff7f0;
    border-color: #d9aeb0;
    background: linear-gradient(135deg, #9c596d, #693448);
    box-shadow: 0 7px 18px #160b123d, inset 0 1px #ffffff35;
    transform: translateY(-2px);
}

.nav-icon {
    width: 24px;
    color: #f0c9bb;
    text-align: center;
    font-size: 19px;
}

.sidebar-bottom {
    margin-top: auto;
    padding: 17px;
    text-align: center;
    border: 1px solid #b77d83;
    border-radius: 16px;
    background: linear-gradient(145deg, #633449, #321b29);
}

.sidebar-bottom strong {
    color: #f2d4c1;
    font-family: "Playfair Display", Georgia, serif;
}

.sidebar-bottom p {
    margin-bottom: 0;
    color: #e5cbd0;
    font-size: 11px;
    line-height: 1.7;
}

.logout {
    padding: 20px 8px 0;
    color: #e9b9bd;
    text-align: center;
    font-size: 12px;
    transition: .2s;
}

.logout:hover {
    color: white;
}

/* MAIN */

.main {
    min-width: 0;
    max-width: 1600px;
    width: 100%;
    margin: 0 auto;
    padding: 32px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 26px;
}

.back {
    color: var(--wine);
    font-size: 12px;
    font-weight: 800;
}

.back:hover {
    color: var(--rose);
}

.topbar h1 {
    margin: 13px 0 7px;
    font-family: "Playfair Display", Georgia, serif;
    font-size: clamp(29px, 3vw, 40px);
    font-weight: 500;
    color: var(--wine-dark);
}

.topbar p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}

.top-icon {
    width: 64px;
    height: 64px;
    display: grid;
    flex-shrink: 0;
    place-items: center;
    border: 2px solid #fff8f5;
    outline: 2px solid var(--rose);
    border-radius: 20px;
    color: #fff5ef;
    font-size: 28px;
    background: linear-gradient(145deg, #c88796, #702b40);
    box-shadow: 0 9px 22px #702b4030;
}

/* HERO */

.hero {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    min-height: 175px;
    padding: 30px;
    margin-bottom: 24px;
    color: #fff6f1;
    border: 1px solid #bd8790;
    border-radius: 23px;
    background:
        radial-gradient(ellipse at 90% 100%, #d69ca14a, transparent 50%),
        linear-gradient(110deg, #381a29, #713349 65%, #492337);
    box-shadow: 0 14px 30px #4a20321c, inset 0 1px #ffffff1c;
}

.hero::after {
    content: "✧";
    position: absolute;
    top: -55px;
    right: 20px;
    color: #f2d7cf25;
    font-size: 205px;
    pointer-events: none;
}

.hero-content {
    position: relative;
    z-index: 1;
}

.eyebrow {
    margin-bottom: 10px;
    color: #e9c7a6;
    font-size: 9px;
    letter-spacing: 3px;
    font-weight: 700;
}

.hero h2 {
    margin: 0 0 10px;
    font-family: "Playfair Display", Georgia, serif;
    font-size: clamp(23px, 2.3vw, 33px);
    font-weight: 500;
}

.hero p {
    max-width: 570px;
    margin: 0;
    color: #ead6d7;
    font-size: 12px;
    line-height: 1.9;
}

.hero-button {
    position: relative;
    z-index: 1;
    flex-shrink: 0;
    padding: 14px 19px;
    color: #482433;
    border: 1px solid #f4dfc5;
    border-radius: 11px;
    font-size: 11px;
    font-weight: 800;
    background: linear-gradient(135deg, #f6e2c7, #d7a9a0);
    box-shadow: 0 6px 18px #0003, inset 0 1px #fff9;
    transition: .25s;
}

.hero-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px #0004;
}

/* SUMMARY */

.summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 21px 24px;
    margin-bottom: 24px;
    border: 1px solid #fff;
    border-radius: 18px;
    background: linear-gradient(145deg, #fffdfb, #f7e9e7);
    box-shadow: 0 8px 22px #64401a10;
}

.summary-label {
    color: var(--muted);
    font-size: 12px;
}

.summary-number {
    margin-top: 7px;
    color: var(--wine);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 34px;
}

.summary-icon {
    width: 55px;
    height: 55px;
    display: grid;
    place-items: center;
    color: #fff5ed;
    border-radius: 17px;
    font-size: 25px;
    background: linear-gradient(145deg, #d69ba5, #79364c);
    box-shadow: 0 6px 15px #9d536735;
}

/* CONTENT GRID */

.grid {
    display: grid;
    grid-template-columns: minmax(280px, .85fr) minmax(0, 1.4fr);
    gap: 22px;
    align-items: start;
}

.card {
    min-width: 0;
    padding: 25px;
    border: 1px solid #fff;
    border-radius: 21px;
    background: linear-gradient(145deg, #fffdfb, #fbf1ee);
    box-shadow: 0 9px 25px #64401a12;
}

.card-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 23px;
}

.card-heading h2 {
    margin: 0;
    color: var(--wine-dark);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 23px;
    font-weight: 500;
}

.heading-icon {
    width: 44px;
    height: 44px;
    display: grid;
    flex-shrink: 0;
    place-items: center;
    color: var(--wine);
    border-radius: 14px;
    background: linear-gradient(145deg, #f4dfe0, #ead0d2);
    font-size: 21px;
}

/* FORM */

.field {
    margin-bottom: 18px;
}

label {
    display: block;
    margin-bottom: 8px;
    color: #654a55;
    font-size: 12px;
    font-weight: 700;
}

input,
textarea {
    width: 100%;
    padding: 13px 14px;
    color: var(--text);
    font-size: 13px;
    border: 1px solid #ead9dc;
    border-radius: 11px;
    background: #fffdfb;
    outline: none;
    transition: .2s;
}

input::placeholder,
textarea::placeholder {
    color: #b7a5a9;
}

input:focus,
textarea:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px #c783911f;
}

textarea {
    min-height: 105px;
    resize: vertical;
}

.input-note {
    display: block;
    margin-top: 7px;
    color: #a18e94;
    font-size: 10px;
}

.save-button {
    width: 100%;
    padding: 15px;
    color: #fff9f5;
    border: 1px solid #8b4359;
    border-radius: 11px;
    background: linear-gradient(120deg, #9d536b, #64283f);
    box-shadow: 0 6px 15px #702b402c, inset 0 1px #ffffff30;
    cursor: pointer;
    font-size: 12px;
    font-weight: 800;
    transition: .25s;
}

.save-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px #702b4038;
}

/* MESSAGES */

.message {
    padding: 14px 16px;
    margin-bottom: 20px;
    border-radius: 11px;
    font-size: 12px;
    animation: appear .35s ease;
}

.message.sukses {
    color: #285c35;
    border: 1px solid #c8dfc8;
    background: #edf7ec;
}

.message.gabim {
    color: #913c45;
    border: 1px solid #efc9ce;
    background: #fff0f1;
}

/* SERVICES */

.services-list {
    display: grid;
    gap: 14px;
}

.service {
    position: relative;
    overflow: hidden;
    padding: 20px;
    border: 1px solid #eedfe0;
    border-radius: 17px;
    background: linear-gradient(145deg, #fffdfb, #fbf0ed);
    box-shadow: 0 4px 12px #64401a08;
    transition: .25s;
}

.service:hover {
    transform: translateY(-3px);
    border-color: #d5a5aa;
    box-shadow: 0 12px 24px #64401a13;
}

.service-top {
    display: flex;
    align-items: flex-start;
    gap: 13px;
}

.service-symbol {
    width: 46px;
    height: 46px;
    display: grid;
    flex-shrink: 0;
    place-items: center;
    border: 1px solid #e7c6c9;
    border-radius: 14px;
    color: var(--wine);
    background: linear-gradient(145deg, #f7e5e4, #edcfd3);
    font-size: 21px;
}

.service-info {
    flex: 1;
    min-width: 0;
}

.service h3 {
    margin: 2px 0 8px;
    color: var(--wine-dark);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 20px;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.service-description {
    margin: 0;
    color: #917f85;
    font-size: 11px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

.price {
    margin-top: 17px;
    padding-top: 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-top: 1px solid #eddee0;
}

.price strong {
    color: var(--wine);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 23px;
}

.duration {
    padding: 8px 11px;
    color: #76515e;
    border: 1px solid #ead4d7;
    border-radius: 30px;
    background: #fff8f6;
    font-size: 10px;
    white-space: nowrap;
}

.delete-form {
    margin-top: 14px;
}

.delete-button {
    width: 100%;
    padding: 10px;
    color: var(--red);
    border: 1px solid #eed0d3;
    border-radius: 9px;
    background: #fff8f7;
    cursor: pointer;
    font-size: 11px;
    font-weight: 600;
    transition: .2s;
}

.delete-button:hover {
    color: white;
    border-color: var(--red);
    background: var(--red);
}

/* EMPTY STATE */

.empty {
    padding: 40px 15px;
    color: var(--muted);
    text-align: center;
    line-height: 1.8;
    border: 1px dashed #dfc3c8;
    border-radius: 16px;
    background: #fffaf8;
}

.empty-icon {
    margin-bottom: 12px;
    color: var(--rose);
    font-size: 38px;
}

.empty strong {
    color: var(--wine);
    font-family: "Playfair Display", Georgia, serif;
    font-size: 17px;
}

.empty p {
    margin-bottom: 0;
    font-size: 12px;
}

/* FOOTER */

.footer {
    padding: 27px 5px 5px;
    color: #a38e94;
    text-align: center;
    font-size: 10px;
    letter-spacing: .5px;
}

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(-7px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .grid {
        grid-template-columns: 1fr;
    }

    .main {
        padding: 23px;
    }
}

@media (max-width: 700px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .sidebar {
        position: relative;
        height: auto;
        padding: 14px;
        border-right: 0;
        border-bottom: 1px solid #d7a8a9;
    }

    .brand {
        padding: 0 0 14px;
    }

    .brand-name {
        font-size: 34px;
    }

    .nav {
        display: flex;
        overflow-x: auto;
        gap: 6px;
        padding-bottom: 5px;
    }

    .nav a {
        flex-shrink: 0;
        padding: 10px;
        font-size: 11px;
    }

    .nav-icon {
        width: auto;
    }

    .sidebar-bottom,
    .logout {
        display: none;
    }

    .main {
        padding: 17px 12px;
    }

    .topbar h1 {
        font-size: 29px;
    }

    .top-icon {
        width: 49px;
        height: 49px;
        font-size: 22px;
    }

    .hero {
        padding: 23px 19px;
        align-items: flex-start;
        flex-direction: column;
    }

    .hero::after {
        right: -35px;
        font-size: 130px;
    }

    .hero-button {
        font-size: 10px;
        padding: 12px 14px;
    }

    .card {
        padding: 17px;
    }

    .summary {
        padding: 17px;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        transition: none !important;
        animation: none !important;
    }
}
</style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            <div class="crown">♛</div>
            <div class="brand-name">LOKU</div>
            <div class="brand-sub">BEAUTY &amp; STYLE</div>
        </div>

        <nav class="nav">
            <a href="parukeri_panel.php">
                <span class="nav-icon">⌂</span>
                Paneli kryesor
            </a>

            <a href="parukeri_panel.php#rezervimet">
                <span class="nav-icon">▦</span>
                Rezervimet
            </a>

            <a href="parukeri_orari.php">
                <span class="nav-icon">◷</span>
                Orari i punës
            </a>

            <a href="parukeri_punetoret.php">
                <span class="nav-icon">♙</span>
                Punëtoret
            </a>

            <a href="parukeri_sherbimet.php" class="active">
                <span class="nav-icon">◇</span>
                Shërbimet
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div style="font-size:28px;color:#edc6b4;margin-bottom:8px">
                ♕
            </div>
            <strong>LOKU PREMIUM</strong>
            <p>Çdo detaj i biznesit tënd, me stil.</p>
        </div>

        <form method="post" action="parukeri_dil.php">
            <?= csrf_input() ?>
            <button type="submit" class="logout">⇥ &nbsp; Dil nga llogaria</button>
        </form>

    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <a class="back" href="parukeri_panel.php">
                    ← Kthehu te paneli
                </a>

                <h1>Shërbimet e tua ✧</h1>

                <p>
                    Krijo një menu elegante që i prezanton shërbimet e tua me stil.
                </p>
            </div>

            <div class="top-icon">◇</div>
        </header>

        <section class="hero">
            <div class="hero-content">
                <div class="eyebrow">BEAUTY · CARE · STYLE</div>

                <h2>Çdo shërbim meriton të shkëlqejë.</h2>

                <p>
                    Organizo ofertat, vendos çmimet dhe kohëzgjatjen.
                    Mbaje menunë tënde profesionale dhe të qartë.
                </p>
            </div>

            <a href="#shto-sherbim" class="hero-button">
                ＋ SHTO SHËRBIM
            </a>
        </section>

        <?php if ($mesazhi !== ""): ?>
            <div class="message <?= $lloji_mesazhit ?>">
                <?= htmlspecialchars($mesazhi, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <section class="summary">
            <div>
                <div class="summary-label">
                    Shërbimet e regjistruara
                </div>

                <div class="summary-number">
                    <?= $total_sherbime ?>
                </div>
            </div>

            <div class="summary-icon">✧</div>
        </section>

        <div class="grid">

            <!-- FORMULARI PER SHTIMIN E SHERBIMIT -->

            <section class="card" id="shto-sherbim">

                <div class="card-heading">
                    <div class="heading-icon">＋</div>
                    <h2>Shto shërbim</h2>
                </div>

                <form method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="veprimi" value="shto">

                    <div class="field">
                        <label for="emri">Emri i shërbimit</label>

                        <input
                            id="emri"
                            type="text"
                            name="emri"
                            maxlength="150"
                            placeholder="P.sh. Prerje dhe stilim"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="pershkrimi">Përshkrimi</label>

                        <textarea
                            id="pershkrimi"
                            name="pershkrimi"
                            maxlength="2000"
                            placeholder="Përshkruaj shkurt çfarë përfshin shërbimi..."
                        ></textarea>
                    </div>

                    <div class="field">
                        <label for="cmimi">Çmimi në lekë</label>

                        <input
                            id="cmimi"
                            type="number"
                            name="cmimi"
                            min="0"
                            step="0.01"
                            placeholder="P.sh. 1000"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="kohezgjatja_minuta">
                            Kohëzgjatja
                        </label>

                        <input
                            id="kohezgjatja_minuta"
                            type="number"
                            name="kohezgjatja_minuta"
                            min="1"
                            max="1440"
                            value="30"
                            required
                        >

                        <span class="input-note">
                            Shëno kohëzgjatjen në minuta.
                        </span>
                    </div>

                    <button class="save-button" type="submit">
                        ✧ &nbsp; RUAJ SHËRBIMIN
                    </button>
                </form>

            </section>

            <!-- LISTA E SHERBIMEVE -->

            <section class="card">

                <div class="card-heading">
                    <div class="heading-icon">◇</div>
                    <h2>Menuja jote</h2>
                </div>

                <?php if ($total_sherbime === 0): ?>

                    <div class="empty">
                        <div class="empty-icon">✧</div>

                        <strong>
                            Menuja jote po pret të shkëlqejë.
                        </strong>

                        <p>
                            Shto shërbimin e parë nga formulari.
                        </p>
                    </div>

                <?php else: ?>

                    <div class="services-list">

                        <?php while ($s = $sherbimet->fetch_assoc()): ?>

                            <article class="service">

                                <div class="service-top">

                                    <div class="service-symbol">✧</div>

                                    <div class="service-info">

                                        <h3>
                                            <?= htmlspecialchars(
                                                $s["emri"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </h3>

                                        <p class="service-description">
                                            <?php
                                            $pershkrim = trim(
                                                $s["pershkrimi"] ?? ""
                                            );

                                            echo $pershkrim !== ""
                                                ? htmlspecialchars(
                                                    $pershkrim,
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                )
                                                : "Shërbim bukurie nga menuja jote.";
                                            ?>
                                        </p>

                                    </div>

                                </div>

                                <div class="price">

                                    <strong>
                                        <?= number_format(
                                            (float)$s["cmimi"],
                                            0,
                                            ",",
                                            "."
                                        ) ?> lekë
                                    </strong>

                                    <span class="duration">
                                        ◷
                                        <?= (int)$s["kohezgjatja_minuta"] ?>
                                        min
                                    </span>

                                </div>

                                <form
                                    class="delete-form"
                                    method="POST"
                                    onsubmit="return confirm('A je e sigurt që dëshiron ta fshish këtë shërbim?');"
                                >
                                    <?= csrf_input() ?>
                                    <input
                                        type="hidden"
                                        name="veprimi"
                                        value="fshi"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$s["id"] ?>"
                                    >

                                    <button
                                        class="delete-button"
                                        type="submit"
                                    >
                                        Fshi shërbimin
                                    </button>
                                </form>

                            </article>

                        <?php endwhile; ?>

                    </div>

                <?php endif; ?>

            </section>

        </div>

        <footer class="footer">
            LOKU · BEAUTY &amp; STYLE · Çdo detaj me elegancë ✧
        </footer>

    </main>

</div>
</body>
</html>

<?php
$stmt->close();
?>
