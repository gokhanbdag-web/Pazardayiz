"""Finite 001 design probes. Trusted contexts are fixtures, not live auth or production DDL."""
import copy
import json
import re
import unittest
from pathlib import Path
from decimal import Decimal
from datetime import datetime

ROOT = Path(__file__).resolve().parents[1]
C = json.loads((ROOT / "contracts/07-typed-contract.json").read_text())
OLD = json.loads((ROOT / "contracts/07-wire-contract.json").read_text())
MODEL = json.loads((ROOT / "contracts/07-design-v03.json").read_text())
class Denied(Exception):
    pass

def need(condition):
    if not condition:
        raise Denied("invalid or unauthorized")

def valid(kind, v):
    if kind.startswith("nullable_"):
        return v is None or valid(kind[9:], v)
    if kind in C["enums"]:
        return isinstance(v, str) and v in C["enums"][kind]
    if kind == "id":
        return isinstance(v, str) and bool(re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9_.:-]{0,127}", v))
    if kind == "digest":
        return isinstance(v, str) and bool(re.fullmatch(r"[0-9a-f]{64}", v))
    if kind == "currency":
        return isinstance(v, str) and bool(re.fullmatch(r"[A-Z]{3}", v))
    if kind in ("positive", "nonnegative", "bps"):
        return type(v) is int and (0 < v <= 2**63-1 if kind == "positive" else 0 <= v <= (10000 if kind == "bps" else 2**63-1))
    if kind == "bool":
        return type(v) is bool
    if kind in ("money", "quantity"):
        return isinstance(v, str) and bool(re.fullmatch(r"(0|[1-9][0-9]{0,17})(\.[0-9]{1,8})?", v)) and Decimal(v) > 0
    if kind in ("ids", "rights"):
        element = "id" if kind == "ids" else "right"
        return isinstance(v, list) and len(v) <= 1000 and all(valid(element, x) for x in v) and len(set(v)) == len(v) and (kind != "rights" or bool(v))
    return False

def shape(spec, obj):
    return isinstance(obj, dict) and set(obj) == set(spec) and all(valid(t, obj[k]) for k,t in spec.items())

def admit(op, envelope, payload, trusted):
    need(op in C["operations"])
    rule = C["operations"][op]
    need(shape(C["envelope"], envelope) and shape(rule["fields"], payload))
    need(trusted["verified"] is True and trusted["principal"] == rule["principal"])
    need(all(envelope[k] == trusted["scope"][k] for k in ("app","sector","tenant","actor","device","store","connection","target","capability","source_kind","version","authority_epoch","policy_revision")))
    need(envelope["capability"] == op)
    need(envelope["source_kind"] != "own_erp" or envelope["device"] is not None)
    if op == "migration.preview":
        need("source_read" in payload["rights"] and ("source_sync" not in payload["rights"] or payload["method"] == "api_continuous"))
    if op == "tariff.projection":
        need(payload["valid_to"] is None or payload["valid_from"] < payload["valid_to"])
        need(envelope["target"] != "pazardayiz" or payload["rate_bps"] <= 800)
    return "accepted"

class Stock:
    """Single-scope fixture. Quantity in exact integer unit quanta, no real concurrent DB."""
    def __init__(self):
        self.writer, self.epoch, self.physical = "pazardayiz_erp", 1, 10
        self.alloc, self.receipts, self.frozen = {}, {}, False
    def grant(self, writer, epoch, key, target, device, qty, expires):
        need(not self.frozen and (writer,epoch)==(self.writer,self.epoch) and key not in self.alloc and type(qty) is int and qty>0)
        need(qty + sum(a["remaining"] for a in self.alloc.values() if not a["closed"]) <= self.physical)
        self.alloc[key] = dict(target=target,device=device,remaining=qty,held=0,expires=expires,closed=False,cursor=0)
    def reserve(self,key,epoch,target,qty,now):
        a=self.alloc[key]
        need(not self.frozen and epoch==self.epoch and target==a["target"] and not a["closed"] and now<a["expires"] and type(qty) is int and 0<qty<=a["remaining"]-a["held"])
        a["held"]+=qty
    def settle(self,key,epoch,qty,consume):
        a=self.alloc[key]
        need(epoch==self.epoch and not a["closed"] and type(qty) is int and 0<qty<=a["held"])
        a["held"]-=qty
        if consume:
            a["remaining"]-=qty
            self.physical-=qty
        a["cursor"]+=1
    def close(self,key,epoch,target,device,cursor,digest,verified):
        a=self.alloc[key]
        identity=(epoch,target,device,cursor,digest)
        need(verified is True and epoch==self.epoch and target==a["target"] and device==a["device"])
        if key in self.receipts:
            need(self.receipts[key]==identity)
            return "replay"
        need(not a["closed"] and a["held"]==0 and cursor==a["cursor"] and valid("digest",digest))
        a["closed"]=True
        self.receipts[key]=identity
        return "accepted"

def tariff(rows,target,path,at,inherit_allowed):
    """path is verified leaf->root, inheritance explicitly authorized per edge."""
    need(path and len(set(path))==len(path))
    for i,category in enumerate(path):
        if i:
            need((path[i-1],category) in inherit_allowed)
        candidates=[r for r in rows if (r["target"],r["category"])==(target,category) and r["start"]<=at and (r["end"] is None or at<r["end"])]
        if candidates:
            need(len(candidates)==1)
            r=candidates[0]
            need(r["approved"] is True and (not i or r["inherit"] is True))
            need(type(r["rate"]) is int and 0<=r["rate"]<=(800 if target=="pazardayiz" else 10000))
            return copy.deepcopy(r)
    raise Denied("missing tariff")

class Migration:
    def __init__(self):
        self.grant=("A","s","src","v1","file_once","sales",1)
        self.preview=None
        self.approval=None
        self.cursor=0
        self.rows={}
        self.receipts={}
        self.frozen=False
        self.writer="pazardayiz_erp"
        self.epoch=1
        self.audit=[]
    def make_preview(self,grant,digest):
        need(grant==self.grant and valid("digest",digest) and self.cursor==0 and not self.frozen)
        self.preview=(grant,digest)
        self.approval=None
    def approve(self,grant,digest,owner):
        need(owner is True and self.preview==(grant,digest) and grant==self.grant)
        self.approval=self.preview
    def apply(self,grant,digest,seq,key,row_digest,result,target,fail=False):
        need(self.approval==(grant,digest) and grant==self.grant and not self.frozen)
        need(valid("digest",row_digest) and ((result=="accepted" and valid("id",target)) or (result=="quarantine" and target is None)))
        identity=grant[:3]+(grant[5],key)
        value=(identity,row_digest,result,target)
        if seq in self.receipts:
            need(self.receipts[seq]==value)
            return "replay"
        need(seq==self.cursor+1)
        if identity in self.rows:
            need(self.rows[identity]==value)
        # Model an atomic local commit, not a distributed transaction.
        rows,receipts=dict(self.rows),dict(self.receipts)
        rows[identity]=value
        receipts[seq]=value
        need(not fail)
        self.rows,self.receipts,self.cursor=rows,receipts,seq
        return result
    def freeze(self,owner,epoch):
        need(owner is True and epoch==self.epoch and self.approval and self.approval[0]==self.grant)
        self.frozen=True
    def cutover(self,grant,digest,epoch,new_writer,final_delta,open_orders,open_allocations,verified,fail=False):
        need(self.frozen and self.approval==(grant,digest) and grant==self.grant and epoch==self.epoch and new_writer in C["enums"]["writer"] and new_writer!=self.writer)
        need(verified is True and valid("digest",final_delta) and type(open_orders) is int and open_orders==0 and type(open_allocations) is int and open_allocations==0)
        need(all(v[2]!="quarantine" for v in self.rows.values()))
        need(not fail)
        self.audit.append((self.writer,new_writer,epoch,final_delta))
        self.writer,self.epoch,self.frozen=new_writer,epoch+1,False
        self.approval=None

D="a"*64
E="b"*64
def sample(kind):
    if kind.startswith("nullable_"): return None
    if kind in C["enums"]: return C["enums"][kind][0]
    return {"id":"x","digest":D,"currency":"TRY","positive":1,"nonnegative":0,"bps":600,"bool":True,"money":"10.00","quantity":"2.5","ids":["x"],"rights":["source_read"]}[kind]

class Acceptance(unittest.TestCase):
    def test_contract_preserves_all_operations(self):
        self.assertEqual(set(C["operations"]),{o["id"] for o in OLD["operations"]})
        self.assertEqual(set(C["envelope"]),set(OLD["envelope"]["required"])|{"stream","sequence"})
        self.assertEqual(len(MODEL["entities"]),181)
        self.assertEqual(len(MODEL["relations"]),73)
        for old in OLD["operations"]:
            r=C["operations"][old["id"]]
            self.assertEqual((r["principal"],r["owner"]),(old["principal"],old["owner"]))
    def test_every_operation_and_invalid_field(self):
        for op,r in C["operations"].items():
            env={k:sample(t) for k,t in C["envelope"].items()}
            env.update(capability=op,device="d",target="pazardayiz")
            p={k:sample(t) for k,t in r["fields"].items()}
            trusted=dict(verified=True,principal=r["principal"],scope=env.copy())
            self.assertEqual(admit(op,env,p,trusted),"accepted",op)
            for k in p:
                with self.assertRaises(Denied,msg=(op,k)):
                    admit(op,env,{x:v for x,v in p.items() if x!=k},trusted)
                with self.assertRaises(Denied,msg=(op,k)):
                    admit(op,env,dict(p,**{k:{"invalid":True}}),trusted)
            with self.assertRaises(Denied):
                admit(op,env,dict(p,secret="x"),trusted)
            for k in ("tenant","actor","device","target","connection","store","sector","capability"):
                with self.assertRaises(Denied):
                    admit(op,dict(env,**{k:"other"}),p,trusted)
            with self.assertRaises(Denied):
                admit(op,env,p,dict(trusted,verified=False))
            with self.assertRaises(Denied):
                admit(op,env,p,dict(trusted,principal="foreign"))
    def test_types(self):
        for bad in (True,1.2,"1e2","-1","01","NaN","0","1.123456789"):
            self.assertFalse(valid("money",bad))
        self.assertFalse(valid("positive",True))
        self.assertFalse(valid("digest","X"*64))
        self.assertFalse(valid("ids",["x","x"]))
        self.assertTrue(valid("quantity","0.001"))
    def test_expired_stock_not_released_and_scope(self):
        s=Stock()
        s.grant(s.writer,1,"a","pz","d",8,10)
        for call in (lambda:s.grant(s.writer,1,"b","pz","d",3,20),lambda:s.reserve("a",1,"pz",1,10),lambda:s.reserve("a",2,"pz",1,0),lambda:s.reserve("a",1,"other",1,0),lambda:s.close("a",1,"pz","wrong",0,D,True)):
            with self.assertRaises(Denied): call()
        self.assertEqual(s.physical,10)
        self.assertEqual(s.close("a",1,"pz","d",0,D,True),"accepted")
        self.assertEqual(s.close("a",1,"pz","d",0,D,True),"replay")
        with self.assertRaises(Denied): s.close("a",1,"pz","d",0,E,True)
        s.grant(s.writer,1,"b","pz","d",10,20)
    def test_stock_reservation_consumption_and_close(self):
        s=Stock()
        s.grant(s.writer,1,"a","pz","d",8,10)
        s.reserve("a",1,"pz",6,1)
        with self.assertRaises(Denied): s.reserve("a",1,"pz",3,1)
        with self.assertRaises(Denied): s.close("a",1,"pz","d",0,D,True)
        s.settle("a",1,4,True)
        s.settle("a",1,2,False)
        with self.assertRaises(Denied): s.close("a",1,"pz","d",1,D,True)
        s.close("a",1,"pz","d",2,D,True)
        self.assertEqual(s.physical,6)
        with self.assertRaises(Denied): s.grant(s.writer,1,"b","pz","d",7,20)
        s.grant(s.writer,1,"b","pz","d",6,20)
    def test_tariff_interval_inheritance_and_snapshot(self):
        a=dict(target="pazardayiz",category="root",start=0,end=10,approved=True,inherit=True,rate=600,version=1)
        b=dict(a,start=10,end=None,rate=700,version=2)
        edge={("leaf","root")}
        snapshot=tariff([a,b],"pazardayiz",["leaf","root"],9,edge)
        self.assertEqual(tariff([a,b],"pazardayiz",["leaf","root"],10,edge)["version"],2)
        self.assertEqual(snapshot["rate"],600)
        a["rate"]=500
        self.assertEqual(snapshot["rate"],600)
        leaf=dict(a,category="leaf",rate=400)
        self.assertEqual(tariff([a,b,leaf],"pazardayiz",["leaf","root"],5,edge)["rate"],400)
        for rows,path,edges in (([a,b],["leaf","root"],set()),([a,dict(a,version=3)],["root"],set()),([dict(a,inherit=False)],["leaf","root"],edge),([dict(a,rate=801)],["root"],set()),([a,dict(leaf,approved=False)],["leaf","root"],edge),([],["root"],set()),([dict(a,target="other")],["root"],set())):
            with self.assertRaises(Denied): tariff(rows,"pazardayiz",path,5,edges)
    def test_migration_exact_approval_rollback_and_replay(self):
        m=Migration()
        g=m.grant
        m.make_preview(g,D)
        for grant,digest,owner in ((g,E,True),(g,D,False),(g[:-1]+(2,),D,True)):
            with self.assertRaises(Denied): m.approve(grant,digest,owner)
        m.approve(g,D,True)
        with self.assertRaises(Denied): m.apply(g,D,1,"k",E,"accepted","t",True)
        self.assertEqual((m.cursor,m.rows,m.receipts),(0,{},{}))
        self.assertEqual(m.apply(g,D,1,"k",E,"accepted","t"),"accepted")
        self.assertEqual(m.apply(g,D,1,"k",E,"accepted","t"),"replay")
        with self.assertRaises(Denied): m.apply(g,D,1,"other",E,"accepted","t")
        m.grant=g[:-1]+(2,)
        with self.assertRaises(Denied): m.apply(g,D,2,"other",E,"accepted","t")
    def test_cutover_freeze_and_failure(self):
        m=Migration()
        g=m.grant
        m.make_preview(g,D)
        m.approve(g,D,True)
        m.apply(g,D,1,"k",E,"accepted","t")
        with self.assertRaises(Denied): m.cutover(g,D,1,"source_erp",E,0,0,True)
        m.freeze(True,1)
        with self.assertRaises(Denied): m.apply(g,D,2,"k2",E,"accepted","t2")
        for args in ((g,D,1,"source_erp",E,1,0,True),(g,D,1,"source_erp",E,0,1,True),(g,D,1,"source_erp",E,0,0,False),(g,D,1,"source_erp",E,0,0,True,True)):
            with self.assertRaises(Denied): m.cutover(*args)
            self.assertEqual((m.writer,m.epoch,m.frozen,m.audit),("pazardayiz_erp",1,True,[]))
        m.cutover(g,D,1,"source_erp",E,0,0,True)
        self.assertEqual((m.writer,m.epoch,m.frozen),("source_erp",2,False))
        with self.assertRaises(Denied): m.cutover(g,D,1,"source_erp",E,0,0,True)
    def test_quarantine_blocks_cutover(self):
        m=Migration()
        g=m.grant
        m.make_preview(g,D)
        m.approve(g,D,True)
        m.apply(g,D,1,"k",E,"quarantine",None)
        with self.assertRaises(Denied): m.apply(g,D,2,"k",E,"accepted","t")
        m.freeze(True,1)
        with self.assertRaises(Denied): m.cutover(g,D,1,"source_erp",E,0,0,True)
        self.assertTrue(m.frozen)

if __name__=="__main__":
    unittest.main(verbosity=2)
