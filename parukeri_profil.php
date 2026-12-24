
<?php
require_once __DIR__ . "/config.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(404);
    exit("Parukeria nuk u gjet.");
}

$stmt = $conn->prepare(
    "SELECT id, emri, adresa, telefoni, qyteti
     FROM parukerite
     WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$parukeria = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$parukeria) {
    http_response_code(404);
    exit("Parukeria nuk u gjet.");
}

$parukeria_id = (int)$parukeria["id"];

$stmt = $conn->prepare(
    "SELECT id, emri, pershkrimi, cmimi, kohezgjatja_minuta
     FROM sherbimet
     WHERE parukeria_id = ?
     ORDER BY id DESC"
);

$stmt->bind_param("i", $parukeria_id);
$stmt->execute();

$result = $stmt->get_result();
$sherbimet = [];

while ($row = $result->fetch_assoc()) {
    $sherbimet[] = $row;
}

$stmt->close();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($parukeria["emri"]) ?> | LOKU</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #100d13;
    color: #fff;
}

header {
    padding: 22px 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #ffffff18;
}

.logo {
    font-size: 29px;
    font-weight: bold;
    color: #e9a5c5;
    letter-spacing: 3px;
}

.home {
    color: #fff;
    text-decoration: none;
}

.hero {
    padding: 75px 8%;
    background:
        radial-gradient(circle at 80% 20%, #793d6255, transparent 35%),
        linear-gradient(135deg, #211625, #100d13);
}

.hero h1 {
    font-size: clamp(30px, 5vw, 55px);
    margin-bottom: 15px;
}

.hero p {
    color: #d0c3d1;
    margin: 10px 0;
    font-size: 16px;
}

.container {
    padding: 45px 8%;
}

.section-title {
    font-size: 28px;
    margin-bottom: 25px;
    color: #f0b5d1;
}

.info {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 25px;
}

.info span {
    background: #ffffff12;
    padding: 12px 17px;
    border-radius: 10px;
    color: #f4dce8;
}

.services {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 20px;
}

.service {
    background: #211a26;
    padding: 25px;
    border: 1px solid #ffffff14;
    border-radius: 17px;
    transition: .25s;
}

.service:hover {
    transform: translateY(-5px);
    border-color: #d68eb2;
}

.service h3 {
    color: #f0b5d1;
    margin-bottom: 12px;
}

.service p {
    color: #c9bdcb;
    margin-bottom: 12px;
    line-height: 1.5;
}

.price {
    font-size: 19px;
    font-weight: bold;
    margin: 15px 0;
}

.book {
    display: inline-block;
    background: #b96591;
    color: white;
    padding: 11px 18px;
    border-radius: 9px;
    text-decoration: none;
    margin-top: 8px;
}

.book:hover {
    background: #d17eaa;
}

.empty {
    color: #c9bdcb;
    background: #211a26;
    padding: 25px;
    border-radius: 12px;
}

footer {
    text-align: center;
    padding: 25px;
    color: #a99bab;
    border-top: 1px solid #ffffff18;
}

@media(max-width:600px) {
    header {
        padding: 18px 5%;
    }

    .hero, .container {
        padding-left: 5%;
        padding-right: 5%;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">LOKU.</div>
    <a class="home" href="index.php">Kryefaqja</a>
</header>

<section class="hero">
    <h1>
        <?= htmlspecialchars($parukeria["emri"]) ?>
    </h1>

    <p>
        Zbulo shërbimet dhe rezervo kohën tënde.
    </p>

    <div class="info">
        <span>
            📍 <?= htmlspecialchars($parukeria["qyteti"] ?? "") ?>
        </span>

        <span>
            🏠 <?= htmlspecialchars($parukeria["adresa"] ?? "") ?>
        </span>

        <span>
            📞 <?= htmlspecialchars($parukeria["telefoni"] ?? "") ?>
        </span>
    </div>
</section>

<main class="container">

    <h2 class="section-title">Shërbimet tona</h2>

    <?php if (empty($sherbimet)): ?>

        <div class="empty">
            Kjo parukeri nuk ka regjistruar ende shërbime.
        </div>

    <?php else: ?>

        <div class="services">

            <?php foreach ($sherbimet as $s): ?>

                <div class="service">

                    <h3>
                        <?= htmlspecialchars($s["emri"]) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($s["pershkrimi"] ?? "") ?>
                    </p>

                    <div class="price">
                        <?= htmlspecialchars($s["cmimi"]) ?> lekë
                    </div>

                    <?php if (!empty($s["kohezgjatja_minuta"])): ?>
                        <p>
                            ⏱ <?= (int)$s["kohezgjatja_minuta"] ?> minuta
                        </p>
                    <?php endif; ?>

                    <a class="book"
                       href="rezervo.php?sherbimi=<?= urlencode($s["emri"]) ?>&parukeria_id=<?= $parukeria_id ?>">
                        Rezervo tani
                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<footer>
    © <?= date("Y") ?> LOKU. Të gjitha të drejtat e rezervuara.
</footer>

<?php include __DIR__ . "/chat_widget.php"; ?>

</body>
</html>
