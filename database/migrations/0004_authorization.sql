CREATE TABLE pz_auth_branches (
 company_id BIGINT UNSIGNED NOT NULL,
 id BIGINT UNSIGNED NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK(active IN (0,1)),
 PRIMARY KEY(company_id,id),
 FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id)
) ENGINE=InnoDB;
CREATE TABLE pz_auth_warehouses (
 company_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 id BIGINT UNSIGNED NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK(active IN (0,1)),
 PRIMARY KEY(company_id,branch_id,id),
 FOREIGN KEY(company_id,branch_id) REFERENCES pz_auth_branches(company_id,id)
) ENGINE=InnoDB;
CREATE TABLE pz_auth_roles (
 company_id BIGINT UNSIGNED NOT NULL,
 id BIGINT UNSIGNED NOT NULL,
 active TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK(active IN (0,1)),
 PRIMARY KEY(company_id,id),
 FOREIGN KEY(company_id) REFERENCES pz_identity_companies(id)
) ENGINE=InnoDB;
CREATE TABLE pz_auth_permissions (
 company_id BIGINT UNSIGNED NOT NULL,
 role_id BIGINT UNSIGNED NOT NULL,
 permission VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 PRIMARY KEY(company_id,role_id,permission),
 FOREIGN KEY(company_id,role_id) REFERENCES pz_auth_roles(company_id,id)
) ENGINE=InnoDB;
CREATE TABLE pz_auth_personnel_grants (
 company_id BIGINT UNSIGNED NOT NULL,
 account_id BIGINT UNSIGNED NOT NULL,
 role_id BIGINT UNSIGNED NOT NULL,
 branch_id BIGINT UNSIGNED NOT NULL,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 expires_at DATETIME(6) NOT NULL,
 PRIMARY KEY(company_id,account_id,role_id,branch_id,warehouse_id),
 FOREIGN KEY(company_id,account_id) REFERENCES pz_personnel_accounts(company_id,id) ON DELETE CASCADE,
 FOREIGN KEY(company_id,role_id) REFERENCES pz_auth_roles(company_id,id),
 FOREIGN KEY(company_id,branch_id,warehouse_id) REFERENCES pz_auth_warehouses(company_id,branch_id,id)
) ENGINE=InnoDB;
