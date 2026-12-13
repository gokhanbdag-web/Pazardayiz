# Belge dizini

## 13.12.2026 — P07/80 continuation, Master v1.8 / v0.3
Authorized draft PR1 preparation/master-specification; start efb9e00caf9adea1e5373409cb617b597fa87fc0, main 40d86ce296dc4c5813fc99bd7c0c268b901413bd. Three common docs refs af69cc34/7499c19a/bc2e0019, identical Master 5e64c6f47b4c22ee9421e1a937b37620a8221287 and plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. Parent Push49157016565 and PR49157020572 all four actual checkout logs verified; 10+11 P07 test methods and AC06 345/199/1080 regressions passed. AC06 historical accepted at 18da02f3 remains valid. Core 15e248b C15-A accepted on 285e3b0, current B01 CI failure; actual job151225004398 SQLSTATE HY000 1364 Field description doesn't have a default value, fix only in next authorized Core turn. Hub 19d61eb3 0/8; K06 28ed973 4/4 recorded PR evidence, unresolved reconciliation. 25 historical +1/852 new =26/877, AC07 open.
[Finite review](contracts/07-DESIGN-REVIEW-V03.md), [v0.3 scoped design](contracts/07-design-v03.json), [I01 current pinned inventory](contracts/07-I01-current-inventory.json). 181 original entity IDs, 53 original relation triples retained plus 20 new classified relations (73 total); cross-zone verified references, not cross-DB SQL/FK. 17 original wire operations, 21 old P07 tests retained; 10 new isolated Python/SQLite test methods for grant scope/method/right/expiry, stable source identity across versions, quarantine, per-stream sequence/outbox rollback, refund cap, fiscal one-use, ERD preservation. Added one mandatory step to both specification jobs; documents jobs and AC06 tests untouched. New exact 4/4 pending; no local execution or production proof claimed. I01 65-file pinned manifest and reviewed subset, full semantic audit still separate/open. Remaining finite P07 review: typed wire/error, T01/T02 state/close, T04 effective interval/inheritance, T05 approval/cutover, owner/key/threat review and fresh exact-head CI. Actual crypto/MariaDB race/Hub/native device/provider/legal/pilot gates remain at existing downstream sessions. All F/AC01–80, D01–24, 11 profiles, concept2, D17 OFF, prior prototype bytes and tests unchanged. P08 not started.
Next ONLY Kuyumcu K06 continuation: verify live exact-head 4/4, A01–13 and remote vs unsubmitted candidate reconciliation, inaccessible bytes not assumed; no K07 until acceptance. Then Core C15-B repair required description fixture, verify full new 36/36; then P07 continuation unless AC07 accepted. Only own authorized working branch; no main merge/deploy/force/other repo write. New source SHA and actual CI evidence in PR1, no inherited success.

> Earlier records below are historical; current PR1 evidence controls.

## Güncel P07/80 devam — Master v1.7 (13.12.2026)
Three master/plan copies identical blobs 586aad1768c448fe0290c40896836930207ba3f1/a006f53dd510c330bc1173154c3f90a0e9b6cf5e. P07 parent 1e17d7fc8331f053cbbb76b644b9ca1e1bee370f 4/4 verified (prior four exact checkout logs and 10 tests in both event runs). K06 20a8aa5 4/4 verified, K06 open; Core 285e3b0 new 36 jobs pending at initial query, C15-A open; Hub 19d61eb3 unchanged 0/8. P07 design v0.2: [finite acceptance](contracts/07-DESIGN-ACCEPTANCE.md), 181 logical entities/53 selected relations, 17 critical operation design contracts, 11 new test methods and I01 baseline 60 file manifest. Three stock writers by source, distinct source methods/rights, T01–07, threat and R07-01–10 matrix. This is design, no production SQL/PHP/API, real Windows/Hub/crypto/DB concurrency/device/pilot acceptance. Prior test sources unchanged; new CI pending, no local runtime claimed. I01 full file-level semantic audit remains separately open. AC07 open until exact new 4/4 and design review; P08 not started. 25 historic accepts, 0/852 newly accepted; 877 planning budget. D01–24, 11 profiles, concept2, D17 OFF, WPF .NET10 and 345/199/1080 preserved. Only PZ branch, no main merge/deploy/force/other repo writes.

> Previous records below historical; current PR #1 exact-head evidence controls.


Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Tüm başlangıç şartname dosyaları aşağıda. 48 Markdown dosyası; CI ayrı destek dosyaları; tasarım PNG'si isteğe bağlı referans, zorunlu değil.

- [ACCEPTANCE-CRITERIA.md](ACCEPTANCE-CRITERIA.md)
- [AGENTS.md](AGENTS.md)
- [ANTI-BYPASS.md](ANTI-BYPASS.md)
- [API.md](API.md)
- [ARCHITECTURE.md](ARCHITECTURE.md)
- [BUSINESS-MODEL.md](BUSINESS-MODEL.md)
- [CHANGELOG.md](CHANGELOG.md)
- [COMPETITIVE-PARITY.md](COMPETITIVE-PARITY.md)
- [COMPETITOR-ANALYSIS.md](COMPETITOR-ANALYSIS.md)
- [DATA-ISOLATION.md](DATA-ISOLATION.md)
- [DATABASE.md](DATABASE.md)
- [DECISIONS.md](DECISIONS.md)
- [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md)
- [DESKTOP-SPECIFICATION.md](DESKTOP-SPECIFICATION.md)
- [DEVELOPMENT-PLAN.md](DEVELOPMENT-PLAN.md)
- [DISASTER-RECOVERY.md](DISASTER-RECOVERY.md)
- [DOCUMENT-INDEX.md](DOCUMENT-INDEX.md)
- [ERP-SPECIFICATION.md](ERP-SPECIFICATION.md)
- [FEATURES.md](FEATURES.md)
- [FINANCIAL-RULES.md](FINANCIAL-RULES.md)
- [GLOBAL-CATALOG.md](GLOBAL-CATALOG.md)
- [LEGAL-COMPLIANCE.md](LEGAL-COMPLIANCE.md)
- [MARKETPLACE-SPECIFICATION.md](MARKETPLACE-SPECIFICATION.md)
- [MASTER-PROMPT.md](MASTER-PROMPT.md)
- [MOBILE-SPECIFICATION.md](MOBILE-SPECIFICATION.md)
- [PAYMENT-INTEGRATION.md](PAYMENT-INTEGRATION.md)
- [PERFORMANCE.md](PERFORMANCE.md)
- [POS-SPECIFICATION.md](POS-SPECIFICATION.md)
- [PRICING-ENGINE.md](PRICING-ENGINE.md)
- [PROJECT-CONSTITUTION.md](PROJECT-CONSTITUTION.md)
- [PROJECT-MEMORY.md](PROJECT-MEMORY.md)
- [PROJECT-STATUS.md](PROJECT-STATUS.md)
- [README.md](README.md)
- [RELEASE-CHECKLIST.md](RELEASE-CHECKLIST.md)
- [REMOTE-SUPPORT.md](REMOTE-SUPPORT.md)
- [SCREEN-INVENTORY.md](SCREEN-INVENTORY.md)
- [SDK.md](SDK.md)
- [SECTOR-REQUIREMENTS.md](SECTOR-REQUIREMENTS.md)
- [SECTOR-VALIDATION.md](SECTOR-VALIDATION.md)
- [SECURITY.md](SECURITY.md)
- [SESSION-HANDOFF.md](SESSION-HANDOFF.md)
- [SPECIFICATION-AUDIT.md](SPECIFICATION-AUDIT.md)
- [SYNC-PROTOCOL.md](SYNC-PROTOCOL.md)
- [TECHNOLOGY-STACK.md](TECHNOLOGY-STACK.md)
- [TEST-PLAN.md](TEST-PLAN.md)
- [TEST-RESULTS.md](TEST-RESULTS.md)
- [THREAT-MODEL.md](THREAT-MODEL.md)
- [UNIVERSAL-HUB-INTEGRATION.md](UNIVERSAL-HUB-INTEGRATION.md)

- [P07 finite design](contracts/07-DESIGN-ACCEPTANCE.md)
- [P07 logical model](contracts/07-logical-model.json)
- [P07 wire contract](contracts/07-wire-contract.json)
- [I01 trace](contracts/07-I01-TRACE.md)
