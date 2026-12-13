"""Narrow design checks. No live Hub, real trust, stock aggregate or MariaDB claim."""
from pathlib import Path
import sqlite3
import unittest

ROOT=Path(__file__).resolve().parents[1]

def admit(request, grant):
    fields={"app","sector","tenant","actor","device","store","connection","target",
            "capability","source_kind","version","authority_epoch","policy_revision"}
    if set(request)!=fields or set(grant)!=fields:
        return False
    if any(type(request[k]) is not type(grant[k]) or request[k]!=grant[k] for k in fields):
        return False
    if any(type(request[k]) is not int or request[k]<1 for k in ("version","authority_epoch","policy_revision")):
        return False
    if request["source_kind"] not in ("own_erp","web","external_erp"):
        return False
    if request["capability"]=="own_channel_publish":
        return request["source_kind"]=="own_erp" and request["target"]=="pazardayiz"
    return request["capability"] in ("source_read","source_export","source_import","source_sync")

class P07(unittest.TestCase):
    def setUp(self):
        self.db=sqlite3.connect(":memory:")
        self.addCleanup(self.db.close)
        self.db.executescript((ROOT/"contracts/07-relational-fixture.sql").read_text())
        self.db.execute("INSERT INTO pool VALUES ('A','p',1)")
        self.db.execute("INSERT INTO category VALUES ('pazardayiz','root',NULL,1)")
        self.db.execute("INSERT INTO category VALUES ('other','root',NULL,1)")
        self.db.execute("INSERT INTO tariff VALUES ('pazardayiz','root',1,800)")
        self.scope=dict(app="pz",sector="retail",tenant="A",actor="owner",device="d",
                        store="s",connection="c",target="pazardayiz",capability="own_channel_publish",
                        source_kind="own_erp",version=1,authority_epoch=1,policy_revision=1)
    def deny_sql(self, sql):
        with self.assertRaises(sqlite3.IntegrityError):
            self.db.execute(sql)
    def test_tenant_fk(self):
        self.db.execute("INSERT INTO allocation VALUES ('A','x','p',1)")
        self.deny_sql("INSERT INTO allocation VALUES ('B','x','p',1)")
    def test_quantity_epoch(self):
        self.deny_sql("INSERT INTO allocation VALUES ('A','x','p',0)")
        self.deny_sql("INSERT INTO pool VALUES ('A','bad',0)")
    def test_target_parent(self):
        self.db.execute("INSERT INTO category VALUES ('pazardayiz','child','root',1)")
        self.deny_sql("INSERT INTO category VALUES ('other','nested','child',1)")
        self.deny_sql("INSERT INTO category VALUES ('other','cycle','cycle',1)")
    def test_tariff_snapshot(self):
        self.db.execute("INSERT INTO snapshot VALUES ('A','line','pazardayiz','root',1)")
        self.deny_sql("UPDATE snapshot SET version=2")
        self.deny_sql("DELETE FROM snapshot")
        self.deny_sql("INSERT INTO snapshot VALUES ('A','wrong','other','root',1)")
        self.deny_sql("INSERT INTO tariff VALUES ('pazardayiz','root',2,801)")
        self.db.execute("INSERT INTO tariff VALUES ('other','root',1,900)")
    def test_receipt_identity(self):
        self.db.execute("INSERT INTO receipt VALUES ('pz','A','e','d1')")
        self.deny_sql("INSERT INTO receipt VALUES ('pz','A','e','d2')")
        self.db.execute("INSERT INTO receipt VALUES ('pz','B','e','d2')")
    def test_quarantine(self):
        self.db.execute("INSERT INTO import_row VALUES ('A','src','id','d','quarantine',NULL)")
        self.deny_sql("INSERT INTO import_row VALUES ('A','src','id2','d','accepted',NULL)")
        self.deny_sql("INSERT INTO import_row VALUES ('A','src','id3','d','quarantine','x')")
        self.deny_sql("INSERT INTO import_row VALUES ('A','src','id','changed','accepted','x')")
    def test_exact_scope(self):
        self.assertTrue(admit(self.scope,self.scope.copy()))
        for key,value in self.scope.items():
            with self.subTest(key=key):
                altered=dict(self.scope)
                altered[key]=value+1 if type(value) is int else value+"_wrong"
                self.assertFalse(admit(altered,self.scope))
    def test_wrong_source_and_target(self):
        for kind in ("web","external_erp"):
            wrong=dict(self.scope,source_kind=kind)
            self.assertFalse(admit(wrong,wrong.copy()))
        wrong=dict(self.scope,target="kuyumcu")
        self.assertFalse(admit(wrong,wrong.copy()))
    def test_source_capability_separate(self):
        for kind in ("own_erp","web","external_erp"):
            permitted=dict(self.scope,source_kind=kind,capability="source_read")
            self.assertTrue(admit(permitted,permitted.copy()))
            self.assertFalse(admit(dict(permitted,capability="source_sync"),permitted))
    def test_strict_version(self):
        for val in (True,0,"1"):
            wrong=dict(self.scope,version=val)
            self.assertFalse(admit(wrong,wrong.copy()))
        extra=dict(self.scope,secret="not allowed")
        self.assertFalse(admit(extra,extra.copy()))

if __name__=="__main__":
    unittest.main(verbosity=2)
