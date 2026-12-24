
<?php
require_once __DIR__ . "/config.php";
date_default_timezone_set("Europe/Tirane");

$parukeria_id = require_provider();
$mesazhi = "";
$gabim = "";

// Ndryshimi i statusit
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["ndrysho_statusin"])
) {
    reject_rate_limit("provider_status_update", 120, 3600);
    verify_csrf_or_fail();

        $rezervimi_id = (int) ($_POST["rezervimi_id"] ?? 0);
        $statusi = $_POST["statusi"] ?? "";

        $statuset = ["Ne pritje", "Konfirmuar", "Anuluar"];

        if ($rezervimi_id > 0 && in_array($statusi, $statuset, true)) {
            $stmt = $conn->prepare(
                "UPDATE rezervimet
                 SET statusi = ?
                 WHERE id = ? AND parukeria_id = ?"
            );

            if ($stmt) {
                $stmt->bind_param(
                    "sii",
                    $statusi,
                    $rezervimi_id,
                    $parukeria_id
                );

                if ($stmt->execute()) {
                    $mesazhi = $stmt->affected_rows >= 0
                        ? "Rezervimi u përditësua me sukses!"
                        : "Nuk u përditësua rezervimi.";
                } else {
                    $gabim = "Ndodhi një problem gjatë përditësimit.";
                }

                $stmt->close();
            } else {
                $gabim = "Nuk mund të përgatitej kërkesa.";
            }
        } else {
            $gabim = "Të dhënat e rezervimit nuk janë të vlefshme.";
        }
}

// Informacionet e parukerise
$stmt = $conn->prepare(
    "SELECT emri FROM parukerite WHERE id = ?"
);
$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$parukeria = $stmt->get_result()->fetch_assoc();
$stmt->close();

$emri_parukerise = $parukeria["emri"] ?? "Parukeria";

// Statistikat
$sot = date("Y-m-d");
$muaji = date("Y-m");

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM rezervimet
     WHERE parukeria_id = ?
       AND data_rezervimit = ?
       AND statusi <> 'Anuluar'"
);
$stmt->bind_param("is", $parukeria_id, $sot);
$stmt->execute();
$rezervime_sot = (int) $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM punetoret
     WHERE parukeria_id = ? AND aktive = 1"
);
$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$total_punetore = (int) $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM sherbimet
     WHERE parukeria_id = ?"
);
$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$total_sherbime = (int) $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM rezervimet
     WHERE parukeria_id = ?
       AND DATE_FORMAT(data_rezervimit, '%Y-%m') = ?
       AND statusi <> 'Anuluar'"
);
$stmt->bind_param("is", $parukeria_id, $muaji);
$stmt->execute();
$total_muaji = (int) $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Rezervimet dhe punëtoret
$stmt = $conn->prepare(
    "SELECT r.id, r.emri_klientit, r.telefoni, r.sherbimi,
            r.data_rezervimit, r.ora_rezervimit, r.statusi,
            p.emri AS emri_punetores
     FROM rezervimet r
     LEFT JOIN punetoret p ON r.punetore_id = p.id
     WHERE r.parukeria_id = ?
     ORDER BY r.data_rezervimit DESC, r.ora_rezervimit DESC"
);
$stmt->bind_param("i", $parukeria_id);
$stmt->execute();
$rezervimet = $stmt->get_result();

// Kalendari
$viti = (int) date("Y");
$numri_muajit = (int) date("n");
$dite_muajit = (int) date("t");
$dita_fillimit = (int) date("N", strtotime("$viti-$numri_muajit-01"));
$dita_sot = (int) date("j");

$emrat_muajve = [
    1 => "Janar", 2 => "Shkurt", 3 => "Mars",
    4 => "Prill", 5 => "Maj", 6 => "Qershor",
    7 => "Korrik", 8 => "Gusht", 9 => "Shtator",
    10 => "Tetor", 11 => "Nëntor", 12 => "Dhjetor"
];
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>LOKU | Paneli i parukerisë</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --wine: #57283b;
    --wine-dark: #321725;
    --wine-light: #78445a;
    --rose: #c58b99;
    --rose-light: #f1dfe2;
    --champagne: #d6b77b;
    --cream: #fbf6f1;
    --white: #fffdfb;
    --text: #392b30;
    --muted: #927f83;
    --line: #eddee0;
    --green: #3e8058;
    --orange: #ae762f;
    --red: #b84c58;
    --shadow: 0 12px 35px rgba(73, 36, 49, .08);
}

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
    scroll-padding-top: 25px;
}

body {
    margin: 0;
    color: var(--text);
    font-family: "DM Sans", sans-serif;
    background:
        radial-gradient(ellipse at 90% 0%, #fff 0%, transparent 38%),
        linear-gradient(135deg, #fbf6f1, #f3e7e5);
}

a {
    text-decoration: none;
}

button, select {
    font: inherit;
}

::selection {
    background: var(--rose-light);
    color: var(--wine-dark);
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
    color: #fff5f1;
    background:
        radial-gradient(ellipse at 15% 0%, #8b5266 0%, transparent 38%),
        linear-gradient(160deg, #492235, #25131e 80%);
    border-right: 1px solid #d5b77c;
    box-shadow: 8px 0 35px #47223515;
    z-index: 5;
}

.brand {
    text-align: center;
    padding: 7px 0 35px;
}

.brand-crown {
    display: block;
    color: var(--champagne);
    font-size: 27px;
    margin-bottom: 2px;
}

.brand-name {
    font-family: "Playfair Display", serif;
    font-size: 45px;
    letter-spacing: 7px;
    line-height: 1.1;
    color: #f5dfbd;
    text-shadow: 0 0 25px #e3c18a35;
}

.brand-sub {
    margin-top: 8px;
    color: #d9b9bd;
    font-size: 9px;
    letter-spacing: 4px;
}

.nav {
    display: grid;
    gap: 9px;
}

.nav a {
    position: relative;
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px 13px;
    color: #f0dfe2;
    border: 1px solid transparent;
    border-radius: 13px;
    transition: .25s ease;
}

.nav a:hover,
.nav a.active {
    color: #fff6e8;
    border-color: #bd9870;
    background: linear-gradient(120deg, #865267, #593247);
    box-shadow: 0 7px 18px #160b123d;
    transform: translateX(3px);
}

.nav-icon {
    width: 25px;
    text-align: center;
    color: #e5c58e;
    font-size: 19px;
}

.premium {
    margin-top: auto;
    padding: 20px 15px;
    text-align: center;
    border: 1px solid #b99565;
    border-radius: 17px;
    background: linear-gradient(145deg, #593347, #291722);
    box-shadow: inset 0 1px #ffffff18, 0 10px 25px #0003;
}

.premium-icon {
    color: #e6c58e;
    font-size: 28px;
}

.premium h3 {
    margin: 8px 0;
    color: #f0d7ae;
    font-family: "Playfair Display", serif;
    font-size: 18px;
}

.premium p {
    color: #e0cbd0;
    font-size: 11px;
    line-height: 1.7;
}

.premium a {
    display: block;
    margin-top: 13px;
    padding: 11px 8px;
    color: #38212a;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 800;
    background: linear-gradient(135deg, #f2dfb9, #c49b65);
    transition: .2s;
}

.premium a:hover {
    transform: translateY(-2px);
    filter: brightness(1.05);
}

.logout {
    margin-top: 17px;
    padding: 12px;
    color: #e9b9bd;
    text-align: center;
    font-size: 13px;
    border-radius: 10px;
    transition: .2s;
}

.logout:hover {
    color: white;
    background: #ffffff12;
}

/* MAIN */

.main {
    width: 100%;
    max-width: 1800px;
    min-width: 0;
    margin: 0 auto;
    padding: 30px;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 27px;
}

.welcome {
    display: flex;
    align-items: center;
    gap: 17px;
}

.avatar {
    width: 65px;
    height: 65px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #fff0e6;
    font-size: 27px;
    border-radius: 50%;
    background: linear-gradient(145deg, #c58b99, #67364d);
    border: 3px solid white;
    outline: 2px solid var(--champagne);
    box-shadow: 0 7px 20px #65334a25;
}

h1, h2, h3, p {
    margin-top: 0;
}

.welcome h1 {
    margin-bottom: 7px;
    font-family: "Playfair Display", serif;
    font-size: clamp(23px, 2.4vw, 34px);
    font-weight: 600;
    color: var(--wine-dark);
}

.welcome p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
}

.date-chip {
    padding: 12px 17px;
    color: var(--wine);
    border: 1px solid #ead8d7;
    border-radius: 13px;
    background: #fffaf7;
    box-shadow: 0 5px 15px #6e49200b;
    font-size: 13px;
    white-space: nowrap;
}

.date-chip strong {
    color: #956a45;
}

/* HERO */

.hero {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    min-height: 165px;
    margin-bottom: 23px;
    padding: 29px 32px;
    color: #fff5f0;
    border: 1px solid #b99369;
    border-radius: 23px;
    background:
        radial-gradient(ellipse at 90% 100%, #b87d8b55, transparent 45%),
        radial-gradient(ellipse at 10% 0%, #805066, transparent 55%),
        linear-gradient(110deg, #492236, #2c1724);
    box-shadow: 0 15px 35px #49223620, inset 0 1px #ffffff18;
}

.hero::before {
    content: "";
    position: absolute;
    z-index: -1;
    width: 260px;
    height: 260px;
    right: 8%;
    top: -145px;
    border: 1px solid #e9d1a344;
    border-radius: 50%;
    box-shadow: 0 0 0 22px #e9d1a310, 0 0 0 44px #e9d1a308;
}

.hero::after {
    content: "✧";
    position: absolute;
    right: 35px;
    top: -43px;
    color: #e5c48a40;
    font-size: 185px;
    pointer-events: none;
}

.hero-content {
    position: relative;
    z-index: 1;
}

.eyebrow {
    margin-bottom: 10px;
    color: #e9c997;
    font-size: 10px;
    letter-spacing: 3px;
}

.hero h2 {
    margin-bottom: 9px;
    color: #fff3e9;
    font-family: "Playfair Display", serif;
    font-size: clamp(24px, 2.3vw, 34px);
    font-weight: 500;
}

.hero p {
    margin-bottom: 0;
    color: #e8d2d5;
    font-size: 13px;
    line-height: 1.7;
}

.hero-link {
    position: relative;
    z-index: 2;
    flex-shrink: 0;
    padding: 13px 18px;
    color: #38212a;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    background: linear-gradient(135deg, #f3e0bd, #c59b67);
    box-shadow: 0 6px 18px #0004;
    transition: .25s;
}

.hero-link:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px #0005;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 24px;
}

.stat {
    position: relative;
    overflow: hidden;
    min-height: 137px;
    padding: 20px 17px;
    border: 1px solid #fff;
    border-radius: 19px;
    background: linear-gradient(145deg, #fffdfb, #f7eae8);
    box-shadow: var(--shadow);
    transition: .25s;
}

.stat::after {
    content: "";
    position: absolute;
    width: 90px;
    height: 90px;
    right: -38px;
    bottom: -45px;
    border: 1px solid #d8b4b72b;
    border-radius: 50%;
}

.stat:hover {
    transform: translateY(-5px);
    border-color: #d9b8a6;
    box-shadow: 0 16px 30px #65334a1b;
}

.stat-top {
    display: flex;
    align-items: center;
    gap: 12px;
}

.stat-icon {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #fff8f0;
    font-size: 22px;
    border-radius: 15px;
    background: linear-gradient(145deg, #c68f9c, #714056);
    box-shadow: 0 5px 12px #713e552e;
}

.stat-label {
    margin-bottom: 7px;
    color: var(--muted);
    font-size: 11px;
}

.stat-number {
    color: var(--wine-dark);
    font-family: "Playfair Display", serif;
    font-size: 32px;
    line-height: 1;
}

.stat-note {
    margin: 12px 0 0 60px;
    color: #a08d8b;
    font-size: 10px;
}

/* CONTENT */

.content-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 265px;
    gap: 19px;
    align-items: start;
}

.card {
    min-width: 0;
    padding: 22px;
    border: 1px solid white;
    border-radius: 20px;
    background: linear-gradient(145deg, #fffdfb, #faf1ed);
    box-shadow: var(--shadow);
}

.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 13px;
    border-bottom: 1px solid var(--line);
}

.card-heading h2 {
    margin: 0;
    color: var(--wine-dark);
    font-family: "Playfair Display", serif;
    font-size: 21px;
    font-weight: 600;
}

.gold-link {
    padding: 9px 12px;
    color: var(--wine);
    border: 1px solid #ead8d7;
    border-radius: 9px;
    background: #fffaf7;
    font-size: 11px;
    font-weight: 700;
}

.gold-link:hover {
    background: var(--rose-light);
}

/* TABLE */

.table-wrap {
    overflow-x: auto;
    border-radius: 12px;
}

table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 9px;
    font-size: 12px;
}

thead th {
    padding: 9px 10px 12px;
    color: #927e82;
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .05em;
    text-transform: uppercase;
    white-space: nowrap;
}

tbody tr {
    transition: .2s;
}

tbody tr:hover {
    filter: drop-shadow(0 5px 8px #6c4a2010);
}

td {
    padding: 14px 10px;
    vertical-align: middle;
    background: #fffaf7;
    border-top: 1px solid #f0e3e0;
    border-bottom: 1px solid #f0e3e0;
}

td:first-child {
    border-left: 1px solid #f0e3e0;
    border-radius: 13px 0 0 13px;
}

td:last-child {
    border-right: 1px solid #f0e3e0;
    border-radius: 0 13px 13px 0;
}

.client-name {
    color: #49313b;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.subtext {
    margin-top: 5px;
    color: #a18d8d;
    font-size: 10px;
}

.service-name {
    color: #563447;
    font-weight: 700;
}

.worker {
    color: #926b54;
    white-space: nowrap;
}

.status {
    display: inline-block;
    padding: 7px 9px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.status.pending {
    color: #99651f;
    background: #fff0d7;
}

.status.confirmed {
    color: #38754a;
    background: #e5f1e3;
}

.status.cancelled {
    color: #b24755;
    background: #fce7e9;
}

.status-form {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 105px;
}

.status-form select {
    width: 100%;
    max-width: 130px;
    padding: 7px;
    color: #654d56;
    border: 1px solid #ead8d7;
    border-radius: 8px;
    background: #fffdfb;
    cursor: pointer;
    outline: none;
}

.status-form select:focus {
    border-color: var(--rose);
    box-shadow: 0 0 0 3px #c58b9925;
}

.status-form button {
    padding: 8px 10px;
    color: white;
    border: 0;
    border-radius: 8px;
    background: linear-gradient(135deg, #87536a, #57283b);
    cursor: pointer;
    font-size: 10px;
    font-weight: 800;
    transition: .2s;
}

.status-form button:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 12px #57283b35;
}

.message, .error {
    padding: 13px 15px;
    margin-bottom: 18px;
    border-radius: 12px;
    font-size: 13px;
}

.message {
    color: #285c35;
    border: 1px solid #b7d6b9;
    background: #eaf5e9;
}

.error {
    color: #9d3542;
    border: 1px solid #edc1c6;
    background: #fff0f1;
}

.empty {
    padding: 35px 15px;
    color: var(--muted);
    text-align: center;
    line-height: 1.8;
    border: 1px dashed #dfc5c4;
    border-radius: 15px;
    background: #fffaf7;
}

.empty-icon {
    margin-bottom: 8px;
    color: #bd8997;
    font-size: 37px;
}

.empty strong {
    color: var(--wine);
}

/* RIGHT SIDE */

.side-column {
    display: grid;
    gap: 18px;
}

.calendar {
    position: relative;
    overflow: hidden;
    color: #fff5f0;
    border: 1px solid #a97c77;
    background:
        radial-gradient(ellipse at 90% 0%, #b77f8c3b, transparent 45%),
        linear-gradient(145deg, #4b273a, #271722);
    box-shadow: 0 10px 25px #49223620;
}

.calendar .card-heading {
    border-bottom-color: #ffffff20;
}

.calendar .card-heading h2 {
    color: #f2d9bd;
}

.calendar-month {
    margin: 0 0 17px;
    color: #e8cbd0;
    text-align: center;
    font-family: "Playfair Display", serif;
    font-size: 18px;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 5px;
    text-align: center;
}

.calendar-grid span {
    display: grid;
    place-items: center;
    min-height: 29px;
    border-radius: 50%;
    font-size: 11px;
}

.calendar-grid .weekday {
    color: #e3c18c;
    font-size: 10px;
    font-weight: 700;
}

.calendar-grid .day {
    color: #f4e9e9;
    transition: .2s;
}

.calendar-grid .day:hover:not(.today) {
    background: #ffffff18;
}

.calendar-grid .today {
    color: #3d2030;
    font-weight: 800;
    background: linear-gradient(145deg, #f2dfbd, #c79b69);
    box-shadow: 0 3px 10px #c99b4a50;
}

.calendar-grid .blank {
    visibility: hidden;
}

/* PROMO */

.promo {
    position: relative;
    overflow: hidden;
    padding: 23px 19px;
    color: #fff4ef;
    border: 1px solid #b89569;
    border-radius: 19px;
    background:
        radial-gradient(circle at 100% 0%, #bd899b50, transparent 48%),
        linear-gradient(145deg, #67394f, #321b29);
    box-shadow: var(--shadow);
    transition: .25s;
}

.promo:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 30px #49223625;
}

.promo-icon {
    margin-bottom: 12px;
    color: #edcf9c;
    font-size: 27px;
}

.promo h3 {
    margin-bottom: 12px;
    font-family: "Playfair Display", serif;
    font-size: 22px;
    line-height: 1.35;
    font-weight: 500;
}

.promo p {
    color: #e7d1d5;
    font-size: 11px;
    line-height: 1.8;
}

.promo a {
    display: inline-block;
    padding: 11px 13px;
    color: #38212a;
    border-radius: 9px;
    font-size: 10px;
    font-weight: 800;
    background: linear-gradient(135deg, #f2dfbd, #c49a66);
    box-shadow: 0 5px 12px #0003;
    transition: .2s;
}

.promo a:hover {
    transform: translateY(-2px);
}

.footer {
    padding: 24px 5px 5px;
    color: #a18b8c;
    text-align: center;
    font-size: 10px;
    letter-spacing: .1em;
}

/* ANIMATION */

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.topbar, .hero, .stats, .content-grid {
    animation: appear .55s ease both;
}

.hero { animation-delay: .05s; }
.stats { animation-delay: .1s; }
.content-grid { animation-delay: .15s; }

/* RESPONSIVE */

@media (max-width: 1250px) {
    .main {
        padding: 22px;
    }

    .content-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .side-column {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .sidebar {
        position: relative;
        height: auto;
        padding: 15px;
        border-right: 0;
        border-bottom: 2px solid var(--champagne);
    }

    .brand {
        padding: 3px 0 15px;
    }

    .brand-name {
        font-size: 34px;
    }

    .brand-crown {
        font-size: 22px;
    }

    .nav {
        display: flex;
        gap: 7px;
        overflow-x: auto;
        padding-bottom: 6px;
    }

    .nav a {
        flex-shrink: 0;
        padding: 10px;
        font-size: 11px;
    }

    .nav-icon {
        width: auto;
        font-size: 16px;
    }

    .premium, .logout {
        display: none;
    }

    .main {
        padding: 16px 12px;
    }

    .topbar {
        align-items: flex-start;
    }

    .welcome {
        gap: 12px;
    }

    .welcome h1 {
        font-size: 21px;
    }

    .welcome p {
        font-size: 11px;
    }

    .avatar {
        width: 49px;
        height: 49px;
        font-size: 21px;
    }

    .date-chip {
        display: none;
    }

    .hero {
        padding: 23px 19px;
        align-items: flex-start;
        flex-direction: column;
    }

    .hero::after {
        right: -24px;
        font-size: 130px;
    }

    .hero-link {
        font-size: 10px;
        padding: 11px;
    }

    .stats {
        gap: 10px;
    }

    .stat {
        padding: 14px 11px;
        min-height: 115px;
    }

    .stat-icon {
        width: 38px;
        height: 38px;
        font-size: 18px;
    }

    .stat-number {
        font-size: 25px;
    }

    .stat-note {
        margin-left: 0;
    }

    .card {
        padding: 15px;
    }

    .side-column {
        grid-template-columns: 1fr;
    }

    .table-wrap {
        border: 1px solid #f0e3e0;
    }

    table {
        min-width: 760px;
    }

    .card-heading {
        align-items: flex-start;
    }
}

@media (prefers-reduced-motion: reduce) {
    html {
        scroll-behavior: auto;
    }

    .topbar, .hero, .stats, .content-grid {
        animation: none;
    }

    *, *::before, *::after {
        transition-duration: .01ms !important;
    }
}
</style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            <span class="brand-crown">♛</span>
            <div class="brand-name">LOKU</div>
            <div class="brand-sub">BUKURI &amp; STIL</div>
        </div>

        <nav class="nav">
            <a href="parukeri_panel.php" class="active">
                <span class="nav-icon">⌂</span>
                Paneli kryesor
            </a>

            <a href="#rezervimet">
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

            <a href="parukeri_sherbimet.php">
                <span class="nav-icon">◇</span>
                Shërbimet
            </a>
        </nav>

        <div class="premium">
            <div class="premium-icon">♕</div>
            <h3>LOKU PREMIUM</h3>
            <p>
                Organizo biznesin tënd dhe krijo një eksperiencë
                më të mirë për klientet.
            </p>
            <a href="#rezervimet">SHIKO REZERVIMET ✧</a>
        </div>

        <form method="post" action="parukeri_dil.php">
            <?= csrf_input() ?>
            <button type="submit" class="logout">⇥ &nbsp; Dil nga llogaria</button>
        </form>

    </aside>

    <main class="main">

        <header class="topbar">

            <div class="welcome">
                <div class="avatar">♛</div>

                <div>
                    <h1>
                        Mirë se erdhe,
                        <?= htmlspecialchars(
                            $emri_parukerise,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>!
                    </h1>

                    <p>
                        Menaxho rezervimet dhe organizo çdo ditë të biznesit tënd.
                    </p>
                </div>
            </div>

            <div class="date-chip">
                ✧ &nbsp;
                <strong><?= date("d.m.Y") ?></strong>
            </div>

        </header>

        <?php if ($mesazhi !== ""): ?>
            <div class="message">
                <?= htmlspecialchars($mesazhi, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <?php if ($gabim !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($gabim, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <section class="hero">

            <div class="hero-content">
                <div class="eyebrow">MIRË SE ERDHE NË LOKU</div>

                <h2>Bukuria jote. Stili yt. Zgjedhja jote.</h2>

                <p>
                    Rezervime të organizuara, shërbime të menaxhuara
                    dhe më shumë kohë për klientet e tua.
                </p>
            </div>

            <a href="#rezervimet" class="hero-link">
                SHIKO REZERVIMET &nbsp; →
            </a>

        </section>

        <section class="stats">

            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">▦</div>
                    <div>
                        <div class="stat-label">Rezervime sot</div>
                        <div class="stat-number"><?= $rezervime_sot ?></div>
                    </div>
                </div>
                <div class="stat-note">Rezervime jo të anuluara</div>
            </div>

            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">♙</div>
                    <div>
                        <div class="stat-label">Punëtore aktive</div>
                        <div class="stat-number"><?= $total_punetore ?></div>
                    </div>
                </div>
                <div class="stat-note">Në ekipin tënd</div>
            </div>

            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">◇</div>
                    <div>
                        <div class="stat-label">Shërbime</div>
                        <div class="stat-number"><?= $total_sherbime ?></div>
                    </div>
                </div>
                <div class="stat-note">Në listën tënde</div>
            </div>

            <div class="stat">
                <div class="stat-top">
                    <div class="stat-icon">✧</div>
                    <div>
                        <div class="stat-label">Rezervime këtë muaj</div>
                        <div class="stat-number"><?= $total_muaji ?></div>
                    </div>
                </div>
                <div class="stat-note">Pa përfshirë anulimet</div>
            </div>

        </section>

        <div class="content-grid">

            <section class="card" id="rezervimet">

                <div class="card-heading">
                    <h2>Rezervimet e fundit ✧</h2>
                    <a href="#rezervimet" class="gold-link">
                        Të gjitha ↓
                    </a>
                </div>

                <?php if ($rezervimet->num_rows === 0): ?>

                    <div class="empty">
                        <div class="empty-icon">◇</div>
                        <strong>Nuk ka ende rezervime</strong>
                        <p>Rezervimet e reja do të shfaqen këtu.</p>
                    </div>

                <?php else: ?>

                    <div class="table-wrap">
                        <table>

                            <thead>
                                <tr>
                                    <th>Klientja</th>
                                    <th>Shërbimi</th>
                                    <th>Punonjësja</th>
                                    <th>Data &amp; ora</th>
                                    <th>Statusi</th>
                                    <th>Veprimi</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php while ($r = $rezervimet->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <div class="client-name">
                                            <?= htmlspecialchars(
                                                $r["emri_klientit"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </div>

                                        <div class="subtext">
                                            <?= htmlspecialchars(
                                                $r["telefoni"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="service-name">
                                            <?= htmlspecialchars(
                                                $r["sherbimi"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </div>
                                    </td>

                                    <td class="worker">
                                        <?= htmlspecialchars(
                                            $r["emri_punetores"] ?? "Pa caktuar",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <td>
                                        <div>
                                            <?= htmlspecialchars(
                                                date(
                                                    "d.m.Y",
                                                    strtotime($r["data_rezervimit"])
                                                ),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </div>

                                        <div class="subtext">
                                            <?= htmlspecialchars(
                                                substr($r["ora_rezervimit"], 0, 5),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?php
                                        $klasa_statusit = "pending";
                                        $teksti_statusit = "Në pritje";

                                        if ($r["statusi"] === "Konfirmuar") {
                                            $klasa_statusit = "confirmed";
                                            $teksti_statusit = "Konfirmuar";
                                        } elseif ($r["statusi"] === "Anuluar") {
                                            $klasa_statusit = "cancelled";
                                            $teksti_statusit = "Anuluar";
                                        }
                                        ?>

                                        <span class="status <?= $klasa_statusit ?>">
                                            <?= $teksti_statusit ?>
                                        </span>
                                    </td>

                                    <td>
                                        <form
                                            class="status-form"
                                            method="POST"
                                            action="parukeri_panel.php#rezervimet"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    csrf_token(),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="rezervimi_id"
                                                value="<?= (int) $r["id"] ?>"
                                            >

                                            <select name="statusi" required>
                                                <option value="Ne pritje"
                                                    <?= $r["statusi"] === "Ne pritje"
                                                        ? "selected" : "" ?>>
                                                    Në pritje
                                                </option>

                                                <option value="Konfirmuar"
                                                    <?= $r["statusi"] === "Konfirmuar"
                                                        ? "selected" : "" ?>>
                                                    Konfirmuar
                                                </option>

                                                <option value="Anuluar"
                                                    <?= $r["statusi"] === "Anuluar"
                                                        ? "selected" : "" ?>>
                                                    Anuluar
                                                </option>
                                            </select>

                                            <button
                                                type="submit"
                                                name="ndrysho_statusin"
                                                value="1"
                                            >
                                                Ruaj ndryshimin
                                            </button>

                                        </form>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

            </section>

            <aside class="side-column">

                <section class="card calendar">

                    <div class="card-heading">
                        <h2>Kalendari</h2>
                        <span style="color:#e8c77f">✧</span>
                    </div>

                    <div class="calendar-month">
                        <?= $emrat_muajve[$numri_muajit] ?>
                        <?= $viti ?>
                    </div>

                    <div class="calendar-grid">

                        <?php foreach (["H", "M", "M", "E", "P", "S", "D"] as $d): ?>
                            <span class="weekday"><?= $d ?></span>
                        <?php endforeach; ?>

                        <?php for ($i = 1; $i < $dita_fillimit; $i++): ?>
                            <span class="blank">0</span>
                        <?php endfor; ?>

                        <?php for ($d = 1; $d <= $dite_muajit; $d++): ?>
                            <span class="day <?= $d === $dita_sot ? "today" : "" ?>">
                                <?= $d ?>
                            </span>
                        <?php endfor; ?>

                    </div>

                </section>

                <section class="promo">

                    <div class="promo-icon">♕ ✧</div>

                    <h3>Rrit biznesin tënd me LOKU</h3>

                    <p>
                        Menaxho rezervimet dhe shërbimet nga një vend i vetëm.
                        Krijo një eksperiencë më të mirë për klientet.
                    </p>

                    <a href="parukeri_sherbimet.php">
                        MENAXHO SHËRBIMET ✦
                    </a>

                </section>

            </aside>

        </div>

        <footer class="footer">
            LOKU · BUKURI &amp; STIL · PANELI I BIZNESIT
        </footer>

    </main>

</div>
</body>
</html>

<?php
$stmt->close();
?>
