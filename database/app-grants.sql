-- Replace `loku_app` and `loku` with deployment-specific names. Run as a
-- database administrator; never grant the application account ALL PRIVILEGES.
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`klientet` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`parukerite` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`parukeri_users` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`punetoret` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`sherbimet` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`oraret_parukerive` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`rezervimet` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`admin_users` TO 'loku_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON `loku`.`password_reset_tokens` TO 'loku_app'@'%';
