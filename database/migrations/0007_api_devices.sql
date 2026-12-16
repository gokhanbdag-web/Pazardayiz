CREATE TABLE pz_api_devices (
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 owner_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 public_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 revoked_at DATETIME(6) NULL,
 UNIQUE KEY uq_device_public_key(public_key),
 FOREIGN KEY(company_id,owner_id) REFERENCES pz_owner_accounts(company_id,id) ON DELETE CASCADE,
 FOREIGN KEY(company_id,account_id) REFERENCES pz_personnel_accounts(company_id,id) ON DELETE CASCADE,
 FOREIGN KEY(company_id,branch_id,warehouse_id) REFERENCES pz_auth_warehouses(company_id,branch_id,id)
) ENGINE=InnoDB;
CREATE TABLE pz_api_device_rate (
 device_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 window_id BIGINT UNSIGNED NOT NULL,
 hits INT UNSIGNED NOT NULL,
 FOREIGN KEY(device_id) REFERENCES pz_api_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE pz_api_device_nonces (
 device_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 nonce CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(device_id,nonce),
 KEY ix_device_expiry(device_id,expires_at),
 FOREIGN KEY(device_id) REFERENCES pz_api_devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;
