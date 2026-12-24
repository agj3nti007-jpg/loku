<?php
require_once __DIR__ . "/config.php";
require_admin();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LOKU — Administrimi</title>
    <style>
        body { font-family: sans-serif; max-width: 52rem; margin: 3rem auto; padding: 1rem; }
        a, button { display: inline-block; margin: .5rem .5rem .5rem 0; padding: .7rem 1rem; }
        form { display: inline; }
    </style>
</head>
<body>
    <h1>Administrimi i LOKU</h1>
    <p>Administratori: <?= e($_SESSION["admin_username"] ?? "") ?></p>
    <p><a href="parukeri_krijo_llogari.php">Krijo llogari parukerie</a></p>
    <form method="post" action="logout.php">
        <?= csrf_input() ?>
        <button type="submit">Dil</button>
    </form>
</body>
</html>
