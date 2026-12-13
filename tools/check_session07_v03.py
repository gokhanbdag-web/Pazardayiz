"""Isolated P07 design probes, not production authentication, MariaDB or Hub."""
import json
import sqlite3
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
C = json.loads((ROOT / "contracts/07-design-v03.json").read_text())
BASE = json.loads((ROOT / "contracts/07-logical-model.json").read_text())
WIRE = json.loads((ROOT / "contracts/07-wire-contract.json").read_text())

class Denied(Exception):
    pass

def require(value):
    if not value:
        raise Denied("invalid scope or state")

def admit(request, grant, now):
    # Both inputs represent already verified contexts; not raw caller authority.
    keys = set(C["grant_fields"])
    if set(request) != keys or set(grant) != keys:
        return False
    if any(type(request[k]) is not type(grant[k]) or request[k] != grant[k] for k in keys):
        return False
    if any(type(grant[k]) is not int or grant[k] < 1 for k in ("revision", "expires")):
        return False
    if grant["active"] is not True or grant["expires"] <= now:
        return False
    if any(not isinstance(grant[k], str) or not grant[k] for k in keys - {"revision","expires","active","device"}):
        return False
    if grant["device"] is not None and (not isinstance(grant["device"],str) or not grant["device"]):
        return False
    if grant["source_kind"] not in C["source_kinds"] or grant["method"] not in C["methods"] or grant["right"] not in C["rights"]:
        return False
    if grant["source_kind"] == "own_erp" and not grant["device"]:
        return False
    return grant["right"] != "source_sync" or grant["method"] == "api_continuous"

class Design(unittest.TestCase):
    def setUp(self):
        self.db = sqlite3.connect(":memory:")
        self.addCleanup(self.db.close)
        self.db.executescript("""
        PRAGMA foreign_keys=ON;
        CREATE TABLE identity(tenant TEXT,store TEXT,instance TEXT,data_group TEXT,source_key TEXT,digest TEXT,result TEXT,target TEXT,
          PRIMARY KEY(tenant,store,instance,data_group,source_key),
          CHECK((result='accepted' AND target IS NOT NULL) OR (result='quarantine' AND target IS NULL)));
        CREATE TABLE cursor(scope TEXT PRIMARY KEY,seq INTEGER);
        CREATE TABLE event(scope TEXT,event_id TEXT,idem TEXT,digest TEXT,seq INTEGER,
          PRIMARY KEY(scope,event_id),UNIQUE(scope,idem),UNIQUE(scope,seq));
        CREATE TABLE effect(scope TEXT,event_id TEXT,PRIMARY KEY(scope,event_id),FOREIGN KEY(scope,event_id) REFERENCES event(scope,event_id));
        CREATE TABLE outbox(scope TEXT,event_id TEXT,PRIMARY KEY(scope,event_id),FOREIGN KEY(scope,event_id) REFERENCES effect(scope,event_id));
        CREATE TABLE allocation(tenant TEXT,id TEXT,currency TEXT,amount INTEGER,PRIMARY KEY(tenant,id,currency));
        CREATE TABLE refund(tenant TEXT,id TEXT,allocation_id TEXT,currency TEXT,amount INTEGER,state TEXT,PRIMARY KEY(tenant,id),
          FOREIGN KEY(tenant,allocation_id,currency) REFERENCES allocation(tenant,id,currency));
        CREATE TABLE proof(tenant TEXT,device TEXT,operation TEXT,amount INTEGER,used INTEGER,PRIMARY KEY(tenant,device,operation,amount),CHECK(used IN(0,1)));
        CREATE TABLE retry(tenant TEXT,device TEXT,operation TEXT,amount INTEGER,PRIMARY KEY(tenant,device,operation,amount),
          FOREIGN KEY(tenant,device,operation,amount) REFERENCES proof(tenant,device,operation,amount));
        INSERT INTO allocation VALUES('A','a','TRY',1000);
        INSERT INTO proof VALUES('A','device','op',1000,0);
        """)
        self.g = dict(app="pz",sector="retail",tenant="A",actor="owner",store="s",device="d",connection="c",
          target="pazardayiz",source_kind="own_erp",source_instance="src",source_version="1",
          method="file_once",right="source_import",data_group="sales",revision=1,expires=10,active=True)

    def imported(self,g,source_key,digest,result,target):
        # Stable key deliberately excludes source version, which remains in grant/approval.
        require(admit(g,g,1) and g["right"] == "source_import")
        key = tuple(g[k] for k in C["stable_source_identity"][:-1]) + (source_key,)
        with self.db:
            old = self.db.execute("SELECT digest,result,target FROM identity WHERE tenant=? AND store=? AND instance=? AND data_group=? AND source_key=?",key).fetchone()
            if old:
                require(old == (digest,result,target))
                return "duplicate" if result == "accepted" else "quarantine"
            self.db.execute("INSERT INTO identity VALUES(?,?,?,?,?,?,?,?)",key+(digest,result,target))
            return result

    def event(self,scope,e,k,d,seq,fail=False):
        require(type(seq) is int and seq>0)
        with self.db:
            old = self.db.execute("SELECT idem,digest,seq FROM event WHERE scope=? AND event_id=?",(scope,e)).fetchone()
            if old:
                require(old == (k,d,seq))
                return "replay"
            require(not self.db.execute("SELECT 1 FROM event WHERE scope=? AND idem=?",(scope,k)).fetchone())
            cur = self.db.execute("SELECT seq FROM cursor WHERE scope=?",(scope,)).fetchone()
            last = cur[0] if cur else 0
            if seq > last+1:
                return "pending"
            require(seq == last+1)
            self.db.execute("INSERT INTO event VALUES(?,?,?,?,?)",(scope,e,k,d,seq))
            self.db.execute("INSERT INTO effect VALUES(?,?)",(scope,e))
            require(not fail)
            self.db.execute("INSERT INTO outbox VALUES(?,?)",(scope,e))
            self.db.execute("INSERT INTO cursor VALUES(?,?) ON CONFLICT(scope) DO UPDATE SET seq=excluded.seq",(scope,seq))
            return "accepted"

    def refund(self,t,i,currency,amount):
        with self.db:
            cap=self.db.execute("SELECT amount FROM allocation WHERE tenant=? AND id='a' AND currency=?",(t,currency)).fetchone()
            used=self.db.execute("SELECT COALESCE(SUM(amount),0) FROM refund WHERE tenant=? AND allocation_id='a' AND currency=? AND state IN ('pending','confirmed')",(t,currency)).fetchone()[0]
            require(cap and type(amount) is int and 0<amount<=cap[0]-used)
            self.db.execute("INSERT INTO refund VALUES(?,?,'a',?,?,'pending')",(t,i,currency,amount))

    def retry(self,t,device,op,amount,state,verified):
        require(state=="definitive_failure" and verified is True)
        with self.db:
            row=self.db.execute("UPDATE proof SET used=1 WHERE tenant=? AND device=? AND operation=? AND amount=? AND used=0",(t,device,op,amount))
            require(row.rowcount==1)
            self.db.execute("INSERT INTO retry VALUES(?,?,?,?)",(t,device,op,amount))

    def test_erd(self):
        self.assertEqual(C["entities"],BASE["entities"])
        self.assertEqual(C["operations"],WIRE["operations"])
        keys={(r["child"],r["parent"],r["key"]) for r in C["relations"]}
        self.assertTrue(all((r["child"],r["parent"],r["key"]) in keys for r in BASE["relations"]))
        self.assertEqual(len(keys),len(C["relations"]))
        zones={e["name"]:e["zone"] for e in C["entities"]}
        for r in C["relations"]:
            self.assertEqual((r["child_zone"],r["parent_zone"]),(zones[r["child"]],zones[r["parent"]]))
            if zones[r["child"]]!=zones[r["parent"]]:
                self.assertEqual(r["kind"],"verified_reference")

    def test_source_methods_rights(self):
        for s in C["source_kinds"]:
            for m in C["methods"]:
                for r in C["rights"]:
                    g=dict(self.g,source_kind=s,method=m,right=r)
                    self.assertEqual(admit(g,g.copy(),1),r!="source_sync" or m=="api_continuous")

    def test_scope(self):
        self.assertTrue(admit(self.g,self.g.copy(),1))
        for k in C["grant_fields"]:
            altered=dict(self.g)
            altered[k]=False if k=="active" else 2 if k in ("revision","expires") else "wrong"
            self.assertFalse(admit(altered,self.g,1),k)

    def test_expiry_revocation(self):
        self.assertFalse(admit(self.g,self.g.copy(),10))
        for g in (dict(self.g,active=False),dict(self.g,revision=True),dict(self.g,device=None),dict(self.g,secret="bad")):
            self.assertFalse(admit(g,g.copy(),1))

    def test_stable_identity(self):
        self.assertEqual(self.imported(self.g,"row","d","accepted","local"),"accepted")
        newer=dict(self.g,source_version="2",revision=2)
        self.assertEqual(self.imported(newer,"row","d","accepted","local"),"duplicate")
        with self.assertRaises(Denied):
            self.imported(newer,"row","changed","accepted","local")
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM identity").fetchone()[0],1)

    def test_quarantine_scope(self):
        self.imported(self.g,"row","d","quarantine",None)
        self.assertEqual(self.imported(self.g,"row","d","quarantine",None),"quarantine")
        with self.assertRaises(Denied):
            self.imported(self.g,"row","d","accepted","invented")
        with self.assertRaises(sqlite3.IntegrityError):
            self.imported(self.g,"another","d","quarantine","invented")
        for k in ("tenant","store","source_instance","data_group"):
            self.imported(dict(self.g,**{k:"other"}),"row","d","accepted","local")
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM identity").fetchone()[0],5)

    def test_sequence(self):
        self.assertEqual(self.event("a","e2","k2","d2",2),"pending")
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM effect").fetchone()[0],0)
        self.assertEqual(self.event("a","e1","k1","d1",1),"accepted")
        self.assertEqual(self.event("a","e2","k2","d2",2),"accepted")
        self.assertEqual(self.event("a","e1","k1","d1",1),"replay")
        with self.assertRaises(Denied):
            self.event("a","e3","k1","d1",3)
        with self.assertRaises(Denied):
            self.event("a","e1","k1","changed",1)
        self.assertEqual(self.event("other","e1","k1","d1",1),"accepted")

    def test_outbox_atomic(self):
        with self.assertRaises(Denied):
            self.event("a","e","k","d",1,True)
        for table in ("event","effect","outbox","cursor"):
            self.assertEqual(self.db.execute("SELECT COUNT(*) FROM "+table).fetchone()[0],0)
        self.assertEqual(self.event("a","e","k","d",1),"accepted")

    def test_refund_cap(self):
        self.refund("A","r1","TRY",600)
        for t,c,a in (("A","TRY",401),("B","TRY",1),("A","USD",1)):
            with self.assertRaises(Denied):
                self.refund(t,"bad",c,a)
        self.refund("A","r2","TRY",400)
        self.assertEqual(self.db.execute("SELECT SUM(amount) FROM refund").fetchone()[0],1000)

    def test_fiscal_one_use(self):
        for ctx in (("A","device","op",1000,"unknown",True),("B","device","op",1000,"definitive_failure",True),("A","device","op",1001,"definitive_failure",True)):
            with self.assertRaises(Denied):
                self.retry(*ctx)
        self.retry("A","device","op",1000,"definitive_failure",True)
        with self.assertRaises(Denied):
            self.retry("A","device","op",1000,"definitive_failure",True)
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM retry").fetchone()[0],1)

if __name__=="__main__":
    unittest.main(verbosity=2)
