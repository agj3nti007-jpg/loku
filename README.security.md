# LOKU security deployment notes

1. Copy `.env.example` to a secret-managed environment configuration; do not commit it.
2. Initialize a new database with `database/schema.sql`; for an existing database, back it up and review `database/migrations/001_booking_integrity.sql` before applying it.
3. Create a dedicated MySQL account for the application. Do not use `root`; grant only the required database privileges from `database/app-grants.sql` and enable TLS (`DB_SSL=1`) with a trusted CA.
4. Set `FORCE_HTTPS=1`, use a trusted TLS certificate, and keep the included HTTPS redirect/HSTS configuration enabled.
5. Keep `storage/` outside the web root when possible. If it must remain below the document root, the server must deny access to it.
6. Run the fast booking-rule test with `php tests/booking_rules_test.php`. CI should add MySQL integration tests for concurrent bookings and schema migrations.
7. Password-reset delivery, email verification, and a production mail provider still need product/infrastructure integration.
