CREATE TABLE pz_privacy_records (
 company_id BIGINT UNSIGNED NOT NULL,
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 kind ENUM('contact','text_file') NOT NULL,
 expires_epoch BIGINT UNSIGNED NOT NULL,
 legal_hold BOOLEAN NOT NULL DEFAULT FALSE,
 nonce BINARY(24) NOT NULL,
 ciphertext BLOB NOT NULL,
 PRIMARY KEY(company_id,id),
 KEY ix_privacy_expiry(company_id,expires_epoch),
 FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE pz_privacy_events (
 company_id BIGINT UNSIGNED NOT NULL,
 event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 record_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 action ENUM('create','export','hold','release','erase','expire') NOT NULL,
 occurred_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 KEY ix_privacy_events_scope(company_id,record_id,event_id),
 FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
