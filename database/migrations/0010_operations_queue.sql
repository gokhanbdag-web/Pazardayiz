CREATE TABLE pz_ops_control (
 id TINYINT UNSIGNED PRIMARY KEY CHECK (id=1),
 mode ENUM('stopped','running','draining') NOT NULL DEFAULT 'stopped',
 worker_seen_at DATETIME(6) NULL,
 scheduler_seen_at DATETIME(6) NULL
) ENGINE=InnoDB;
INSERT INTO pz_ops_control(id) VALUES (1);
CREATE TABLE pz_ops_source (
 company_id BIGINT UNSIGNED NOT NULL,
 source_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 public_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK(active IN (0,1)),
 last_sequence BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(company_id,source_id),
 CONSTRAINT fk_ops_source_company FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id)
) ENGINE=InnoDB;
CREATE TABLE pz_ops_inbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 source_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 event_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 sequence_no BIGINT UNSIGNED NOT NULL,
 reference_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 received_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 processed_at DATETIME(6) NULL,
 UNIQUE KEY uq_ops_inbox_scope(company_id,id),
 UNIQUE KEY uq_ops_inbox_event(company_id,source_id,event_id),
 UNIQUE KEY uq_ops_inbox_seq(company_id,source_id,sequence_no),
 CONSTRAINT fk_ops_inbox_source FOREIGN KEY(company_id,source_id) REFERENCES pz_ops_source(company_id,source_id)
) ENGINE=InnoDB;
CREATE TABLE pz_ops_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 inbox_id BIGINT UNSIGNED NOT NULL,
 receipt_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 published_at DATETIME(6) NULL,
 UNIQUE KEY uq_ops_outbox_scope(company_id,id),
 UNIQUE KEY uq_ops_outbox_inbox(company_id,inbox_id),
 CONSTRAINT fk_ops_outbox_inbox FOREIGN KEY(company_id,inbox_id) REFERENCES pz_ops_inbox(company_id,id)
) ENGINE=InnoDB;
CREATE TABLE pz_ops_receipt (
 company_id BIGINT UNSIGNED NOT NULL,
 outbox_id BIGINT UNSIGNED NOT NULL,
 receipt_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 published_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,outbox_id),
 CONSTRAINT fk_ops_receipt_outbox FOREIGN KEY(company_id,outbox_id) REFERENCES pz_ops_outbox(company_id,id)
) ENGINE=InnoDB;
CREATE TABLE pz_ops_schedule (
 company_id BIGINT UNSIGNED PRIMARY KEY,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK(active IN (0,1)),
 next_at DATETIME(6) NOT NULL,
 CONSTRAINT fk_ops_schedule_company FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id)
) ENGINE=InnoDB;
CREATE TABLE pz_ops_reconciliation (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 slot_at DATETIME(6) NOT NULL,
 checked_at DATETIME(6) NULL,
 mismatch_count BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_ops_recon_scope(company_id,id),
 UNIQUE KEY uq_ops_recon_slot(company_id,slot_at),
 CONSTRAINT fk_ops_recon_schedule FOREIGN KEY(company_id) REFERENCES pz_ops_schedule(company_id)
) ENGINE=InnoDB;
CREATE TABLE pz_ops_job (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('inbox','outbox','reconcile') NOT NULL,
 inbox_id BIGINT UNSIGNED NULL,
 outbox_id BIGINT UNSIGNED NULL,
 reconciliation_id BIGINT UNSIGNED NULL,
 state ENUM('ready','leased','retry','done','dead') NOT NULL DEFAULT 'ready',
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 CHECK(attempts<=5),
 available_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 lease_until DATETIME(6) NULL,
 lease_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
 error_code ENUM('handler_failed','lease_exhausted') NULL,
 CHECK((kind='inbox' AND inbox_id IS NOT NULL AND outbox_id IS NULL AND reconciliation_id IS NULL) OR (kind='outbox' AND inbox_id IS NULL AND outbox_id IS NOT NULL AND reconciliation_id IS NULL) OR (kind='reconcile' AND inbox_id IS NULL AND outbox_id IS NULL AND reconciliation_id IS NOT NULL)),
 CHECK((state='leased' AND lease_until IS NOT NULL AND lease_token IS NOT NULL) OR (state<>'leased' AND lease_until IS NULL AND lease_token IS NULL)),
 UNIQUE KEY uq_ops_job_inbox(company_id,inbox_id),
 UNIQUE KEY uq_ops_job_outbox(company_id,outbox_id),
 UNIQUE KEY uq_ops_job_recon(company_id,reconciliation_id),
 KEY ix_ops_job_ready(state,available_at,id),
 KEY ix_ops_job_lease(state,lease_until,id),
 KEY ix_ops_job_company(company_id,state),
 CONSTRAINT fk_ops_job_inbox FOREIGN KEY(company_id,inbox_id) REFERENCES pz_ops_inbox(company_id,id),
 CONSTRAINT fk_ops_job_outbox FOREIGN KEY(company_id,outbox_id) REFERENCES pz_ops_outbox(company_id,id),
 CONSTRAINT fk_ops_job_recon FOREIGN KEY(company_id,reconciliation_id) REFERENCES pz_ops_reconciliation(company_id,id)
) ENGINE=InnoDB;
