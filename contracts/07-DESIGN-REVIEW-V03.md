# P07 v0.3 finite semantic review — Master v1.8, 13.12.2026
Preserve all approved requirements, prior model/wire files, 21 P07 tests, AC06 345/199/1080. Design only.
| ID | Reviewed refinement | Remaining gate |
|---|---|---|
| R07-01 | Six trust zones; cross-zone references verified, never foreign SQL/FK | P07 owner review; actual roles P09–14 |
| R07-02 | 181 entities retained, original 53 relation triples plus 20 new scoped logical/reference relations (73) | physical keys, DDL P08–10; not complete physical ERD |
| R07-03 | Three source writers, four methods and four independent rights; grant scope version/revision/expiry, device when relevant; sync only continuous API plus explicit right | H02/P65–66 real identity and permission |
| R07-04 | Original 17 wire operations retained; per-stream event/idempotency/sequence, receipt/effect/outbox/cursor atomic; gap no effect | typed payload/error review, durable pending queue, real crypto H02–06/P13/15/65–68 |
| R07-05 | Device lease/stock/order/offer links; old stock cap/close probes unchanged; no expiry release | finite state/close/cutover review; actual concurrency P08/40/52 |
| R07-06 | Platform payment reference, pending refund cap by tenant/allocation/currency, immutable reviewed tariff evidence | explicit interval/inheritance probe and quote/reversal review; actual decimal ledger P45–48 |
| R07-07 | Stable source identity tenant/store/instance/group/key independent of version; same digest duplicate no new effect, quarantine no implicit promotion | explicit preview/approval/cutover state review; real readers P24/49–52 |
| R07-08 | Threat trace below and one-use fiscal evidence | actual security, device, legal P14/58/63/75/78 |
| R07-09 | Core C15-A accepted previous 285e3b0; current 15e248b B01 test data SQLSTATE 1364 description; Hub unchanged 19d61eb3; K06 28ed973 open | H01 after C15-C; P65–68/K51 real E2E |
| R07-10 | 65-file pinned source inventory and explicit reviewed subset, existing F/AC/D/screen trace retained | new exact 4/4 and remaining finite review; separate I01 full semantic audit open |

## Contradiction and ownership notes
Master §§14–15 supersede only-own-ERP participation wording, not D15 mandatory Hub routing, authorization, independent DB or privacy. Old v0.1 web alias remains historical; current wire web_integration. Source version belongs to grant/preview approval, never stable historical identity. No new installation model or direct external ERP seller API. Old 867 estimate historical; §17 877/852 current. AC06 accepted at 18da02f3; old "07 başlamaz" historical. D17 default OFF, D21 archive within lawful retention, D19 canonical/Buy Box, D22–24 manual independent prices, 11 sectors, concept2, all 80 IDs unchanged. No production endpoint or new fee.

## Threat trace
| Threat | Probe / constraint | Runtime owner |
|---|---|---|
| cross-zone join / IDOR | test_erd, test_scope; scoped reference, separate DB roles | P11–14/75 |
| method-right confusion, stale grant | test_source_methods_rights, test_expiry_revocation | H02/P24/49–52/65–66 |
| duplicate historical effects, unsafe quarantine | test_stable_identity, test_quarantine_scope | P24/49–52 |
| replay, gap, crash before outbox | test_sequence, test_outbox_atomic | P15/65–68 |
| duplicate refund, wrong seller/currency | test_refund_cap; pending consumes cap | P38/43–48 |
| unknown fiscal result/reused proof | test_fiscal_one_use | P58/64/78/HD |
| SSRF, redirect/DNS rebinding, XXE, formula/zip bomb, traversal | bounded parser, read-only authorized adapter; actual negatives pending | P14/24/66/75/READ |
| log/cache/backup/support data leak | field/role allowlist, restore boundary, visible support revoke, D21 | P14/63/75 |

Fixture assumes authenticated context; no actual cryptographic interoperability or MariaDB race proof. Event gap probe does not persist pending messages; durable queue belongs to P15/P65–68. Refund uses integer minor units, not actual provider/tax. Fiscal retry probe is isolated. Same-zone relation is a logical candidate, not a physical FK guarantee. AC07 OPEN until new exact 4/4 and typed wire/error, T01/T02 state/close, T04 inheritance/interval and T05 approval/cutover design review; P08 prohibited. I01 separate full audit open; inventory is not blanket semantic approval.
