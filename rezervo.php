
<?php
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/booking_rules.php";

$gabimi = "";
$suksesi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    reject_rate_limit("booking", 20, 3600);
    verify_csrf_or_fail();
}

$parukeria_id = filter_input(INPUT_GET, "parukeria_id", FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, "parukeria_id", FILTER_VALIDATE_INT);

$sherbimi_id = filter_input(INPUT_GET, "sherbimi_id", FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, "sherbimi_id", FILTER_VALIDATE_INT);

$sherbimi_emri = trim($_GET["sherbimi"] ?? $_POST["sherbimi"] ?? "");

$emri = trim($_POST["emri"] ?? "");
$telefoni = trim($_POST["telefoni"] ?? "");
$data = trim($_POST["data"] ?? "");
$ora = trim($_POST["ora"] ?? "");

$parukeria = null;
$sherbimi = null;
$kohezgjatja = 30;

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

if (!$parukeria_id || $parukeria_id < 1) {
    $gabimi = "Parukeria nuk u gjet.";
} else {
    $stmt = $conn->prepare(
        "SELECT id, emri, adresa, telefoni, qyteti
         FROM parukerite
         WHERE id = ?"
    );
    $stmt->bind_param("i", $parukeria_id);
    $stmt->execute();
    $parukeria = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$parukeria) {
        $gabimi = "Parukeria nuk u gjet.";
    }
}

/* Gjej shërbimin e zgjedhur */
if ($gabimi === "") {
    if ($sherbimi_id) {
        $stmt = $conn->prepare(
            "SELECT id, emri, cmimi, kohezgjatja_minuta
             FROM sherbimet
             WHERE id = ? AND parukeria_id = ?
             LIMIT 1"
        );
        $stmt->bind_param("ii", $sherbimi_id, $parukeria_id);
    } elseif ($sherbimi_emri !== "") {
        $stmt = $conn->prepare(
            "SELECT id, emri, cmimi, kohezgjatja_minuta
             FROM sherbimet
             WHERE emri = ? AND parukeria_id = ?
             LIMIT 1"
        );
        $stmt->bind_param("si", $sherbimi_emri, $parukeria_id);
    } else {
        $stmt = null;
        $gabimi = "Zgjidh fillimisht një shërbim.";
    }

    if ($stmt) {
        $stmt->execute();
        $sherbimi = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$sherbimi) {
            $gabimi = "Shërbimi nuk u gjet në këtë parukeri.";
        } else {
            $sherbimi_id = (int)$sherbimi["id"];
            $sherbimi_emri = $sherbimi["emri"];
            $kohezgjatja = max(1, (int)($sherbimi["kohezgjatja_minuta"] ?? 30));
        }
    }
}

/* Përpunimi i rezervimit */
if ($_SERVER["REQUEST_METHOD"] === "POST" && $gabimi === "") {
    if (!validate_text($emri, 100) || !validate_phone($telefoni) || $data === "" || $ora === "") {
        $gabimi = "Plotëso të gjitha fushat për të vazhduar.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) ||
              !preg_match('/^\d{2}:\d{2}$/', $ora) ||
              !in_array((int) substr($ora, 0, 2), range(0, 23), true) ||
              !in_array((int) substr($ora, 3, 2), range(0, 59), true)) {
        $gabimi = "Data ose ora nuk është e vlefshme.";
    } elseif (strtotime($data) === false || strtotime($data) < strtotime(date("Y-m-d"))) {
        $gabimi = "Zgjidh një datë të vlefshme në të ardhmen.";
    } else {

        $candidateStart = booking_datetime($data, $ora);
        $dita = (int)date("N", strtotime($data));

        $ditet = [
            1 => ["e hënë", "hënë", "hene", "monday", "1"],
            2 => ["e martë", "martë", "marte", "tuesday", "2"],
            3 => ["e mërkurë", "mërkurë", "merkure", "wednesday", "3"],
            4 => ["e enjte", "enjte", "thursday", "4"],
            5 => ["e premte", "premte", "friday", "5"],
            6 => ["e shtunë", "shtunë", "shtune", "saturday", "6"],
            7 => ["e diel", "diel", "sunday", "7"]
        ];

        $normalizo = function ($v) {
            $v = mb_strtolower(trim((string)$v), "UTF-8");
            return strtr($v, [
                "ë" => "e",
                "ç" => "c"
            ]);
        };

        $stmt = $conn->prepare(
            "SELECT dita_javes, ora_hapjes, ora_mbylljes, pushim
             FROM oraret_parukerive
             WHERE parukeria_id = ?"
        );
        $stmt->bind_param("i", $parukeria_id);
        $stmt->execute();
        $oraret = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $orari = null;

        foreach ($oraret as $r) {
            $ditaDB = $normalizo($r["dita_javes"]);

            foreach ($ditet[$dita] as $emerDite) {
                if ($ditaDB === $normalizo($emerDite)) {
                    $orari = $r;
                    break 2;
                }
            }
        }

        if (!$orari) {
            $gabimi = "Nuk u gjet orari i punës për këtë ditë.";
        } elseif ((int)$orari["pushim"] === 1 ||
                  strtolower((string)$orari["pushim"]) === "po") {
            $gabimi = "Parukeria është pushim në këtë ditë.";
        } else {

            $fillimi = $candidateStart->getTimestamp();
            $mbarimi = $fillimi + ($kohezgjatja * 60);
            $hapja = strtotime($data . " " . $orari["ora_hapjes"]);
            $mbyllja = strtotime($data . " " . $orari["ora_mbylljes"]);

            if ($fillimi < $hapja || $mbarimi > $mbyllja) {
                $gabimi = "Kjo orë është jashtë orarit të punës së parukerisë.";
            } elseif ($data === date("Y-m-d") && $fillimi <= time()) {
                $gabimi = "Zgjidh një orë që nuk ka kaluar.";
            }
        }

        /* Gjej një punonjës aktiv dhe të lirë */
        if ($gabimi === "") {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT id
                 FROM punetoret
                 WHERE parukeria_id = ? AND aktive = 1
                 ORDER BY id ASC
                 FOR UPDATE"
            );
            $stmt->bind_param("i", $parukeria_id);
            $stmt->execute();
            $punetoret = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $punetore_id = null;

            foreach ($punetoret as $punetore) {
                $idPunetore = (int)$punetore["id"];

                $stmt = $conn->prepare(
                    "SELECT r.ora_rezervimit, r.data_rezervimit,
                            COALESCE(r.kohezgjatja_minuta, s.kohezgjatja_minuta, 30) AS minuta
                     FROM rezervimet r
                     LEFT JOIN sherbimet s ON s.id = r.sherbimi_id
                     WHERE r.parukeria_id = ?
                       AND r.punetore_id = ?
                       AND r.data_rezervimit = ?
                       AND r.statusi <> 'Anuluar'"
                );

                $stmt->bind_param("iis", $parukeria_id, $idPunetore, $data);
                $stmt->execute();
                $rezervimetEkzistuese = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                $iLire = true;

                foreach ($rezervimetEkzistuese as $rez) {
                    $existingStart = booking_datetime(
                        (string) $rez["data_rezervimit"],
                        substr((string) $rez["ora_rezervimit"], 0, 5)
                    );

                    if (booking_intervals_overlap(
                        $candidateStart,
                        $kohezgjatja,
                        $existingStart,
                        (int) $rez["minuta"]
                    )) {
                        $iLire = false;
                        break;
                    }
                }

                if ($iLire) {
                    $punetore_id = $idPunetore;
                    break;
                }
            }

            if (!$punetore_id) {
                $gabimi = "Nuk ka punonjës të lirë në këtë orar. Provo një orë tjetër.";
                $conn->rollback();
            } else {

                try {
                    $statusi = "Ne pritje";
                    $cmimi = (float) $sherbimi["cmimi"];

                    $stmt = $conn->prepare(
                        "INSERT INTO rezervimet
                         (emri_klientit, telefoni, sherbimi_id, sherbimi, cmimi,
                          kohezgjatja_minuta,
                          data_rezervimit, ora_rezervimit,
                          parukeria_id, statusi, punetore_id)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssisdissisi",
                        $emri,
                        $telefoni,
                        $sherbimi_id,
                        $sherbimi_emri,
                        $cmimi,
                        $kohezgjatja,
                        $data,
                        $ora,
                        $parukeria_id,
                        $statusi,
                        $punetore_id
                    );

                    if ($stmt->execute()) {
                        $suksesi = "Rezervimi u krye me sukses! Parukeria do të shqyrtojë kërkesën tënde.";
                        $conn->commit();
                    } else {
                        $gabimi = "Rezervimi nuk u ruajt. Provo përsëri.";
                        $conn->rollback();
                    }

                    $stmt->close();

                } catch (Throwable $e) {
                    $conn->rollback();
                    $gabimi = "Ndodhi një gabim gjatë rezervimit. Provo përsëri.";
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
<title>LOKU | Rezervo</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>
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
    font-family: "DM Sans", sans-serif;
    color: #392832;
    background:
        radial-gradient(circle at 10% 10%, #e7c3c74d, transparent 38%),
        radial-gradient(circle at 90% 90%, #c7839130, transparent 38%),
        linear-gradient(135deg, #fcf6f2, #f1e3e2);
}

.kuti {
    width: 100%;
    max-width: 510px;
    padding: 38px;
    border: 1px solid white;
    border-radius: 24px;
    background: #fffdfb;
    box-shadow: 0 25px 70px #57283a18;
}

.logo {
    margin-bottom: 20px;
    color: #702b40;
    font-family: "Playfair Display", serif;
    font-size: 38px;
    font-weight: 700;
    letter-spacing: 5px;
}

.logo span {
    color: #c78391;
}

h1 {
    margin-bottom: 10px;
    color: #421b2b;
    font-family: "Playfair Display", serif;
    font-size: 32px;
}

.pershkrimi {
    margin-bottom: 23px;
    color: #927f85;
    font-size: 13px;
    line-height: 1.7;
}

.info {
    padding: 15px;
    margin-bottom: 20px;
    border: 1px solid #eddee0;
    border-radius: 12px;
    background: #fbf5f0;
    font-size: 13px;
    line-height: 1.9;
}

label {
    display: block;
    margin: 17px 0 8px;
    color: #654a55;
    font-size: 12px;
    font-weight: 700;
}

input {
    width: 100%;
    height: 49px;
    padding: 0 14px;
    border: 1px solid #ead9dc;
    border-radius: 10px;
    outline: none;
    background: white;
    color: #392832;
    font: inherit;
    font-size: 13px;
}

input:focus {
    border-color: #c78391;
    box-shadow: 0 0 0 3px #c783911f;
}

button {
    width: 100%;
    height: 53px;
    margin-top: 25px;
    border: 0;
    border-radius: 11px;
    color: white;
    background: linear-gradient(110deg, #9d536b, #702b40, #4e2033);
    box-shadow: 0 8px 22px #702b4029;
    cursor: pointer;
    font-size: 13px;
    font-weight: 800;
    transition: .25s;
}

button:hover {
    transform: translateY(-2px);
    filter: brightness(1.1);
}

.mesazh {
    padding: 14px;
    margin-bottom: 18px;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.6;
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

.kthimi {
    display: block;
    margin-top: 22px;
    color: #702b40;
    text-align: center;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

@media(max-width: 480px) {
    .kuti {
        padding: 27px 21px;
    }

    h1 {
        font-size: 28px;
    }
}
</style>
</head>

<body>
<div class="kuti">

    <div class="logo">LOKU<span>.</span></div>

    <h1>Rezervo takimin</h1>

    <p class="pershkrimi">
        Plotëso të dhënat dhe cakto orarin tënd. Nuk ke nevojë të krijosh llogari.
    </p>

    <?php if ($gabimi !== ""): ?>
        <div class="mesazh gabim"><?= h($gabimi) ?></div>
    <?php endif; ?>

    <?php if ($suksesi !== ""): ?>

        <div class="mesazh mire"><?= h($suksesi) ?></div>

        <a class="kthimi" href="index.php">Kthehu te faqja kryesore</a>

    <?php elseif ($parukeria && $sherbimi): ?>

        <div class="info">
            <strong>Parukeria:</strong> <?= h($parukeria["emri"]) ?><br>
            <strong>Qyteti:</strong> <?= h($parukeria["qyteti"]) ?><br>
            <strong>Shërbimi:</strong> <?= h($sherbimi["emri"]) ?><br>
            <strong>Çmimi:</strong> <?= h($sherbimi["cmimi"]) ?> lekë<br>
            <strong>Kohëzgjatja:</strong> <?= $kohezgjatja ?> minuta
        </div>

        <form method="POST" action="rezervo.php">
            <?= csrf_input() ?>
            <input type="hidden" name="parukeria_id" value="<?= (int)$parukeria_id ?>">
            <input type="hidden" name="sherbimi_id" value="<?= (int)$sherbimi_id ?>">

            <label for="emri">Emri dhe mbiemri</label>
            <input
                type="text"
                id="emri"
                name="emri"
                maxlength="100"
                value="<?= h($emri) ?>"
                placeholder="Shkruaj emrin tënd"
                required
            >

            <label for="telefoni">Numri i telefonit</label>
            <input
                type="tel"
                id="telefoni"
                name="telefoni"
                maxlength="30"
                value="<?= h($telefoni) ?>"
                placeholder="Numri yt i telefonit"
                required
            >

            <label for="data">Data e rezervimit</label>
            <input
                type="date"
                id="data"
                name="data"
                min="<?= date("Y-m-d") ?>"
                value="<?= h($data) ?>"
                required
            >

            <label for="ora">Ora e rezervimit</label>
            <input
                type="time"
                id="ora"
                name="ora"
                value="<?= h($ora) ?>"
                required
            >

            <button type="submit">✧ KONFIRMO REZERVIMIN</button>
        </form>

    <?php endif; ?>

    <a class="kthimi" href="<?= $parukeria ? 'parukeri_profil.php?id=' . (int)$parukeria_id : 'index.php' ?>">
        ← Kthehu te parukeria
    </a>

</div>
</body>
</html>
