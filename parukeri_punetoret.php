
<?php
require_once __DIR__ . "/config.php";

$parukeria_id = require_provider();
$gabimi = "";
$suksesi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("provider_workers", 60, 3600);
    verify_csrf_or_fail();
    $emri = trim($_POST["emri"] ?? "");

    if (!validate_text($emri, 100)) {
        $gabimi = "Shkruaj emrin e punëtores, deri në 100 karaktere.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO punetoret (parukeria_id, emri)
             VALUES (?, ?)"
        );
        $stmt->bind_param("is", $parukeria_id, $emri);

        if ($stmt->execute()) {
            $suksesi = "Punëtorja u shtua me sukses!";
        } else {
            $gabimi = "Nuk u shtua punëtorja. Provo përsëri.";
        }

        $stmt->close();
    }
}

$stmt = $conn->prepare(
    "SELECT id, emri, aktive
     FROM punetoret
     WHERE parukeria_id = ?
     ORDER BY id DESC"
);
$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$punetoret = $stmt->get_result();

$lista = [];
$aktive = 0;
$jo_aktive = 0;

while ($p = $punetoret->fetch_assoc()) {
    $lista[] = $p;

    if ((int)$p["aktive"] === 1) {
        $aktive++;
    } else {
        $jo_aktive++;
    }
}

$stmt->close();

$stmt = $conn->prepare(
    "SELECT emri FROM parukerite WHERE id = ? LIMIT 1"
);
$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$rez = $stmt->get_result();
$parukeria = $rez->fetch_assoc();
$stmt->close();

$emri_parukerise = $parukeria["emri"] ?? "Parukeria ime";
?>
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LOKU — Punëtoret</title>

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
    --white: #ffffff;
    --text: #34252d;
    --muted: #93858a;
    --border: #eee2e5;
    --green: #397c60;
    --red: #b94e5c;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    background:
        radial-gradient(circle at 85% 5%, #f2e3e8 0, transparent 25%),
        var(--cream);
    color: var(--text);
}

a {
    text-decoration: none;
    color: inherit;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 255px;
    flex-shrink: 0;
    background: linear-gradient(165deg, #492437, #281722);
    color: white;
    padding: 30px 19px;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
}

.sidebar::before {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 1px solid #ffffff0c;
    border-radius: 50%;
    top: -110px;
    right: -110px;
}

.brand {
    text-align: center;
    padding-bottom: 28px;
    border-bottom: 1px solid #ffffff18;
    position: relative;
}

.brand-crown {
    display: block;
    color: var(--champagne);
    font-size: 32px;
    margin-bottom: 4px;
}

.brand-name {
    font-family: 'Playfair Display', serif;
    font-size: 34px;
    font-weight: 700;
    letter-spacing: 6px;
    padding-left: 6px;
}

.brand-sub {
    color: #dfb9c5;
    font-size: 9px;
    letter-spacing: 3px;
    margin-top: 8px;
}

.nav {
    display: grid;
    gap: 8px;
    margin-top: 30px;
    position: relative;
}

.nav a {
    color: #d6c5cc;
    padding: 14px 13px;
    border-radius: 11px;
    font-size: 12px;
    transition: .25s ease;
}

.nav a:hover,
.nav a.active {
    background: #ffffff12;
    color: #f3d8e1;
    transform: translateX(3px);
}

.nav a.active {
    border-left: 3px solid var(--champagne);
    background: #ffffff16;
}

.nav-icon {
    display: inline-block;
    width: 28px;
    font-size: 17px;
}

.premium {
    margin-top: auto;
    padding: 21px 15px;
    border: 1px solid #d8bd9a45;
    border-radius: 16px;
    background: linear-gradient(145deg, #684052, #3a2432);
    text-align: center;
    position: relative;
}

.premium .crown {
    color: var(--champagne);
    font-size: 29px;
}

.premium h3 {
    font-size: 11px;
    letter-spacing: 2px;
    margin: 10px 0;
}

.premium p {
    color: #d7c3cb;
    font-size: 10px;
    line-height: 1.7;
}

.logout {
    display: block;
    margin-top: 22px;
    color: #d6c5cc;
    font-size: 12px;
    padding: 12px;
}

/* MAIN */

.main {
    flex: 1;
    min-width: 0;
    padding: 36px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.eyebrow {
    color: #a76c80;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2.5px;
    margin-bottom: 10px;
}

h1 {
    margin: 0;
    font-family: 'Playfair Display', serif;
    font-size: clamp(28px, 3vw, 39px);
    font-weight: 600;
    letter-spacing: -.5px;
    color: var(--wine-dark);
}

.subtitle {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.8;
    margin-top: 10px;
}

.date-chip {
    white-space: nowrap;
    background: white;
    border: 1px solid var(--border);
    padding: 12px 17px;
    border-radius: 30px;
    font-size: 11px;
    color: var(--wine);
    box-shadow: 0 5px 20px #54283b08;
}

/* HERO */

.hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(115deg, #492437, #75475a);
    color: white;
    border-radius: 22px;
    padding: 32px;
    margin-bottom: 26px;
    box-shadow: 0 15px 35px #54283b18;
}

.hero::before {
    content: "✧";
    position: absolute;
    right: 100px;
    top: -35px;
    font-size: 160px;
    color: #ffffff12;
}

.hero::after {
    content: "✦";
    position: absolute;
    right: 38px;
    bottom: -55px;
    font-size: 130px;
    color: #d8bd9a20;
}

.hero h2 {
    position: relative;
    z-index: 1;
    margin: 0 0 10px;
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    font-weight: 500;
}

.hero p {
    position: relative;
    z-index: 1;
    max-width: 620px;
    color: #ead9df;
    font-size: 12px;
    line-height: 1.9;
    margin: 0;
}

/* MESSAGES */

.message,
.error {
    padding: 14px 17px;
    border-radius: 12px;
    font-size: 12px;
    margin-bottom: 20px;
}

.message {
    color: var(--green);
    background: #eaf5ee;
    border: 1px solid #cfe8d7;
}

.error {
    color: var(--red);
    background: #fff0f1;
    border: 1px solid #f1d1d5;
}

/* STATS */

.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 26px;
}

.stat {
    background: white;
    border: 1px solid var(--border);
    border-radius: 17px;
    padding: 22px;
    box-shadow: 0 8px 25px #54283b08;
    transition: .25s;
}

.stat:hover {
    transform: translateY(-4px);
    box-shadow: 0 15px 30px #54283b12;
}

.stat-top {
    display: flex;
    align-items: center;
    gap: 13px;
}

.stat-icon {
    width: 47px;
    height: 47px;
    border-radius: 15px;
    display: grid;
    place-items: center;
    background: var(--rose-light);
    color: var(--wine);
    font-size: 21px;
}

.stat-label {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 5px;
}

.stat-number {
    font-size: 28px;
    font-weight: 800;
    color: var(--wine-dark);
}

.stat-note {
    font-size: 10px;
    color: #a99ba0;
    margin-top: 15px;
}

/* CONTENT CARDS */

.grid {
    display: grid;
    grid-template-columns: minmax(270px, .85fr) minmax(350px, 1.4fr);
    align-items: start;
    gap: 22px;
}

.card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 19px;
    overflow: hidden;
    box-shadow: 0 8px 28px #54283b09;
}

.card-heading {
    padding: 23px 24px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(120deg, #fff, #fdf8f9);
}

.card-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: 19px;
    font-weight: 600;
    color: var(--wine);
    margin: 0;
}

.card-heading p {
    font-size: 11px;
    color: var(--muted);
    margin: 7px 0 0;
    line-height: 1.7;
}

.card-body {
    padding: 24px;
}

/* FORM */

.form-label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 10px;
    color: var(--wine-dark);
}

.input-wrap {
    position: relative;
}

.input-wrap span {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--rose);
    font-size: 18px;
}

input[type="text"] {
    width: 100%;
    border: 1px solid #eadde1;
    border-radius: 12px;
    background: #fdfafb;
    color: var(--text);
    padding: 15px 13px 15px 43px;
    font: inherit;
    font-size: 12px;
    outline: none;
    transition: .2s;
}

input[type="text"]:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 4px #bd82941c;
    background: white;
}

.btn {
    width: 100%;
    margin-top: 18px;
    border: 0;
    border-radius: 12px;
    padding: 15px 18px;
    background: linear-gradient(120deg, #75475a, #a66d81);
    color: white;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: .25s;
    box-shadow: 0 7px 18px #75475a30;
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 11px 22px #75475a40;
}

.form-note {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.8;
    margin: 16px 0 0;
}

/* WORKER LIST */

.list-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.count-chip {
    background: var(--rose-light);
    color: var(--wine);
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.worker-list {
    padding: 0 24px;
}

.worker {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 18px 0;
    border-bottom: 1px solid #f2e9ec;
}

.worker:last-child {
    border-bottom: 0;
}

.worker-avatar {
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: linear-gradient(145deg, #f5e6eb, #e8cbd5);
    color: var(--wine);
    font-weight: 800;
    font-size: 17px;
}

.worker-info {
    min-width: 0;
    flex: 1;
}

.worker-name {
    font-size: 12px;
    font-weight: 800;
    color: var(--wine-dark);
    overflow-wrap: anywhere;
}

.worker-caption {
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
}

.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 750;
    white-space: nowrap;
}

.status.active {
    color: #26734c;
    background: #e8f5ed;
}

.status.inactive {
    color: #8a8175;
    background: #f0ede8;
}

.dot {
    width: 6px;
    height: 6px;
    background: currentColor;
    border-radius: 50%;
}

/* EMPTY STATE */

.empty {
    padding: 40px 24px;
    text-align: center;
    color: var(--muted);
}

.empty-icon {
    font-size: 36px;
    margin-bottom: 13px;
    color: var(--rose);
}

.empty h3 {
    color: var(--wine);
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    margin: 0 0 8px;
}

.empty p {
    font-size: 11px;
    line-height: 1.8;
    margin: 0;
}

.bottom-note {
    text-align: center;
    color: #b3a3a9;
    font-size: 9px;
    letter-spacing: 2px;
    margin-top: 30px;
}

/* RESPONSIVE */

@media (max-width: 1050px) {
    .sidebar {
        width: 220px;
    }

    .main {
        padding: 25px;
    }

    .grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 780px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        padding: 15px 18px;
    }

    .brand {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 3px 0 15px;
    }

    .brand-crown {
        font-size: 24px;
        margin: 0;
    }

    .brand-name {
        font-size: 24px;
    }

    .brand-sub {
        display: none;
    }

    .nav {
        display: flex;
        gap: 6px;
        margin-top: 15px;
        overflow-x: auto;
        padding-bottom: 3px;
    }

    .nav a {
        flex: 0 0 auto;
        padding: 11px 12px;
        font-size: 10px;
    }

    .nav-icon {
        width: auto;
        margin-right: 5px;
    }

    .premium,
    .logout {
        display: none;
    }

    .main {
        padding: 22px 15px;
    }

    .topbar {
        align-items: flex-start;
    }

    .date-chip {
        display: none;
    }

    .hero {
        padding: 25px 20px;
    }

    .hero h2 {
        font-size: 22px;
    }

    .stats {
        gap: 10px;
    }

    .stat {
        padding: 13px 10px;
    }

    .stat-top {
        align-items: flex-start;
        flex-direction: column;
        gap: 9px;
    }

    .stat-icon {
        width: 37px;
        height: 37px;
        font-size: 17px;
    }

    .stat-number {
        font-size: 23px;
    }

    .stat-note {
        line-height: 1.5;
        margin-top: 10px;
    }

    .card-body {
        padding: 20px;
    }

    .worker-list {
        padding: 0 18px;
    }

    .worker {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .status {
        margin-left: 57px;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        transition: none !important;
    }
}
</style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <div class="brand">
            <span class="brand-crown">♛</span>
            <div>
                <div class="brand-name">LOKU</div>
                <div class="brand-sub">BEAUTY &amp; STYLE</div>
            </div>
        </div>

        <nav class="nav">
            <a href="parukeri_panel.php">
                <span class="nav-icon">⌂</span> Paneli kryesor
            </a>
            <a href="parukeri_panel.php#rezervimet">
                <span class="nav-icon">▦</span> Rezervimet
            </a>
            <a href="parukeri_orari.php">
                <span class="nav-icon">◷</span> Orari i punës
            </a>
            <a href="parukeri_punetoret.php" class="active">
                <span class="nav-icon">♙</span> Punëtoret
            </a>
            <a href="parukeri_sherbimet.php">
                <span class="nav-icon">◇</span> Shërbimet
            </a>
        </nav>

        <div class="premium">
            <div class="crown">♕</div>
            <h3>LOKU PREMIUM</h3>
            <p>Organizo ekipin dhe krijo një eksperiencë më të mirë për klientet.</p>
        </div>

        <form method="post" action="parukeri_dil.php">
            <?= csrf_input() ?>
            <button type="submit" class="logout">⇥ &nbsp; Dil nga llogaria</button>
        </form>
    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <div class="eyebrow">MENAXHIMI I EKIPIT</div>
                <h1>Punëtoret e tua</h1>
                <p class="subtitle">
                    <?= e($emri_parukerise) ?> — menaxho ekipin
                    dhe mbaji të dhënat të organizuara.
                </p>
            </div>

            <div class="date-chip">
                ✧ &nbsp; <?= date("d.m.Y") ?>
            </div>
        </header>

        <section class="hero">
            <h2>Një ekip i mirë, një biznes më i organizuar.</h2>
            <p>
                Regjistro punëtoret e parukerisë dhe shiko listën
                e ekipit në një vend të vetëm.
            </p>
        </section>

        <?php if ($suksesi !== ""): ?>
            <div class="message">
                ✓ &nbsp; <?= e($suksesi) ?>
            </div>
        <?php endif; ?>

        <?php if ($gabimi !== ""): ?>
            <div class="error">
                ⚠ &nbsp; <?= e($gabimi) ?>
            </div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">♙</div>
                    <div>
                        <div class="stat-label">Gjithsej në ekip</div>
                        <div class="stat-number"><?= count($lista) ?></div>
                    </div>
                </div>
                <div class="stat-note">Punëtore të regjistruara</div>
            </div>

            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">✓</div>
                    <div>
                        <div class="stat-label">Aktive</div>
                        <div class="stat-number"><?= $aktive ?></div>
                    </div>
                </div>
                <div class="stat-note">Punëtore aktive</div>
            </div>

            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">◷</div>
                    <div>
                        <div class="stat-label">Jo aktive</div>
                        <div class="stat-number"><?= $jo_aktive ?></div>
                    </div>
                </div>
                <div class="stat-note">Punëtore jo aktive</div>
            </div>
        </section>

        <section class="grid">

            <div class="card">
                <div class="card-heading">
                    <h2>Shto një punëtore</h2>
                    <p>Plotëso emrin për ta regjistruar në ekip.</p>
                </div>

                <div class="card-body">
                    <form method="post" action="parukeri_punetoret.php">
                        <?= csrf_input() ?>
                        <label class="form-label" for="emri">
                            Emri i punëtores
                        </label>

                        <div class="input-wrap">
                            <span>♙</span>
                            <input
                                type="text"
                                id="emri"
                                name="emri"
                                maxlength="100"
                                placeholder="p.sh. Ana Hoxha"
                                autocomplete="name"
                                required
                            >
                        </div>

                        <button class="btn" type="submit">
                            + &nbsp; Shto në ekip
                        </button>

                        <p class="form-note">
                            Punëtorja do të regjistrohet te parukeria
                            jote. Mund të shtosh emrat e ekipit një nga një.
                        </p>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-heading">
                    <div class="list-heading">
                        <h2>Lista e punëtoreve</h2>
                        <span class="count-chip">
                            <?= count($lista) ?> gjithsej
                        </span>
                    </div>
                    <p>Ekipi i regjistruar në këtë parukeri.</p>
                </div>

                <?php if (count($lista) === 0): ?>
                    <div class="empty">
                        <div class="empty-icon">♙</div>
                        <h3>Ende nuk ka punëtore</h3>
                        <p>
                            Shto punëtoren e parë nga formulari
                            dhe ajo do të shfaqet këtu.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="worker-list">
                        <?php foreach ($lista as $p): ?>
                            <?php
                            $emri = trim($p["emri"]);
                            $iniciali = mb_strtoupper(
                                mb_substr($emri, 0, 1)
                            );
                            $eshte_aktive =
                                (int)$p["aktive"] === 1;
                            ?>
                            <div class="worker">
                                <div class="worker-avatar">
                                    <?= e($iniciali) ?>
                                </div>

                                <div class="worker-info">
                                    <div class="worker-name">
                                        <?= e($emri) ?>
                                    </div>
                                    <div class="worker-caption">
                                        Punëtore · LOKU
                                    </div>
                                </div>

                                <span class="status <?= $eshte_aktive ? 'active' : 'inactive' ?>">
                                    <span class="dot"></span>
                                    <?= $eshte_aktive ? "Aktive" : "Jo aktive" ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </section>

        <div class="bottom-note">
            LOKU &nbsp; · &nbsp; BEAUTY &amp; STYLE
        </div>

    </main>
</div>
</body>
</html>
