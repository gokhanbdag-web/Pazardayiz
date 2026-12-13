"""P07 v0.2 isolated executable transaction/design proof, not production."""
import json
import sqlite3
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
MODEL = json.loads((ROOT / "contracts/07-logical-model.json").read_text())
WIRE = json.loads((ROOT / "contracts/07-wire-contract.json").read_text())

class Denied(Exception):
    pass

def need(value):
    if not value:
        raise Denied("invalid context or state")

class Tx(unittest.TestCase):
    def setUp(self):
        self.db = sqlite3.connect(":memory:")
        self.addCleanup(self.db.close)
        self.db.executescript("""
        PRAGMA foreign_keys=ON;
        CREATE TABLE scope(tenant TEXT, id TEXT, writer TEXT, epoch INTEGER CHECK(epoch>0), physical INTEGER CHECK(physical>=0), PRIMARY KEY(tenant,id));
        CREATE TABLE allocation(tenant TEXT, id TEXT, scope TEXT, epoch INTEGER, qty INTEGER CHECK(qty>0), consumed INTEGER CHECK(consumed>=0 AND consumed<=qty), expires INTEGER, closed INTEGER CHECK(closed IN(0,1)), PRIMARY KEY(tenant,id), FOREIGN KEY(tenant,scope) REFERENCES scope(tenant,id));
        CREATE TABLE event(tenant TEXT, route TEXT, id TEXT, idem TEXT, digest TEXT, PRIMARY KEY(tenant,route,id), UNIQUE(tenant,route,idem));
        CREATE TABLE effect(tenant TEXT, route TEXT, id TEXT, PRIMARY KEY(tenant,route,id), FOREIGN KEY(tenant,route,id) REFERENCES event(tenant,route,id));
        CREATE TABLE intent(id TEXT PRIMARY KEY, checkout TEXT, currency TEXT, captured INTEGER CHECK(captured>=0));
        CREATE TABLE seller_order(tenant TEXT, id TEXT, checkout TEXT,currency TEXT, PRIMARY KEY(tenant,id));
        CREATE TABLE payment(tenant TEXT, ord TEXT, intent TEXT, amt INTEGER CHECK(amt>0), PRIMARY KEY(tenant,ord,intent), FOREIGN KEY(tenant,ord) REFERENCES seller_order(tenant,id), FOREIGN KEY(intent) REFERENCES intent(id));
        CREATE TABLE source(tenant TEXT, instance TEXT, rev INTEGER, active INTEGER, PRIMARY KEY(tenant,instance));
        CREATE TABLE batch(tenant TEXT, id TEXT, instance TEXT, rev INTEGER, preview TEXT, approved TEXT, cursor INTEGER, PRIMARY KEY(tenant,id), FOREIGN KEY(tenant,instance) REFERENCES source(tenant,instance));
        CREATE TABLE imported(tenant TEXT, instance TEXT, identity TEXT, digest TEXT, result TEXT, target TEXT, PRIMARY KEY(tenant,instance,identity), CHECK((result='accepted' AND target IS NOT NULL) OR (result='quarantine' AND target IS NULL)));
        CREATE TABLE receipt(tenant TEXT, batch TEXT, seq INTEGER, digest TEXT, PRIMARY KEY(tenant,batch,seq), FOREIGN KEY(tenant,batch) REFERENCES batch(tenant,id));
        INSERT INTO scope VALUES('A','s','pazardayiz_erp',1,10),('B','s','source_erp',3,10);
        INSERT INTO intent VALUES('i','co','TRY',1000);
        INSERT INTO seller_order VALUES('A','o','co','TRY'),('B','o','co','TRY'),('A','other','different','TRY');
        INSERT INTO source VALUES('A','src',1,1);
        INSERT INTO batch VALUES('A','b','src',1,'hash','hash',0);
        """)
    def allocate(self,t,writer,epoch,ident,qty):
        with self.db:
            row=self.db.execute("SELECT writer,epoch,physical FROM scope WHERE tenant=? AND id='s'",(t,)).fetchone()
            need(row is not None and row[:2]==(writer,epoch) and type(qty) is int and qty>0)
            total=self.db.execute("SELECT COALESCE(SUM(qty),0) FROM allocation WHERE tenant=? AND scope='s' AND closed=0",(t,)).fetchone()[0]
            need(total+qty<=row[2])
            self.db.execute("INSERT INTO allocation VALUES(?,?,'s',?,?,0,10,0)",(t,ident,epoch,qty))
    def close(self,t,ident,epoch,verified,outstanding):
        with self.db:
            need(verified is True and outstanding==0)
            cur=self.db.execute("UPDATE allocation SET closed=1 WHERE tenant=? AND id=? AND epoch=? AND closed=0 AND consumed=0",(t,ident,epoch))
            need(cur.rowcount==1)
    def event(self,t,route,e,key,digest,fail=False):
        with self.db:
            old=self.db.execute("SELECT idem,digest FROM event WHERE tenant=? AND route=? AND id=?",(t,route,e)).fetchone()
            if old:
                need(old==(key,digest))
                return "replay"
            self.db.execute("INSERT INTO event VALUES(?,?,?,?,?)",(t,route,e,key,digest))
            need(not fail)
            self.db.execute("INSERT INTO effect VALUES(?,?,?)",(t,route,e))
            return "accepted"
    def payment(self,t,o,amt):
        with self.db:
            row=self.db.execute("SELECT checkout,currency FROM seller_order WHERE tenant=? AND id=?",(t,o)).fetchone()
            cap=self.db.execute("SELECT checkout,currency,captured FROM intent WHERE id='i'").fetchone()
            used=self.db.execute("SELECT COALESCE(SUM(amt),0) FROM payment WHERE intent='i'").fetchone()[0]
            need(row==cap[:2] and type(amt) is int and 0<amt<=cap[2]-used)
            self.db.execute("INSERT INTO payment VALUES(?,?,'i',?)",(t,o,amt))
    def import_row(self,t,seq,identity,digest,result,target,fail=False):
        with self.db:
            b=self.db.execute("SELECT instance,rev,preview,approved,cursor FROM batch WHERE tenant=? AND id='b'",(t,)).fetchone()
            need(b is not None and b[2]==b[3])
            src=self.db.execute("SELECT rev,active FROM source WHERE tenant=? AND instance=?",(t,b[0])).fetchone()
            need(src==(b[1],1))
            old=self.db.execute("SELECT digest FROM receipt WHERE tenant=? AND batch='b' AND seq=?",(t,seq)).fetchone()
            if old:
                record=self.db.execute("SELECT digest,result,target FROM imported WHERE tenant=? AND instance=? AND identity=?",(t,b[0],identity)).fetchone()
                need(old==(digest,) and record==(digest,result,target))
                return "replay"
            need(seq==b[4]+1)
            self.db.execute("INSERT INTO imported VALUES(?,?,?,?,?,?)",(t,b[0],identity,digest,result,target))
            self.db.execute("INSERT INTO receipt VALUES(?,'b',?,?)",(t,seq,digest))
            need(not fail)
            self.db.execute("UPDATE batch SET cursor=? WHERE tenant=? AND id='b'",(seq,t))
            return "accepted"
    def test_model_references(self):
        names={x["name"] for x in MODEL["entities"]}
        self.assertEqual(len(names),len(MODEL["entities"]))
        self.assertTrue(all(x["child"] in names and x["parent"] in names for x in MODEL["relations"]))
        self.assertEqual(set(WIRE["source_kinds"].values()),{"pazardayiz_erp","kodpazar_stock","source_erp"})
        self.assertEqual(len(set(WIRE["methods"]) & set(WIRE["rights"])),0)
    def test_sole_writer_and_epoch(self):
        self.allocate("A","pazardayiz_erp",1,"a",6)
        for w,e in [("source_erp",1),("pazardayiz_erp",2)]:
            with self.assertRaises(Denied): self.allocate("A",w,e,"bad",1)
        self.allocate("B","source_erp",3,"a",10)
    def test_cap_and_close(self):
        self.allocate("A","pazardayiz_erp",1,"a",6)
        with self.assertRaises(Denied): self.allocate("A","pazardayiz_erp",1,"b",5)
        with self.assertRaises(Denied): self.close("A","a",1,False,0)
        with self.assertRaises(Denied): self.close("A","a",1,True,1)
        # Even expired allocation remains counted until verified close.
        with self.assertRaises(Denied): self.allocate("A","pazardayiz_erp",1,"b",5)
        self.close("A","a",1,True,0)
        self.allocate("A","pazardayiz_erp",1,"b",10)
    def test_event_replay_and_conflict(self):
        self.assertEqual(self.event("A","r","e","k","d"),"accepted")
        self.assertEqual(self.event("A","r","e","k","d"),"replay")
        with self.assertRaises(Denied): self.event("A","r","e","k","changed")
        with self.assertRaises(sqlite3.IntegrityError): self.event("A","r","e2","k","d")
        self.event("B","r","e","k","d")
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM effect").fetchone()[0],2)
    def test_event_atomic_failure(self):
        with self.assertRaises(Denied): self.event("A","r","e","k","d",True)
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM event").fetchone()[0],0)
        self.assertEqual(self.event("A","r","e","k","d"),"accepted")
    def test_capture_cap_across_sellers(self):
        self.payment("A","o",600)
        with self.assertRaises(Denied): self.payment("B","o",401)
        with self.assertRaises(Denied): self.payment("A","other",10)
        self.payment("B","o",400)
        self.assertEqual(self.db.execute("SELECT SUM(amt) FROM payment").fetchone()[0],1000)
    def test_migration_rollback_and_replay(self):
        with self.assertRaises(Denied): self.import_row("A",1,"x","d","accepted","target",True)
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM imported").fetchone()[0],0)
        self.assertEqual(self.db.execute("SELECT COUNT(*) FROM receipt").fetchone()[0],0)
        self.assertEqual(self.db.execute("SELECT cursor FROM batch").fetchone()[0],0)
        self.assertEqual(self.import_row("A",1,"x","d","accepted","target"),"accepted")
        self.assertEqual(self.import_row("A",1,"x","d","accepted","target"),"replay")
        with self.assertRaises(Denied): self.import_row("A",1,"x","changed","accepted","target")
    def test_migration_quarantine_and_scope(self):
        self.import_row("A",1,"x","d","quarantine",None)
        with self.assertRaises(sqlite3.IntegrityError): self.import_row("A",2,"y","d2","quarantine","invented")
        with self.assertRaises(Denied): self.import_row("B",1,"x","d","accepted","target")
        with self.assertRaises(Denied): self.import_row("A",3,"z","d3","accepted","target")
    def test_migration_revoke_and_preview(self):
        with self.db: self.db.execute("UPDATE source SET rev=2")
        with self.assertRaises(Denied): self.import_row("A",1,"x","d","accepted","target")
        with self.db:
            self.db.execute("UPDATE source SET rev=1")
            self.db.execute("UPDATE batch SET preview='changed'")
        with self.assertRaises(Denied): self.import_row("A",1,"x","d","accepted","target")
    def test_public_projection_and_archive_boundary(self):
        record={"offer_id":"o","price":"100.00","stock":1,"cost":"30","private_customer":"x","token":"secret"}
        projection={k:record[k] for k in ("offer_id","price","stock")}
        self.assertEqual(set(projection),{"offer_id","price","stock"})
        # This fixture models read-only local history, not OS/DB access enforcement.
        def archive(action,local_authorized,hub_online):
            return local_authorized and action in ("read","export")
        self.assertTrue(archive("export",True,False))
        self.assertFalse(archive("write",True,False))
        self.assertFalse(archive("read",False,True))
    def test_fiscal_unknown_never_retry(self):
        def retry(state,verified,same_context,unused):
            return state=="definitive_failure" and verified and same_context and unused
        self.assertFalse(retry("unknown",True,True,True))
        self.assertFalse(retry("definitive_failure",True,False,True))
        self.assertFalse(retry("definitive_failure",True,True,False))
        self.assertTrue(retry("definitive_failure",True,True,True))

if __name__=="__main__":
    unittest.main(verbosity=2)
