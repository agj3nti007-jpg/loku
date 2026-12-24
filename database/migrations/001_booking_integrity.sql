-- Apply once to an existing LOKU database after taking a backup.
-- Review and backfill sherbimi_id/cmimi/kohezgjatja_minuta before adding the
-- foreign keys if the existing database contains historical reservations.

ALTER TABLE rezervimet
    ADD COLUMN klient_id INT UNSIGNED NULL AFTER id,
    ADD COLUMN sherbimi_id INT UNSIGNED NULL AFTER telefoni,
    ADD COLUMN cmimi DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER sherbimi,
    ADD COLUMN kohezgjatja_minuta SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER cmimi,
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE rezervimet
    ADD INDEX ix_rezervimet_worker_time (parukeria_id, data_rezervimit, punetore_id, statusi),
    ADD INDEX ix_rezervimet_salon_time (parukeria_id, data_rezervimit, ora_rezervimit),
    ADD CONSTRAINT fk_rezervimet_klient FOREIGN KEY (klient_id) REFERENCES klientet (id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_rezervimet_sherbim FOREIGN KEY (sherbimi_id) REFERENCES sherbimet (id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_rezervimet_punetore FOREIGN KEY (punetore_id) REFERENCES punetoret (id) ON DELETE SET NULL;

ALTER TABLE oraret_parukerive
    ADD UNIQUE INDEX uq_oraret_parukeria_dita (parukeria_id, dita_javes);
