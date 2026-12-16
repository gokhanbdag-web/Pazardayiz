CREATE TABLE pz_identity_companies (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE pz_admin_accounts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 
 email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
 password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK (active IN (0,1)),
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_email (email)
) ENGINE=InnoDB;
CREATE TABLE pz_admin_sessions (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 
 expires_at DATETIME(6) NOT NULL,
 CONSTRAINT fk_admin_session_account FOREIGN KEY (account_id) REFERENCES pz_admin_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE pz_customer_accounts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 
 email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
 password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK (active IN (0,1)),
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_email (email)
) ENGINE=InnoDB;
CREATE TABLE pz_customer_sessions (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 
 expires_at DATETIME(6) NOT NULL,
 CONSTRAINT fk_customer_session_account FOREIGN KEY (account_id) REFERENCES pz_customer_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE pz_owner_accounts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
 password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK (active IN (0,1)),
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_email (company_id,email),
 UNIQUE KEY uq_scope (company_id,id),
 CONSTRAINT fk_owner_company FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id)
) ENGINE=InnoDB;
CREATE TABLE pz_owner_sessions (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 company_id BIGINT UNSIGNED NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 CONSTRAINT fk_owner_session_account FOREIGN KEY (company_id,account_id) REFERENCES pz_owner_accounts(company_id,id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE pz_personnel_accounts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
 password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK (active IN (0,1)),
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY uq_email (company_id,email),
 UNIQUE KEY uq_scope (company_id,id),
 CONSTRAINT fk_personnel_company FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id)
) ENGINE=InnoDB;
CREATE TABLE pz_personnel_sessions (
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 company_id BIGINT UNSIGNED NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 CONSTRAINT fk_personnel_session_account FOREIGN KEY (company_id,account_id) REFERENCES pz_personnel_accounts(company_id,id) ON DELETE CASCADE
) ENGINE=InnoDB;
