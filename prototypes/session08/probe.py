"""Real HTTP + InnoDB disposable AC08 performance and isolation probe."""
import concurrent.futures as cf
import json, os, statistics, subprocess, time, urllib.request, urllib.error
BASE="http://127.0.0.1:8088"
def request(path, data=None, tenant=1, auth=True):
    body=None if data is None else json.dumps(data).encode()
    headers={"Content-Type":"application/json"}
    if auth: headers["Authorization"]="Bearer "+os.environ[f"PZ08_TOKEN_{tenant}"]
    start=time.perf_counter()
    try:
        with urllib.request.urlopen(urllib.request.Request(BASE+path,data=body,headers=headers),timeout=10) as r:
            status, result=r.status,json.load(r)
    except urllib.error.HTTPError as e: status,result=e.code,json.load(e)
    return status,result,(time.perf_counter()-start)*1000
def parallel(fn, n, workers):
    with cf.ThreadPoolExecutor(max_workers=workers) as pool: return list(pool.map(fn,range(n)))
def perf(name, rows, p95, p99):
    samples=sorted(x[2] for x in rows)
    def pct(p): return samples[min(len(samples)-1, int(p*len(samples)+.999)-1)]
    metrics={"name":name,"count":len(samples),"p50_ms":round(statistics.median(samples),2),"p95_ms":round(pct(.95),2),"p99_ms":round(pct(.99),2),"max_ms":round(max(samples),2),"5xx":sum(x[0]>=500 for x in rows)}
    print(json.dumps(metrics),flush=True)
    assert metrics["5xx"]==0 and pct(.95)<=p95 and pct(.99)<=p99, metrics
def reserve(i, allocation=2, tenant=1, qty=1, prefix="reserve"):
    return request("/reserve",{"allocation":allocation,"quantity":qty,"key":f"{prefix}-{i}"},tenant)
assert request("/state",auth=False)[0]==401
assert reserve(1,3)[0]==404
assert reserve(2,2,qty=0)[0]==400
assert request("/search?q=bad")[0]==400
print("PASS scope, invalid input, no unauthenticated access")
race=parallel(lambda i:reserve(i,1,prefix="race"),20,8)
assert sum(x[0]==200 for x in race)==1 and sum(x[0]==409 for x in race)==19, race
winner=next(i for i,x in enumerate(race) if x[0]==200)
assert reserve(winner,1,prefix="race")[1]["replay"] is True
assert reserve(winner,1,qty=2,prefix="race")[0]==409
assert request("/state",tenant=2)[1]["allocations"][0]["remaining"]==1
print("PASS last-stock race 1 accepted / 19 rejected; replay and cross-tenant isolation")
search=parallel(lambda i:request("/search?q=SKU-000"),120,8)
assert all(s==200 and len(x["items"])==30 and set(x["items"][0])=={"id","sku","title","price_minor"} for s,x,_ in search)
perf("indexed search, 20k offers, 8 clients",search,500,1000)
checkout=parallel(reserve,80,8)
assert all(x[0]==200 and not x[1]["replay"] for x in checkout)
perf("atomic reserve, 8 clients",checkout,1000,2000)
dupes=parallel(lambda i:reserve(0,2,prefix="duplicate"),12,8)
assert sum(x[0]==200 and not x[1]["replay"] for x in dupes)==1 and sum(x[0]==200 and x[1]["replay"] for x in dupes)==11
state=request("/state")[1]
assert state["reservations"]==82==state["outbox"], state
assert state["allocations"][1]["remaining"]==919, state
assert request("/state",tenant=2)[1]["reservations"]==0
print("PASS concurrent idempotency, exact reservation/stock/outbox reconciliation")
def drain():
    return json.loads(subprocess.check_output(["php","prototypes/session08/server.php","drain"],text=True))
a=drain(); b=drain()
assert a["drained"]==82 and a["pending"]==0 and b["drained"]==0 and b["pending"]==0
assert a["max_age_ms"]<=60000,a
print(json.dumps({"worker_first":a,"worker_replay":b}))
print("PASS durable queue drain/replay (no external dispatch); AC08 server fixture")
