CREATE TABLE pz_admin_mfa (
 account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 
 secret_box VARBINARY(256) NOT NULL,
 last_counter BIGINT NOT NULL DEFAULT -1,
 failures INT UNSIGNED NOT NULL DEFAULT 0,
 blocked_until DATETIME(6) NULL,
 FOREIGN KEY(account_id) REFERENCES pz_admin_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE pz_admin_sessions ADD COLUMN mfa_verified TINYINT UNSIGNED NOT NULL DEFAULT 0 CHECK(mfa_verified IN (0,1)), ADD COLUMN csrf_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL;
CREATE TABLE pz_customer_mfa (
 account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 
 secret_box VARBINARY(256) NOT NULL,
 last_counter BIGINT NOT NULL DEFAULT -1,
 failures INT UNSIGNED NOT NULL DEFAULT 0,
 blocked_until DATETIME(6) NULL,
 FOREIGN KEY(account_id) REFERENCES pz_customer_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE pz_customer_sessions ADD COLUMN mfa_verified TINYINT UNSIGNED NOT NULL DEFAULT 0 CHECK(mfa_verified IN (0,1)), ADD COLUMN csrf_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL;
CREATE TABLE pz_owner_mfa (
 account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 secret_box VARBINARY(256) NOT NULL,
 last_counter BIGINT NOT NULL DEFAULT -1,
 failures INT UNSIGNED NOT NULL DEFAULT 0,
 blocked_until DATETIME(6) NULL,
 FOREIGN KEY(company_id,account_id) REFERENCES pz_owner_accounts(company_id,id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE pz_owner_sessions ADD COLUMN mfa_verified TINYINT UNSIGNED NOT NULL DEFAULT 0 CHECK(mfa_verified IN (0,1)), ADD COLUMN csrf_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL;
CREATE TABLE pz_personnel_mfa (
 account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 secret_box VARBINARY(256) NOT NULL,
 last_counter BIGINT NOT NULL DEFAULT -1,
 failures INT UNSIGNED NOT NULL DEFAULT 0,
 blocked_until DATETIME(6) NULL,
 FOREIGN KEY(company_id,account_id) REFERENCES pz_personnel_accounts(company_id,id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE pz_personnel_sessions ADD COLUMN mfa_verified TINYINT UNSIGNED NOT NULL DEFAULT 0 CHECK(mfa_verified IN (0,1)), ADD COLUMN csrf_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL;
