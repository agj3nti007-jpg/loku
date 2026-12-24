<?php
declare(strict_types=1);

putenv('APP_ENV=testing');
putenv('FORCE_HTTPS=0');
putenv('APP_STORAGE_DIR=' . __DIR__ . DIRECTORY_SEPARATOR . 'tmp-storage');

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'booking_rules.php';

function test_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$start = booking_datetime('2030-05-20', '10:00');
$backToBack = booking_datetime('2030-05-20', '10:30');
$overlapping = booking_datetime('2030-05-20', '10:15');

test_assert(
    !booking_intervals_overlap($start, 30, $backToBack, 30),
    'Back-to-back bookings must be allowed.'
);
test_assert(
    booking_intervals_overlap($start, 30, $overlapping, 30),
    'Overlapping bookings must be rejected.'
);

$workers = [['id' => 7], ['id' => 8]];
$reservations = [[
    'punetore_id' => 7,
    'data_rezervimit' => '2030-05-20',
    'ora_rezervimit' => '10:15:00',
    'kohezgjatja_minuta' => 30,
]];

test_assert(
    choose_available_worker($workers, $reservations, $start, 30) === 8,
    'The first free worker should be selected.'
);

$reservations[] = [
    'punetore_id' => 8,
    'data_rezervimit' => '2030-05-20',
    'ora_rezervimit' => '10:00:00',
    'kohezgjatja_minuta' => 30,
];

test_assert(
    choose_available_worker($workers, $reservations, $start, 30) === null,
    'No worker should be selected when every worker overlaps.'
);

$invalidDateRejected = false;
try {
    booking_datetime('2030-02-30', '10:00');
} catch (InvalidArgumentException) {
    $invalidDateRejected = true;
}
test_assert($invalidDateRejected, 'Invalid calendar dates must be rejected.');

echo "booking_rules_test: passed\n";
