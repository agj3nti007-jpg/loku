<?php
declare(strict_types=1);

putenv('APP_ENV=testing');
putenv('FORCE_HTTPS=0');
putenv('APP_STORAGE_DIR=' . __DIR__ . DIRECTORY_SEPARATOR . 'tmp-storage');

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';

if (!$conn instanceof mysqli) {
    throw new RuntimeException('Database connection is not configured.');
}

$requiredTables = [
    'klientet',
    'parukerite',
    'parukeri_users',
    'punetoret',
    'sherbimet',
    'oraret_parukerive',
    'rezervimet',
    'admin_users',
    'password_reset_tokens',
];

foreach ($requiredTables as $table) {
    $quoted = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$quoted}'");
    if (!$result || $result->num_rows !== 1) {
        throw new RuntimeException("Missing table: {$table}");
    }
}

$suffix = bin2hex(random_bytes(4));
$salonName = 'CI Salon ' . $suffix;
$serviceName = 'CI Service ' . $suffix;
$workerName = 'CI Worker ' . $suffix;

$conn->begin_transaction();
try {
    $stmt = $conn->prepare(
        'INSERT INTO parukerite (emri, qyteti, adresa, telefoni) VALUES (?, ?, ?, ?)'
    );
    $city = 'Test';
    $address = 'Test address';
    $phone = '+355000000';
    $stmt->bind_param('ssss', $salonName, $city, $address, $phone);
    $stmt->execute();
    $salonId = $conn->insert_id;
    $stmt->close();

    $stmt = $conn->prepare(
        'INSERT INTO sherbimet (parukeria_id, emri, pershkrimi, cmimi, kohezgjatja_minuta) VALUES (?, ?, ?, ?, ?)'
    );
    $description = 'CI test service';
    $price = 100.00;
    $duration = 30;
    $stmt->bind_param('issdi', $salonId, $serviceName, $description, $price, $duration);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare(
        'INSERT INTO punetoret (parukeria_id, emri, aktive) VALUES (?, ?, 1)'
    );
    $stmt->bind_param('is', $salonId, $workerName);
    $stmt->execute();
    $workerId = $conn->insert_id;
    $stmt->close();

    $conn->commit();
} catch (Throwable $exception) {
    $conn->rollback();
    throw $exception;
}

$second = new mysqli(
    (string) env_value('DB_HOST'),
    (string) env_value('DB_USER'),
    (string) env_value('DB_PASS'),
    (string) env_value('DB_NAME'),
    (int) env_value('DB_PORT', '3306')
);
$second->set_charset('utf8mb4');

try {
    $conn->begin_transaction();
    $stmt = $conn->prepare(
        'SELECT id FROM punetoret WHERE id = ? AND parukeria_id = ? FOR UPDATE'
    );
    $stmt->bind_param('ii', $workerId, $salonId);
    $stmt->execute();
    $stmt->close();

    $second->query('SET SESSION innodb_lock_wait_timeout = 1');
    $second->begin_transaction();
    $blocked = false;
    try {
        $stmt = $second->prepare(
            'SELECT id FROM punetoret WHERE id = ? AND parukeria_id = ? FOR UPDATE'
        );
        $stmt->bind_param('ii', $workerId, $salonId);
        $stmt->execute();
    } catch (mysqli_sql_exception $exception) {
        $blocked = (int) $exception->getCode() === 1205;
    }

    if (!$blocked) {
        throw new RuntimeException('Worker row was not locked by the booking transaction.');
    }

    $second->rollback();
    $conn->rollback();
} finally {
    $stmt = $conn->prepare('DELETE FROM parukerite WHERE id = ?');
    $stmt->bind_param('i', $salonId);
    $stmt->execute();
    $stmt->close();
    $second->close();
}

echo "database_smoke: passed\n";
