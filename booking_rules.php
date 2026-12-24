<?php
declare(strict_types=1);

/**
 * Parse a user-selected local date/time without allowing PHP to normalize an
 * invalid value silently.
 */
function booking_datetime(string $date, string $time): DateTimeImmutable
{
    $timezone = new DateTimeZone((string) env_value('APP_TIMEZONE', 'Europe/Tirane'));
    $value = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, $timezone);
    $errors = DateTimeImmutable::getLastErrors();

    if ($value === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $value->format('Y-m-d H:i') !== $date . ' ' . $time) {
        throw new InvalidArgumentException('Invalid booking date or time.');
    }

    return $value;
}

function booking_intervals_overlap(
    DateTimeImmutable $candidateStart,
    int $candidateDurationMinutes,
    DateTimeImmutable $existingStart,
    int $existingDurationMinutes
): bool {
    $candidateEnd = $candidateStart->modify('+' . max(1, $candidateDurationMinutes) . ' minutes');
    $existingEnd = $existingStart->modify('+' . max(1, $existingDurationMinutes) . ' minutes');

    return $candidateStart < $existingEnd && $candidateEnd > $existingStart;
}

/**
 * Choose the first worker with no overlapping non-cancelled reservation.
 * This pure function is shared by tests and the database-backed booking flow.
 */
function choose_available_worker(
    array $workers,
    array $reservations,
    DateTimeImmutable $candidateStart,
    int $candidateDurationMinutes
): ?int {
    foreach ($workers as $worker) {
        $workerId = (int) ($worker['id'] ?? 0);
        if ($workerId < 1) {
            continue;
        }

        $available = true;
        foreach ($reservations as $reservation) {
            if ((int) ($reservation['punetore_id'] ?? 0) !== $workerId) {
                continue;
            }

            $existingStart = booking_datetime(
                (string) ($reservation['data_rezervimit'] ?? $candidateStart->format('Y-m-d')),
                substr((string) ($reservation['ora_rezervimit'] ?? '00:00'), 0, 5)
            );

            if (booking_intervals_overlap(
                $candidateStart,
                $candidateDurationMinutes,
                $existingStart,
                (int) ($reservation['kohezgjatja_minuta'] ?? 30)
            )) {
                $available = false;
                break;
            }
        }

        if ($available) {
            return $workerId;
        }
    }

    return null;
}
