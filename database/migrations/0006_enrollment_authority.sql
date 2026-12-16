CREATE TABLE pz_mfa_enrollment_consumed (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 expires_at DATETIME(6) NOT NULL
) ENGINE=InnoDB;
