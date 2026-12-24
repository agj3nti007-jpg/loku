# Tests

Run the fast booking-rule test from the repository root:

```powershell
php tests/booking_rules_test.php
```

The application is MySQL-backed, so end-to-end booking tests should run in CI
against a disposable MySQL 8 service configured with `database/schema.sql` and
the same `DB_*` environment variables used in production. The critical cases
are two simultaneous requests for one worker, back-to-back appointments, a
cancelled appointment, and a booking whose service belongs to another salon.
