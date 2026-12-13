-- Narrow SQLite design fixture; not production migration.
PRAGMA foreign_keys=ON;
CREATE TABLE pool(tenant TEXT NOT NULL,id TEXT NOT NULL,epoch INTEGER NOT NULL CHECK(epoch>0),PRIMARY KEY(tenant,id));
CREATE TABLE allocation(tenant TEXT NOT NULL,id TEXT NOT NULL,pool_id TEXT NOT NULL,qty INTEGER NOT NULL CHECK(qty>0),PRIMARY KEY(tenant,id),FOREIGN KEY(tenant,pool_id) REFERENCES pool(tenant,id));
CREATE TABLE category(target TEXT NOT NULL,id TEXT NOT NULL,parent TEXT,version INTEGER NOT NULL CHECK(version>0),PRIMARY KEY(target,id),FOREIGN KEY(target,parent) REFERENCES category(target,id),CHECK(parent IS NULL OR parent<>id));
CREATE TABLE tariff(target TEXT NOT NULL,category_id TEXT NOT NULL,version INTEGER NOT NULL CHECK(version>0),rate_bp INTEGER NOT NULL CHECK(rate_bp BETWEEN 0 AND 10000),PRIMARY KEY(target,category_id,version),FOREIGN KEY(target,category_id) REFERENCES category(target,id),CHECK(target<>'pazardayiz' OR rate_bp<=800));
CREATE TABLE snapshot(tenant TEXT NOT NULL,line TEXT NOT NULL,target TEXT NOT NULL,category_id TEXT NOT NULL,version INTEGER NOT NULL,PRIMARY KEY(tenant,line),FOREIGN KEY(target,category_id,version) REFERENCES tariff(target,category_id,version));
CREATE TRIGGER snapshot_immutable BEFORE UPDATE ON snapshot BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TRIGGER snapshot_no_delete BEFORE DELETE ON snapshot BEGIN SELECT RAISE(ABORT,'immutable'); END;
CREATE TABLE receipt(app TEXT NOT NULL,tenant TEXT NOT NULL,event TEXT NOT NULL,digest TEXT NOT NULL,PRIMARY KEY(app,tenant,event));
CREATE TABLE import_row(tenant TEXT NOT NULL,source TEXT NOT NULL,identity TEXT NOT NULL,digest TEXT NOT NULL,state TEXT NOT NULL CHECK(state IN ('accepted','quarantine')),target_ref TEXT,PRIMARY KEY(tenant,source,identity),CHECK((state='accepted' AND target_ref IS NOT NULL) OR (state='quarantine' AND target_ref IS NULL)));
