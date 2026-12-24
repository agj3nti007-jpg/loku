<?php
require_once __DIR__ . "/config.php";

$kerkimi = trim($_GET["q"] ?? "");
$qyteti = trim($_GET["qyteti"] ?? "");
$klient_id = $_SESSION["klient_id"] ?? null;

$sql = "SELECT s.id, s.emri, s.pershkrimi, s.cmimi,
               s.parukeria_id, p.emri AS parukeria
        FROM sherbimet s
        INNER JOIN parukerite p ON s.parukeria_id = p.id
        WHERE 1=1";

$params = [];
$types = "";

if ($kerkimi !== "") {
    $sql .= " AND (
        s.emri LIKE ?
        OR s.pershkrimi LIKE ?
        OR p.emri LIKE ?
    )";

    $term = "%" . $kerkimi . "%";
    $params = [$term, $term, $term];
    $types = "sss";
}

if ($qyteti !== "") {
    $sql .= " AND p.qyteti LIKE ?";
    $params[] = "%" . $qyteti . "%";
    $types .= "s";
}

$sql .= " ORDER BY s.id DESC";

$stmt = $conn->prepare($sql);
$rezultati = false;

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $rezultati = $stmt->get_result();
}

?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>LOKU — Bukuria jote. Stili yt.</title>

<meta name="theme-color" content="#080808">
<meta name="description" content="Zbulo parukeritë dhe rezervo shërbimin tënd në LOKU.">

<link rel="manifest" href="/manifest.json?v=2" type="application/manifest+json">
<link rel="icon" type="image/png" href="/icons/loku-192.png">
<link rel="apple-touch-icon" href="/icons/loku-192.png">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --wine: #321522;
    --wine-light: #71334b;
    --rose: #d6a6a9;
    --rose-light: #f0d7d5;
    --gold: #c7a477;
    --cream: #f8f2ea;
    --white: #ffffff;
    --text: #39252d;
    --muted: #927e83;
    --border: rgba(113,51,75,.13);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html { scroll-behavior: smooth; }

body {
    background: var(--cream);
    color: var(--text);
    font-family: 'DM Sans', sans-serif;
    overflow-x: hidden;
}

a { text-decoration: none; color: inherit; }
button, input { font: inherit; }

::selection {
    background: var(--rose);
    color: var(--wine);
}

.background-glow {
    position: fixed;
    width: 450px;
    height: 450px;
    border-radius: 50%;
    filter: blur(130px);
    opacity: .18;
    pointer-events: none;
    z-index: -1;
}

.glow-one {
    background: var(--rose);
    top: 100px;
    right: -250px;
}

.glow-two {
    background: var(--gold);
    bottom: 0;
    left: -250px;
}

/* HEADER */

header {
    min-height: 85px;
    padding: 10px 7%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(248,242,234,.92);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 0;
    z-index: 100;
}

.logo {
    display: flex;
    align-items: center;
}

.logo img {
    width: 125px;
    height: 70px;
    object-fit: contain;
    display: block;
}

.navigation {
    display: flex;
    align-items: center;
    gap: 25px;
}

.navigation a {
    font-size: 13px;
    font-weight: 600;
    color: #725b62;
    transition: .3s;
}

.navigation a:hover { color: var(--wine-light); }

.navigation .nav-register {
    background: var(--wine);
    color: white;
    padding: 13px 23px;
    border-radius: 30px;
    transition: .3s;
}

.navigation .nav-register:hover {
    background: var(--wine-light);
    transform: translateY(-3px);
}

.install-btn {
    display: none;
    border: 1px solid var(--gold);
    background: linear-gradient(135deg, #080808, #321522);
    color: #f2d69c;
    padding: 12px 18px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    transition: .3s;
}

.install-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(50,21,34,.2);
}

/* HERO */

.hero {
    min-height: 690px;
    padding: 75px 8%;
    display: grid;
    grid-template-columns: 1.1fr .9fr;
    align-items: center;
    gap: 35px;
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(ellipse at 80% 50%, rgba(214,166,169,.27), transparent 50%),
        linear-gradient(120deg, #f8f2ea, #f4e7e3);
}

.hero-content {
    position: relative;
    z-index: 2;
    animation: appear 1s ease both;
}

.hero-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: var(--wine-light);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 4px;
    margin-bottom: 27px;
}

.hero-label::before {
    content: "";
    width: 35px;
    height: 1px;
    background: var(--gold);
}

.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(49px, 6.3vw, 84px);
    line-height: 1.12;
    font-weight: 500;
    color: var(--wine);
    letter-spacing: -2px;
}

.hero h1 span {
    display: block;
    color: var(--wine-light);
    font-style: italic;
}

.hero-slogan {
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    line-height: 1.7;
    color: #8b6470;
    margin: 27px 0 17px;
}

.hero-description {
    max-width: 440px;
    font-size: 14px;
    line-height: 1.9;
    color: var(--muted);
}

.hero-actions {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    margin-top: 33px;
}

.primary-btn, .secondary-btn {
    padding: 16px 25px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 800;
    transition: .35s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.primary-btn {
    background: var(--wine);
    color: white;
    box-shadow: 0 10px 25px rgba(50,21,34,.16);
}

.primary-btn:hover {
    background: var(--wine-light);
    transform: translateY(-5px);
}

.secondary-btn {
    border: 1px solid rgba(113,51,75,.3);
    color: var(--wine);
}

.secondary-btn:hover {
    background: white;
    transform: translateY(-5px);
}

/* HERO VISUAL */

.hero-visual {
    min-height: 490px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    perspective: 1000px;
}

.visual-halo {
    position: absolute;
    width: 390px;
    height: 390px;
    border: 1px solid rgba(199,164,119,.65);
    border-radius: 50%;
    animation: rotate 35s linear infinite;
}

.visual-halo::before {
    content: "";
    position: absolute;
    inset: 20px;
    border: 1px dashed rgba(113,51,75,.3);
    border-radius: 50%;
}

.visual-halo::after {
    content: "✦";
    position: absolute;
    top: 15px;
    right: 65px;
    color: var(--gold);
    font-size: 28px;
}

.visual-center {
    width: 280px;
    height: 355px;
    border-radius: 150px 150px 35px 35px;
    background:
        radial-gradient(ellipse at 50% 25%, rgba(255,255,255,.5), transparent 45%),
        linear-gradient(145deg, #b87987, #71334b 60%, #321522);
    box-shadow:
        0 30px 80px rgba(50,21,34,.22),
        inset 0 0 50px rgba(255,255,255,.1);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    animation: float 6s ease-in-out infinite;
    transform: rotate(-4deg);
}

.visual-center::before {
    content: "LOKU";
    font-family: 'Playfair Display', serif;
    font-size: 57px;
    letter-spacing: 8px;
    font-weight: 600;
    color: #fff1e5;
    text-shadow: 0 5px 30px rgba(255,255,255,.3);
}

.visual-center::after {
    content: "BEAUTY • STYLE • YOU";
    position: absolute;
    bottom: 65px;
    font-size: 9px;
    letter-spacing: 4px;
    color: #f0d7d5;
}

.floating-card {
    position: absolute;
    background: rgba(255,255,255,.88);
    backdrop-filter: blur(15px);
    border: 1px solid white;
    border-radius: 16px;
    padding: 17px 21px;
    box-shadow: 0 15px 45px rgba(50,21,34,.1);
    z-index: 3;
}

.floating-card strong {
    display: block;
    font-size: 13px;
    color: var(--wine);
    margin-bottom: 6px;
}

.floating-card small {
    font-size: 10px;
    color: var(--muted);
}

.card-one {
    top: 65px;
    left: 0;
    animation: float 5s ease-in-out infinite;
}

.card-two {
    bottom: 65px;
    right: 0;
    animation: float 6s ease-in-out infinite reverse;
}

.decor-star {
    position: absolute;
    color: var(--gold);
    font-size: 30px;
}

.star-one { top: 50px; right: 15%; }
.star-two { bottom: 50px; left: 12%; }

/* MARQUEE */

.marquee {
    background: var(--wine);
    padding: 19px 0;
    overflow: hidden;
}

.marquee-track {
    display: flex;
    width: max-content;
    animation: marquee 28s linear infinite;
}

.marquee span {
    color: #f1dcd5;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 4px;
    padding: 0 35px;
}

.marquee b { color: var(--gold); }

/* SERVICES */

.services-section { padding: 105px 7%; }

.section-heading {
    text-align: center;
    margin-bottom: 45px;
}

.section-label {
    color: var(--wine-light);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 5px;
    margin-bottom: 17px;
}

.section-heading h2 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(34px, 5vw, 55px);
    font-weight: 500;
    color: var(--wine);
}

.section-heading h2 span {
    color: #ad7783;
    font-style: italic;
}

.section-heading p {
    color: var(--muted);
    font-size: 14px;
    margin-top: 15px;
}

/* SEARCH */

.search-panel {
    max-width: 900px;
    margin: 0 auto 55px;
    padding: 13px;
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 10px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: 0 20px 55px rgba(50,21,34,.07);
}

.search-panel input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: none;
    background: #faf6f3;
    padding: 16px;
    border-radius: 11px;
    color: var(--wine);
    font-size: 13px;
}

.search-panel input::placeholder { color: #a58d92; }

.search-panel button {
    background: var(--wine);
    color: white;
    border: 0;
    border-radius: 11px;
    padding: 0 27px;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: .3s;
}

.search-panel button:hover {
    background: var(--wine-light);
    transform: translateY(-2px);
}

/* SERVICE CARDS */

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 23px;
}

.service-card {
    position: relative;
    overflow: hidden;
    background: white;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 29px;
    transition: .4s;
    box-shadow: 0 8px 30px rgba(50,21,34,.035);
}

.service-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    height: 4px;
    width: 100%;
    background: linear-gradient(90deg,var(--wine-light),var(--gold),var(--rose));
}

.service-card:hover {
    transform: translateY(-9px);
    box-shadow: 0 25px 55px rgba(50,21,34,.11);
    border-color: var(--rose);
}

.service-number {
    color: var(--gold);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 3px;
    margin-bottom: 26px;
}

.service-card h3 {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    color: var(--wine);
    margin-bottom: 13px;
}

.service-card p {
    font-size: 13px;
    line-height: 1.8;
    color: var(--muted);
    min-height: 47px;
}

.salon-name {
    color: #95777e;
    font-size: 11px;
    margin-top: 17px;
}

.service-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}

.price {
    color: var(--wine-light);
    font-size: 18px;
    font-weight: 800;
}

.book-btn {
    background: var(--wine);
    color: white;
    padding: 12px 18px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    transition: .3s;
}

.book-btn:hover {
    background: var(--wine-light);
    transform: translateY(-3px);
}

.empty-state {
    grid-column: 1/-1;
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 20px;
    color: var(--muted);
    border: 1px solid var(--border);
}

.empty-state h3 {
    color: var(--wine);
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}

/* ABOUT */

.about-section {
    padding: 100px 7%;
    text-align: center;
    background:
        radial-gradient(ellipse at 50% 0%,rgba(214,166,169,.25),transparent 60%),
        var(--wine);
    color: white;
}

.about-section .section-label { color: var(--gold); }

.about-section h2 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(35px,5vw,55px);
    font-weight: 500;
}

.about-section h2 span {
    color: var(--rose);
    font-style: italic;
}

.about-section p {
    max-width: 650px;
    margin: 24px auto 0;
    color: #d7c1c8;
    line-height: 2;
    font-size: 14px;
}

/* FOOTER */

footer {
    background: #25101a;
    padding: 38px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    color: #c6aeb5;
    font-size: 12px;
}

.footer-logo {
    color: white;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: 6px;
}

.footer-logo span { color: var(--gold); }

/* ANIMATIONS */

@keyframes float {
    0%,100% { translate: 0 0; }
    50% { translate: 0 -15px; }
}

@keyframes rotate {
    from { transform: rotate(0); }
    to { transform: rotate(360deg); }
}

@keyframes marquee {
    from { transform: translateX(0); }
    to { transform: translateX(-50%); }
}

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(25px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media(max-width:850px) {
    header {
        padding: 15px 5%;
        min-height: 75px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .navigation {
        gap: 15px;
        flex-wrap: wrap;
    }

    .hero {
        grid-template-columns: 1fr;
        text-align: center;
        padding: 75px 6% 35px;
    }

    .hero-label { justify-content: center; }
    .hero-description { margin: auto; }
    .hero-actions { justify-content: center; }
    .hero-visual { min-height: 430px; }
    .services-section { padding: 75px 6%; }
    .search-panel { grid-template-columns: 1fr; }
    .search-panel button { padding: 16px; }
}

@media(max-width:480px) {
    .logo img {
        width: 95px;
        height: 60px;
    }

    .navigation { gap: 10px; }
    .navigation a { font-size: 11px; }

    .navigation .nav-register { padding: 10px 13px; }

    .install-btn {
        padding: 10px 12px;
        font-size: 10px;
    }

    .hero h1 { font-size: 49px; }
    .hero-slogan { font-size: 18px; }
    .hero-visual { min-height: 340px; }

    .visual-halo {
        width: 270px;
        height: 270px;
    }

    .visual-center {
        width: 190px;
        height: 250px;
    }

    .visual-center::before { font-size: 37px; }

    .floating-card { padding: 12px; }
    .card-one { top: 15px; }
    .card-two { bottom: 15px; }

    footer {
        justify-content: center;
        text-align: center;
    }
}

@media(prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        scroll-behavior: auto !important;
    }
}
</style>
</head>

<body>

<div class="background-glow glow-one"></div>
<div class="background-glow glow-two"></div>

<header>

    <a href="/" class="logo">
        <img src="/Luxurious%20LOKU%20Gold%20Salon%20Emblem.png?v=2" alt="LOKU">
    </a>

    <nav class="navigation">

        <a href="/">Kryefaqja</a>
        <a href="#sherbimet">Shërbimet</a>
        <a href="#rreth">Rreth nesh</a>

        <button type="button" id="installApp" class="install-btn">
            ↓ INSTALO LOKU
        </button>

        <?php if ($klient_id): ?>
            <form method="post" action="klient_dil.php" style="display:inline">
                <?= csrf_input() ?>
                <button type="submit">Dil</button>
            </form>
        <?php else: ?>
            <a href="hyr.php">Hyr</a>
            <a href="regjistrohu.php" class="nav-register">Regjistrohu</a>
        <?php endif; ?>

    </nav>

</header>

<main>

<section class="hero">

    <div class="hero-content">

        <div class="hero-label">MIRË SE ERDHE NË LOKU</div>

        <h1>
            Bukuria jote.
            <span>Stili yt.</span>
            Zgjedhja jote.
        </h1>

        <p class="hero-slogan">
            Një moment për veten. Një zgjedhje që të bën të shkëlqesh.
        </p>

        <p class="hero-description">
            Zbulo parukeritë më të përshtatshme, eksploro shërbimet
            dhe rezervo kohën tënde. Gjithçka që kërkon për stilin
            tënd, në një vend të vetëm.
        </p>

        <div class="hero-actions">
            <a href="#sherbimet" class="primary-btn">ZBULO SHËRBIMET →</a>
            <a href="parukeri_regjistrohu.php" class="secondary-btn">
                REGJISTRO PARUKERINË
            </a>
        </div>

    </div>

    <div class="hero-visual">

        <div class="visual-halo"></div>
        <div class="visual-center"></div>

        <div class="floating-card card-one">
            <strong>YOUR BEAUTY</strong>
            <small>YOUR MOMENT</small>
        </div>

        <div class="floating-card card-two">
            <strong>DISCOVER LOKU</strong>
            <small>Find your perfect salon</small>
        </div>

        <span class="decor-star star-one">✦</span>
        <span class="decor-star star-two">✧</span>

    </div>

</section>

<div class="marquee">
    <div class="marquee-track">
        <?php for ($i = 0; $i < 4; $i++): ?>
            <span>BUKURIA JOTE <b>✦</b></span>
            <span>STILI YT <b>✦</b></span>
            <span>ZGJEDHJA JOTE <b>✦</b></span>
        <?php endfor; ?>
    </div>
</div>

<section class="services-section" id="sherbimet">

    <div class="section-heading">
        <div class="section-label">DISCOVER YOUR BEAUTY</div>

        <h2>Gjej shërbimin <span>tënd.</span></h2>

        <p>
            Zbulo shërbimet dhe parukeritë në të gjithë Shqipërinë.
        </p>
    </div>

    <form method="GET" action="/" class="search-panel">

        <input
            type="text"
            name="q"
            placeholder="Kërko shërbim ose parukeri..."
            value="<?= e($kerkimi) ?>"
        >

        <input
            type="text"
            name="qyteti"
            placeholder="Në cilin qytet?"
            value="<?= e($qyteti) ?>"
        >

        <button type="submit">KËRKO →</button>

    </form>

    <div class="services-grid">

        <?php if ($rezultati && $rezultati->num_rows > 0): ?>

            <?php $nr = 0; ?>

            <?php while ($s = $rezultati->fetch_assoc()): ?>

                <?php $nr++; ?>

                <article class="service-card">

                    <div class="service-number">
                        LOKU / <?= str_pad($nr, 2, "0", STR_PAD_LEFT) ?>
                    </div>

                    <h3><?= e($s["emri"]) ?></h3>

                    <p>
                        <?= e($s["pershkrimi"] ?: "Shërbim profesional për stilin tënd.") ?>
                    </p>

                    <div class="salon-name">
                        PARUKERIA: <?= e($s["parukeria"]) ?>
                    </div>

                    <div class="service-bottom">

                        <div class="price">
                            <?= e($s["cmimi"]) ?> lekë
                        </div>

                        <a
                            class="book-btn"
                            href="rezervo.php?sherbimi=<?= urlencode($s["emri"]) ?>&amp;parukeria_id=<?= (int)$s["parukeria_id"] ?>"
                        >
                            REZERVO →
                        </a>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty-state">
                <h3>Nuk u gjet asnjë shërbim.</h3>
                <p style="margin-top:12px;">
                    Provo të kërkosh me një emër tjetër ose qytet tjetër.
                </p>
            </div>

        <?php endif; ?>

    </div>

</section>

<section class="about-section" id="rreth">

    <div class="section-label">ABOUT LOKU</div>

    <h2>Your style. <span>Your choice.</span></h2>

    <p>
        LOKU është platforma që të ndihmon të zbulosh parukeritë,
        të krahasosh shërbimet dhe të rezervosh më lehtë.
        Ne besojmë se kujdesi për veten meriton një eksperiencë
        të veçantë. Bukuria jote, stili yt, zgjedhja jote.
    </p>

</section>

</main>

<footer>

    <div class="footer-logo">LOKU<span>.</span></div>

    <div>
        © <?= date("Y") ?> LOKU. Të gjitha të drejtat e rezervuara.
    </div>

</footer>

<script>
let deferredPrompt = null;

const installButton = document.getElementById("installApp");

if ("serviceWorker" in navigator) {
    window.addEventListener("load", function() {
        navigator.serviceWorker.register("/service-worker.js")
            .catch(function(error) {
                console.log("Service Worker nuk u regjistrua:", error);
            });
    });
}

function isAppInstalled() {
    return window.matchMedia("(display-mode: standalone)").matches ||
           window.navigator.standalone === true;
}

window.addEventListener("beforeinstallprompt", function(event) {
    event.preventDefault();
    deferredPrompt = event;

    if (!isAppInstalled()) {
        installButton.style.display = "inline-block";
    }
});

installButton.addEventListener("click", async function() {

    if (deferredPrompt) {
        deferredPrompt.prompt();

        await deferredPrompt.userChoice;

        deferredPrompt = null;
        installButton.style.display = "none";
        return;
    }

    if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
        alert("Për të instaluar LOKU: shtyp Share në Safari dhe zgjidh Add to Home Screen.");
        return;
    }

    alert("Hap menynë e shfletuesit dhe zgjidh Install app ose Add to Home Screen.");
});

window.addEventListener("appinstalled", function() {
    installButton.style.display = "none";
    deferredPrompt = null;
});

if (isAppInstalled()) {
    installButton.style.display = "none";
}
</script>

</body>
</html>

<?php
if ($stmt) {
    $stmt->close();
}
?>
```
