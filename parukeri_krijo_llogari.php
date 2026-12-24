<?php
require_once __DIR__ . "/config.php";

require_admin();

csrf_token();

$gabimi = "";
$suksesi = "";
$username = "";
$parukeria_zgjedhur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("admin_create_provider", 20, 3600);
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $gabimi = "Kërkesa nuk është e vlefshme. Rifresko faqen.";
    } else {
        $parukeria_id = filter_var(
            $_POST["parukeria_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";
        $parukeria_zgjedhur = $_POST["parukeria_id"] ?? "";

        if (
            !$parukeria_id ||
            !validate_username($username) ||
            !validate_password($password)
        ) {
            $gabimi = "Kontrollo parukerinë, emrin e përdoruesit dhe fjalëkalimin (minimumi 12 karaktere).";
        } else {
            $kontrollo = $conn->prepare(
                "SELECT id FROM parukerite WHERE id = ?"
            );

            $kontrollo->bind_param("i", $parukeria_id);
            $kontrollo->execute();

            $ekziston = $kontrollo->get_result()->num_rows > 0;
            $kontrollo->close();

            if (!$ekziston) {
                $gabimi = "Parukeria e zgjedhur nuk ekziston.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                try {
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

                    $suksesi = "Llogaria e parukerisë u krijua me sukses!";

                    $username = "";
                    $parukeria_zgjedhur = "";

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                } catch (mysqli_sql_exception $e) {
                    if ((int)$e->getCode() === 1062) {
                        $gabimi = "Ky emër përdoruesi është përdorur. Zgjidh një tjetër.";
                    } else {
                        $gabimi = "Nuk u krijua llogaria. Provo përsëri.";
                    }
                }
            }
        }
    }
}

$parukerite = $conn->query(
    "SELECT id, emri FROM parukerite ORDER BY emri"
);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>LOKU — Krijo llogari parukerie</title>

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
    margin: 0;
    padding: 0;
    box-sizing: border-box;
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
    overflow-x: hidden;
}

.kuti {
    width: 100%;
    max-width: 510px;
    padding: 42px 40px 35px;
    position: relative;
    overflow: hidden;
    background: rgba(255, 250, 246, .94);
    border: 1px solid #ffffffc9;
    border-radius: 28px;
    box-shadow:
        0 25px 70px #481b2b20,
        0 5px 20px #481b2b0d;
    animation: shfaq .8s ease both;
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
    font-size: 38px;
    font-weight: 800;
    letter-spacing: 6px;
    color: var(--bordo);
    margin-bottom: 25px;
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
    letter-spacing: 1.5px;
    margin-bottom: 17px;
}

h1 {
    font-family: "Playfair Display", serif;
    font-size: 34px;
    line-height: 1.25;
    color: var(--bordo);
    margin-bottom: 12px;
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

input,
select {
    width: 100%;
    height: 54px;
    padding: 0 15px;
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

input:focus,
select:focus {
    border-color: var(--roze);
    box-shadow: 0 0 0 4px #c987911c;
    background: white;
}

button {
    width: 100%;
    height: 56px;
    margin-top: 9px;
    border: none;
    border-radius: 13px;
    background: linear-gradient(110deg, #481b2b, #713449 65%, #a76577);
    color: var(--krem);
    font-family: inherit;
    font-size: 14px;
    font-weight: 800;
    letter-spacing: .5px;
    cursor: pointer;
    box-shadow: 0 9px 24px #481b2b30;
    transition: .3s;
}

button:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px #481b2b40;
    filter: brightness(1.12);
}

.gabim,
.mire {
    padding: 14px 15px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-size: 13px;
    line-height: 1.6;
}

.gabim {
    color: #8e3446;
    background: #fbe6e6;
    border: 1px solid #edc1c4;
}

.mire {
    color: #376c4a;
    background: #e7f4e9;
    border: 1px solid #c4e2ca;
}

.bosh {
    padding: 17px;
    border-radius: 13px;
    background: #f6ece8;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
    border: 1px solid #eadbd6;
}

.kthim {
    text-align: center;
    margin-top: 27px;
    padding-top: 22px;
    border-top: 1px solid #eadbd6;
}

.kthim a {
    color: #9b5868;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: .3s;
}

.kthim a:hover {
    color: var(--bordo);
}

.poshte {
    text-align: center;
    color: #a58d8e;
    font-size: 11px;
    margin-top: 25px;
    letter-spacing: .4px;
}

@media(max-width: 480px) {
    .kuti {
        padding: 34px 23px 29px;
        border-radius: 22px;
    }

    h1 {
        font-size: 29px;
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

    <div class="etiketa">MENAXHIMI I BIZNESEVE</div>

    <h1>Krijo llogari <span>parukerie</span></h1>

    <p class="pershkrimi">
        Krijo të dhënat e hyrjes për një parukeri të regjistruar
        dhe jepi mundësinë të menaxhojë aktivitetin e saj në LOKU.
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
    <?php endif; ?>

    <?php if ($parukerite->num_rows === 0): ?>

        <div class="bosh">
            Nuk ka ende parukeri të regjistruara në LOKU.
        </div>

    <?php else: ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <div class="grupi">
                <label for="parukeria_id">Zgjidh parukerinë</label>

                <select name="parukeria_id" id="parukeria_id" required>
                    <option value="">Zgjidh një parukeri</option>

                    <?php while ($p = $parukerite->fetch_assoc()): ?>
                        <option
                            value="<?= (int)$p["id"] ?>"
                            <?= (string)$parukeria_zgjedhur === (string)$p["id"] ? "selected" : "" ?>
                        >
                            <?= htmlspecialchars($p["emri"], ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="grupi">
                <label for="username">Emri i përdoruesit</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    minlength="3"
                    maxlength="50"
                    pattern="[a-zA-Z0-9_.-]+"
                    autocomplete="username"
                    placeholder="Krijo emrin e përdoruesit"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                    required
                >
            </div>

            <div class="grupi">
                <label for="password">Fjalëkalimi</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Vendos të paktën 8 karaktere"
                    required
                >
            </div>

            <button type="submit">
                KRIJO LLOGARINË →
            </button>

        </form>

    <?php endif; ?>

    <div class="kthim">
        <a href="admin.php">← Kthehu te paneli i administratorit</a>
    </div>

    <div class="poshte">
        © <?= date("Y") ?> LOKU. Të gjitha të drejtat e rezervuara.
    </div>

</div>

</body>
</html>
