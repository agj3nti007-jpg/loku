# LOKU security deployment notes

1. Copy `.env.example` to a secret-managed environment configuration; do not commit it.
2. Set `FORCE_HTTPS=1`, use a trusted TLS certificate, and keep the included HTTPS redirect/HSTS configuration enabled.
3. Create a dedicated MySQL account for the application. Do not use `root`; grant only the required database privileges and enable TLS (`DB_SSL=1`) with a trusted CA.
4. Keep `storage/` outside the web root when possible. If it must remain below the document root, the server must deny access to it.
5. The supplied archive has no dependency manifest, upload route, password-reset route, or admin schema. Those items are recorded as open in the security report until the missing product/infrastructure pieces are supplied.
