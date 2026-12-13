# 001/852 — P07 architecture and shared contract candidate v0.1
Master v1.7 blob 586aad1768c448fe0290c40896836930207ba3f1; completion plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. AC06 accepted at 18da02f3f15af68a47e1960287790610bc4c512e. Core e69573bd96889646dea8524b1cdc311834d4a50b, Hub 19d61eb35d3e5e9eea6a50d604cc24f65b973cc5 and Kuyumcu b8c0456c96f5d8d68454f7a4efb62a01d819b2ac read-only baselines. Design only: no production endpoint, migration or Hub implementation.

## Modüler mimari / authority
| Domain | Writer | Contract/projection |
|---|---|---|
| identity | Pazardayız: ayrı admin/customer/owner/personnel identities/sessions, tenant/device/store/branch/warehouse/grant | explicit scoped principal, no VKN/GTIN identity inference |
| catalog | KodPazar canonical category, attribute, brand/value; PZ own product/offer and local SEO/presentation | versioned target projection; never overwrite local presentation |
| inventory | ERP single physical stock writer, pools, allocation, reservation, immutable movements | authorized allocation only; no raw private ERP |
| commerce | Pazardayız own online order/suborder/line, Buy Box, returns | own order events via Hub to ERP; web/mobile checkout remains local |
| payment/ledger | Pazardayız own capture allocation, refund/settlement and commission ledger | Hub adapter only, no duplicate ledger, no PAN/CVV |
| fulfillment | Pazardayız shipment/parcel/return | Hub carrier adapter, scoped delivery data |
| integration | KodPazar route/adapter/vault, PZ gateway and inbox/outbox | versioned capabilities and allowlisted events |
| ERP/CRM | private customer/supplier/cost/cari/kasa/banka/shift/procurement | no private data in public/admin projections |
| ops/CMS | local audit/queue/DR and public CMS/consent | redacted health, public content |

PHP8.5/MariaDB modular monolith, independent DB, WPF .NET10 encrypted SQLite, customer mobile/web. No shared SQL or second Hub. D15: Windows → authorized PZ gateway → Hub → approved target, including own marketplace. Own web/mobile checkout local, external payment/shipping adapters via Hub. D17 default OFF; D21 independent read-only history; D22–24 PZ only, independent manual pricing, explicit approval; 11 sectors and concept2 preserved.

## Logical ERD and transaction boundaries
- identity: tenant→store/branch/warehouse/device→grant; separate identity/session tables, tenant+ID composite FK. Grant includes app/sector/subject/target/capability/revision/expiry.
- catalog: category_projection(target,central_id,parent_id,distribution_version,schema_version,state), attributes/values/brand, separate local presentation; same-target parent, full ancestor validity and cycle denial. canonical product→variant→offer(tenant/store); media/moderation; Buy Box eligibility across all publication paths.
- inventory: pool(tenant,authority,epoch,variant,unit)→allocation(target,device,epoch,qty,state)→reservation(order_line,qty); pool lock, aggregate allocations <= physical quantity, duplicate/stale epoch reject. Lease expiration blocks new writes, never releases stock without verified close/reconciliation.
- orders: cart→order→suborder→line→shipment/return; capture intent→payment allocation→refund cap; immutable journal/entries and order-line tariff snapshot(target/category/source/version/effective/basis/rate/tax/rounding). Correct signed quote; missing/overlap tariff deny; past orders unchanged. Physical/external sales platform commission zero.
- migration: source profile/instance/grant→manifest/dry_run→approval digest→row(source namespace,identity,digest,nullable target)→receipt/checkpoint; quarantine, freeze/delta/cutover epoch. Authorized read-only source; historical records do not create new sale/commission/stock/receipt. Atomic row+receipt+checkpoint; stale grant or changed digest deny.
- ops: inbox(app,tenant,event,digest,sequence), outbox, retry/lease/fencing, fiscal inquiry/retry evidence, audit and backup manifest. Unknown fiscal result must be queried before retry, same device/transaction/amount and one-use evidence.
- Full physical model, indexes, query plans and MariaDB transactional proof follow P08–10/domain sessions; SQLite fixture here demonstrates a small subset, not a production schema.

## Candidate v1 shared API
Envelope: app, sector, tenant, actor, device, store, connection, target, capability, source_kind, event_id, idempotency_key, version, authority_epoch, policy_revision, payload_digest. Verified server-side principal/context, explicit expiry/issuer/audience/signature, exact decimal string + unit, correlation, pending/denied/accepted/reconcile. Real identity/signature/vault H02; no caller-supplied grant authority. Three paths own_erp/web/external_erp; four distinct source_read/export/import/sync capabilities; own ERP channel publish only approved own_erp, no open external seller API. Proposed resource groups /v1/catalog/projections, /v1/channel/events, /v1/allocations, /v1/migration/previews, /v1/migration/approvals, /v1/receipts. Names provisional. H03/04/05/06 finalize actual wire/SDK golden vectors, target/tariff and event versions. No direct bypass, no raw secrets, no executable remote UI.

## Core–Hub delta (read-only)
| ID | Evidence | Owner / resolution |
|---|---|---|
| DLT01 | PR8/9 diverged 8/8 from 6efff62d; Core migration 3.83, Hub 3.84/3.85 additions | C15-A/C, H01 reconcile migrations and delta on stable Core; 36/36, no force/main merge |
| DLT02 | 5 CoreApplication classes, 10 tables; no production auth/HTTP | H01/02 verified principal, binding, three modes, revoke |
| DLT03 | old own-ERP-only interpretation vs approved 3 paths | H01/03/04 separate source capability and channel admission; no open own-channel external API |
| DLT04 | Core central taxonomy exists, new many-to-many target and tariff need | H04–06, P17–24/P45–48, K13–15/K44 signed projection/snapshot |
| DLT05 | Core stock/worker vs sector private stock authority | H05/06, P40/52, K21/36, lease/replay/outage |
| DLT06 | source migration/device contracts incomplete | H03/H05–07, READ/ERP/HD, P49–68, K49–51; real provider permission separate |

## Finite AC07 trace
R07-01 module/authority; R07-02 tenant/target composite relations; R07-03 source/capability deny; R07-04 version/replay; R07-05 stock authority/lease; R07-06 tariff/snapshot; R07-07 migration/quarantine; R07-08 public/private, secrets and D17/D21; R07-09 Core–Hub delta; R07-10 I01 complete requirements/file/test trace and exact-head 4/4. Current fixture covers narrow portions of R07-02–07, not complete AC07. Full ERD/transaction/security/threat review, I01 detailed trace and actual CI open. Working Hub not required for design acceptance; real cross-system P65–68/K51, device and pilot remain mandatory. No P08 before AC07 accepted.


## v0.2 superseding design clarification
See [finite design](07-DESIGN-ACCEPTANCE.md) and [wire contract](07-wire-contract.json). Three source writers and method/rights separation; v0.1 web alias and narrow own ERP admission tests remain historical fixture. Actual Hub E2E P65–68, no production endpoint.
