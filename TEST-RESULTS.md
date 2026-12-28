# Test sonuçları

## 025 · Pazardayız P16 / AC16 · TAMAMLANDI / KABUL EDİLDİ · accepted=true

28 Aralık 2026 UTC · **25 / 852 / 827** · [PR #15](https://github.com/gokhanbdag-web/Pazardayiz/pull/15) · [Kurulum ve işletim](docs/installation-lifecycle.md)

P16, üç depoda aynı olan ortak planın 22. satırına göre teknik kabul aldı. Plan blobu `abdf241c8d3a379f0beaa8c9d280704036a896b1`, anayasa blobu `12e4fecdc44be8bd7d1407187bbe06acd8b003f0`. [024 KodPazar H05](https://github.com/gokhanbdag-web/Kodpazar/pull/26#issuecomment-8119132564) dahil önceki 24 kabul korundu.

`session/025-p16-installation` dalı `2b351996c6ab1ee012502dd6e58cde110c5e0d9c`, önceki main `634bb4da27b5b5b877d609169de2550e438d90e0`. Normal birleştirme sonucu `7d072c241bf6fe2449aa461ef90c28cd5db9cbf5`. Her iki ebeveyn doğrulandı. Kaynak ve main ağacı `716f5235dcdea83670fbb4741848b0621c7dc9c0`, [dosya farkı sıfır](https://github.com/gokhanbdag-web/Pazardayiz/compare/2b351996c6ab1ee012502dd6e58cde110c5e0d9c...7d072c241bf6fe2449aa461ef90c28cd5db9cbf5).

| Aşama | Kurulum ve uygulama | Şartname ve regresyonlar | İşler |
|---|---|---|---|
| Push | [52248510703](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52248510703) | [52248510623](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52248510623) | 5/5 |
| PR | [52248517082](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52248517082) | [52248517183](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52248517183) | 5/5 |
| Main | [52251162939](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52251162939) | [52251162949](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52251162949) | 5/5 |

**15/15 başarılı.** 15 ham günlükte çalıştırılan sürüm ilgili commit ile eşleşti. Atlanan adım yok. Her aşamada 35 AC16 kontrolü geçti. [Main uygulama günlüğü](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52251162939/job/161582532370) boş MariaDB kurulumu ve 11 geçişi, yükseltmede kimlik korumasını, HTTPS ön denetimini, kesintide bakım kilidini, tekrar kurulum reddini, ilk yönetici MFA ve CSRF kontrollerini, rol ayrımını, kök HTTP/HTTPS girişini, özel dosya reddini, denetim kaydını ve yerel SMTP alındısını doğruluyor.

Bu kabul uygulama sürümüne aittir. Canlı sunucu kurulumu, harici posta teslimi ve üretim aktivasyonu doğrulanmadı. Sıradaki çalışma, kullanıcı başlattığında 026 Kuyumcu eşleşmesini ve önkoşullarını doğrulamaktır.

### Önceki deneme

İlk kaynak `1413ff70a2e2e5b051af8f5cd34fcec2e18046b8` [Push](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52246857716) 29 AC16 kontrolü geçti. Push 5/5, PR 4/5, [PR foundation](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/52246889917) 10 dakika sınırında iptal edildi. 10 ham günlük incelendi. MariaDB hazırlığı 577 saniye sürdü. Paket çevirileri ve önerilen gereksiz paketler kaldırıldı, iş süresi 20 dakikaya çıkarıldı. Bu deneme 15/15 hesabına dahil edilmedi.

## 022 · Pazardayız P15 / AC15 · TAMAMLANDI / KABUL EDİLDİ · accepted=true

17 Aralık 2026. Ekosistem **22/852/830**; 021 KodPazar H04 54/54 kabulü, 020 K11, 019 P14 ve önceki kabuller korunur. P15 özgün Excel satır 21 eşlemesi (kayıtlı SHA-256 `3c76d8f5985adf00dc5fc0a91c4938105f9b234d0fb03d954ce5b35c8e150f39`); özgün ikili dosya bağımsız elde edilemedi, kullanıcı 17 Aralık'ta hash kayıtlı güncel üç eşit ortak planı kullanmayı açıkça onayladı. Master blob `12e4fecdc44be8bd7d1407187bbe06acd8b003f0`, plan `abdf241c8d3a379f0beaa8c9d280704036a896b1`. Main başlangıç `891b99c9563ac41d1426fb1bbe313147dbc5b350`, çalışma dalı `session/022-p15-operations`, önceki P14 merge korunur.

Kabul edilen kapsam: 0010 migration; tenant+source Ed25519 HTTPS webhook, exact body/sequence/dedup ve durable inbox, transactional queue/outbox, gerçek yerel kalıcı receipt sink; lease/fencing, bounded retry/DLQ, scheduler reconciliation ve ayrı worker/scheduler süreçleri. P10 maintenance/start/stop/drain/health gate, eski giriş ve regressions korunur; P16 kök web girişine taşıma ve uzak sağlayıcı aktivasyonu açılmaz. [P15 işletim ve kabul şartları](docs/operations-foundation.md). Gerçek MariaDB/HTTPS ve kill/reclaim ayrı süreç testi CI'ya eklendi; İlk aday `cfab0c5c` gerçek TLS, bağımsız worker crash/reclaim, iki scheduler, drain ve mutabakatı geçti; Push foundation retry fixture SQL alias `delayed` MariaDB reserved sözcüğü olduğundan durdu. Alias düzeltilip yeni heartbeat başlangıç kontrolü eklendi. `219f51ff` Push foundation 520 PASS, 54 AC15 PASS ile geçti; PR foundation aynı gerçek süreçlerde drain sırasında bir process nonzero döndü, neden ilk generic logda belirlenemedi. READ COMMITTED ve sınırlı MariaDB 1205/1213 transaction retry, redacted process diagnostic ve gerçek process exit kontrolü eklendi. 

17 Aralık 2026 UTC. [PR #14 kalıcı teknik kabul ve 15 ham log](https://github.com/gokhanbdag-web/Pazardayiz/pull/14#issuecomment-7805835047). Kaynak `a035530918306011585aa172bbcb5626353d3b4d`, Main merge `ac061b656d363112518772e495ace848b5f43249`, aynı ağaç `7abd4d9d36a6222a49e370655c98de5f2d8856b8`, dosya farkı 0. Push 5/5, PR 5/5, Main 5/5. Her foundation çalışmasında 55 AC15 kontrolü geçti. Yerel kalıcı teslim alındısı doğrulandı. Canlı dağıtım yok. 022 kapalı. Sonraki eylem ortak planın 023 satırını doğrulamak.

## 17.12.2026 — 019 / Pazardayız P14 / AC14 — KESİN TEKNİK KABUL

17.12.2026 (Europe/Istanbul). **15/15 exact-head CI, 15/15 ham log, MERGED, sıfır kaynak farkı — accepted=true.**

## Ortak Master ve oturum eşlemesi
Üç projenin authoritative `docs/ecosystem-master-prompt` Master blob'u `71485bf0994695df0eab04f4cf1b1e66a87617ba`, plan blob'u `be3e9f7a7fc815c282c14c769bc862dfa27d7a89` eşit. Özgün `Ekosistem_Tamamlama_Plani_852_Oturum.xlsx` SHA256 `3c76d8f5985adf00dc5fc0a91c4938105f9b234d0fb03d954ce5b35c8e150f39`; Oturumlar A20:H20 P14, Pazardayız, tenant izolasyonu/dosya güvenliği/şifreleme/KVKK, P13 bağımlılığı, AC14. Ortak Master üçlü sırasına göre kabul edilmiş 018 KodPazar H03'ten sonraki paket 019 P14. PR #13'ün tarihsel başlığı '018 P14' sayaca dahil edilmemiş eski etikettir; kaynak/PR/merge tarihçesine müdahale edilmedi. 018 H03 [54/54 kabulü](https://github.com/gokhanbdag-web/Kodpazar/pull/23#issuecomment-7798814820) ve 017 P13 kabulü korunur. P14 ikinci kez geliştirilmedi veya merge edilmedi; mevcut gerçek kaynak tek kez 019 kapsamında kabul edildi.

- Önceki kabul belge temeli: `d96b1c565ce054ac57aa47fb0e101abf04584161`
- Exact Push/PR head: `ae91aaf1e219e6b26ed2d045bac1c3897bdfb240`
- Main uygulama merge: `198da499dc0a016012c2f100d7e442229e633c5d`; mevcut PR #13 merged 16.12.2026 21:20:19 UTC; 3 geliştirme commit'i ve 19 değişen dosya.
- İki Git commit tree SHA **aynı**: `c2d99b92aefa265fdd6f1694fcdc075491e6ec3e`; compare files=[], ahead=1, behind=0. Yeni kaynak commit'i veya merge tekrarı yok.

## Kapsam ve gerçek kanıt
Migration 0009, tenant-scoped prepared SQL ve MFA-owner/CSRF/origin/TLS/ingress koruması; sınırlı UTF-8 özel dosya allowlist, traversal/aktif içerik/oversize/query negatifleri; kayıt bazlı XChaCha20-Poly1305 AEAD, ayrı private key authority, X25519 recipient-sealed export, yanlış recipient/key/tamper/cross-tenant negatifleri; retention/expiry/hold/erase, metadata-only audit ve kalıcı dış denial marker. Gerçek MariaDB eski yedeğinin geri yüklenmesinde izinli silinmemiş kayıt çözülür, silinmiş kayıt yeniden erişilebilir olmaz. Gerçek HTTPS iki tenant, MFA, CSRF, header/cache güvenliği ve OpenAPI 3.1 standardı doğrulandı. Önceki lifecycle/AC11/12/13, Specification/AC08 PHP-WPF prototipleri korunur. Docker Hub erişim hatasının ardından gerçek izole native Ubuntu MariaDB 10.11.14/InnoDB/TCP fixture; test/threshold gevşetme yok. PR Specification attempt 2 başarılı; ilk hata geçmişi korunur.

## 15 ham log
| Olay | Job | Run / job | PASS satırı | AC14 | Ham log SHA256 (UTF-8) |
|---|---|---|---:|---:|---|
| Push | specification | [49906639186/153808136532](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906639186/job/153808136532) | 1667 | 0 | `1b7982a963b96c3494f951d9b85c0526813aa12f54fbf90593e30f763d45cdde` |
| Push | AC08 .NET 10 WPF SQLite prototype | [49906639186/153808137110](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906639186/job/153808137110) | 1 | 0 | `43844392bde729a79895dfe1712309491de7ee22341bb51280cd124df1124b40` |
| Push | AC08 PHP 8.5 MariaDB HTTP prototype | [49906639186/153808137166](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906639186/job/153808137166) | 5 | 0 | `64c4892c4310d9a2243537c329b6d21a66ce0572c44bc10b4069e4106c541538` |
| Push | documents | [49906639186/153808137299](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906639186/job/153808137299) | 1 | 0 | `510a7f0808c489758b953ba5e621d7cc829d57e873773e845bee83fb9d7df89e` |
| Push | foundation | [49906639098/153808136444](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906639098/job/153808136444) | 465 | 74 | `7ddff860fed6005e9df2eb3d4fb6bb6b5464d89f3beeec88f60de3645e17a8ad` |
| PR | AC08 .NET 10 WPF SQLite prototype | [49906649189/153810363377](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906649189/job/153810363377) | 1 | 0 | `e3cd0d43bef4f1b75cd36ca7fb786ff5f28ad973379351a29af573f0b79d1121` |
| PR | specification | [49906649189/153810366257](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906649189/job/153810366257) | 1667 | 0 | `bcf63901e769222759033af46b696ebdb3095a6f953ac858c8761910f45f9834` |
| PR | documents | [49906649189/153810367839](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906649189/job/153810367839) | 1 | 0 | `debfad7186268bfbf52124c4abbc21e4f56fb2c0bcfc36d04d37420f62cf892f` |
| PR | AC08 PHP 8.5 MariaDB HTTP prototype | [49906649189/153810368506](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906649189/job/153810368506) | 5 | 0 | `90b655e1260cae0d4c940e16cfb01c39daa73a7aa7ebed72a46f3b63d126f29d` |
| PR | foundation | [49906649409/153808166824](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49906649409/job/153808166824) | 465 | 74 | `9a29883201400e218c2ee5169bdd0334575ad23138455d400c25ff92c94d751f` |
| Main | documents | [49907685289/153811922104](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49907685289/job/153811922104) | 1 | 0 | `bae430d46ac9d07384c8848f89fd1bd137b2ca53a964434dd50d9107e066f236` |
| Main | specification | [49907685289/153811922277](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49907685289/job/153811922277) | 1667 | 0 | `a990090ac741eb78c8ba6f45eabf49e7566c9d76c36a5b769e82cf14e32f974c` |
| Main | AC08 .NET 10 WPF SQLite prototype | [49907685289/153811922364](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49907685289/job/153811922364) | 1 | 0 | `4d5226c2eb359c7a6fcc86ee4cc956577347aed83431531ccd52057f255d5205` |
| Main | AC08 PHP 8.5 MariaDB HTTP prototype | [49907685289/153811923098](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49907685289/job/153811923098) | 5 | 0 | `9cacedd0dfb83d84fbbd493b6ab7f14b379a86b73634fe3eeb27d3fba6303bc4` |
| Main | foundation | [49907685418/153811922686](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49907685418/job/153811922686) | 465 | 74 | `132de670e082a237153ca483d45bcc726b1510f17fbdb6ea90db29c58b4ffd2c` |

Her olay 5/5; Push+PR 10/10 ve Main 5/5. Timestamp/ANSI temizlenerek satır başı PASS sayımı: 2.139/olay, toplam 6.417 PASS satırı; 74/olay, toplam 222 AC14 PASS satırı (benzersiz test sayısı değildir). WPF fixture süreleri doğal olarak farklı, diğer PASS satırları birebir eşleşir. Her log gerçek checkout + exact SHA guard; Foundation git rev-parse HEAD / test EXPECTED, Windows CRLF normalize edilerek doğrulandı. 0 başarısız/atlanmış job step, hata/fatal/traceback/FAIL biçiminde sonuç satırı yok; Node.js 20 deprecation uyarısı açık bakım notu olarak korunur. SHA256 değerleri araçtan dönen değiştirilmemiş decoded log metninin UTF-8 hash'idir. Önceki kabul kayıtlarında kullanılan PASS sayım tanımı farklı olabilir; tarihsel kayıt değiştirilmez.

Sınır: yalnız P14 teknik altyapı kabulü. Üretim KMS/HSM, güncel authority/backup operasyon ve power-loss/DR, hukuk/KVKK uzmanı onayı, harici pentest ve gerçek operasyonel veriler, daha geniş dosya/domain PII ve P15 zamanlayıcı gibi planlı ileri kapsamlar iddia edilmez. Canlı dağıtım tetiklenmedi; harici webhook/hosting operasyon durumu bu teknik kabulde doğrulanmış değildir. Alt oturum yok, test gevşetme yok, gereksiz commit yok.

Kalıcı kabul: [PR #13 kabul kaydı](https://github.com/gokhanbdag-web/Pazardayiz/pull/13#issuecomment-7799025110); SESSION-HANDOFF.md ve TEST-RESULTS.md yalnız kabul belgesi olarak güncellendi. Sayaç **19/852/833**. Teknik kabul bu uygulama merge SHA'sına aittir, belge commit'inin otomatik CI'si ayrı SHA'dır.

## 15.12.2026 — 004 / AC08 nihai kabul

[Kesin kabul ve tüm ham log bağlantıları](https://github.com/gokhanbdag-web/Pazardayiz/pull/6#issuecomment-7727410174). Kaynak f5d4191ddda1cf6721b6cb0d717dbac605ee53e1; main f5e61f5390508c57f53699774f8dfb213bfa74a4; 12/12 CI exact SHA. Main ölçümleri: 20k teklif/8 istemci, P95/P99 arama 5,96/6,48 ms, rezervasyon 23,18/27,33 ms; 0 5xx, 1/19 last stock, 82/82 outbox, 246,44 ms queue age, 0 replay/pending; .NET10 WPF 10k grid 285 ms, fixture 550 ms, SQLite durable replay; 40 AC07 ve 1080 ek AC06 kontrolleri PASS. Gerçek üretim kabulü değildir. 004 tamamlandı; 6/852/846.

## 15.12.2026 — 004 / AC08 ilk gerçek koşum

İlk aday cc963593 Push 49488355550 / PR 49488391360: PHP8.5.13, MariaDB10.11.20, gerçek 20.000 teklif; her iki logda scope ve 1/19 son stok yarışı PASS, exact reservation/outbox PASS; Push arama p95/p99 6.45/8.62 ms, rezervasyon 12.11/27.95 ms; PR arama 6.84/7.97 ms, rezervasyon 16.37/28.30 ms, 5xx=0. İki PHP job FAIL: MariaDB TIMESTAMPDIFF /1000 DECIMAL değerinin JSON string olarak dönmesi Python TypeError; worker yaş metriği JSON number'a dönüştürüldü, eşik/işlev/assertion azaltılmadı. Windows Push gerçek .NET10.0.16 WPF 10k satır measure/arrange 294 ms, fixture 565 ms PASS. Bunlar önceki SHA kanıtı, yeni head'e aktarılmaz.

Yeni exact-head 8/8 ve main4/4 beklenir. Yerel PHP8.4 lint, Git blob 16b24adc90c3f7395435c2366acbcc5db74b125b ile birebir eşleşen ilk adayda geçti; MariaDB/WPF yerel koşum yok.

## 13.12.2026 — P07/80 continuation, Master v1.8 / v0.3
Authorized draft PR1 preparation/master-specification; start efb9e00caf9adea1e5373409cb617b597fa87fc0, main 40d86ce296dc4c5813fc99bd7c0c268b901413bd. Three common docs refs af69cc34/7499c19a/bc2e0019, identical Master 5e64c6f47b4c22ee9421e1a937b37620a8221287 and plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. Parent Push49157016565 and PR49157020572 all four actual checkout logs verified; 10+11 P07 test methods and AC06 345/199/1080 regressions passed. AC06 historical accepted at 18da02f3 remains valid. Core 15e248b C15-A accepted on 285e3b0, current B01 CI failure; actual job151225004398 SQLSTATE HY000 1364 Field description doesn't have a default value, fix only in next authorized Core turn. Hub 19d61eb3 0/8; K06 28ed973 4/4 recorded PR evidence, unresolved reconciliation. 25 historical +1/852 new =26/877, AC07 open.
[Finite review](contracts/07-DESIGN-REVIEW-V03.md), [v0.3 scoped design](contracts/07-design-v03.json), [I01 current pinned inventory](contracts/07-I01-current-inventory.json). 181 original entity IDs, 53 original relation triples retained plus 20 new classified relations (73 total); cross-zone verified references, not cross-DB SQL/FK. 17 original wire operations, 21 old P07 tests retained; 10 new isolated Python/SQLite test methods for grant scope/method/right/expiry, stable source identity across versions, quarantine, per-stream sequence/outbox rollback, refund cap, fiscal one-use, ERD preservation. Added one mandatory step to both specification jobs; documents jobs and AC06 tests untouched. New exact 4/4 pending; no local execution or production proof claimed. I01 65-file pinned manifest and reviewed subset, full semantic audit still separate/open. Remaining finite P07 review: typed wire/error, T01/T02 state/close, T04 effective interval/inheritance, T05 approval/cutover, owner/key/threat review and fresh exact-head CI. Actual crypto/MariaDB race/Hub/native device/provider/legal/pilot gates remain at existing downstream sessions. All F/AC01–80, D01–24, 11 profiles, concept2, D17 OFF, prior prototype bytes and tests unchanged. P08 not started.
Next ONLY Kuyumcu K06 continuation: verify live exact-head 4/4, A01–13 and remote vs unsubmitted candidate reconciliation, inaccessible bytes not assumed; no K07 until acceptance. Then Core C15-B repair required description fixture, verify full new 36/36; then P07 continuation unless AC07 accepted. Only own authorized working branch; no main merge/deploy/force/other repo write. New source SHA and actual CI evidence in PR1, no inherited success.

> Earlier records below are historical; current PR1 evidence controls.

## Güncel P07/80 devam — Master v1.7 (13.12.2026)
Three master/plan copies identical blobs 586aad1768c448fe0290c40896836930207ba3f1/a006f53dd510c330bc1173154c3f90a0e9b6cf5e. P07 parent 1e17d7fc8331f053cbbb76b644b9ca1e1bee370f 4/4 verified (prior four exact checkout logs and 10 tests in both event runs). K06 20a8aa5 4/4 verified, K06 open; Core 285e3b0 new 36 jobs pending at initial query, C15-A open; Hub 19d61eb3 unchanged 0/8. P07 design v0.2: [finite acceptance](contracts/07-DESIGN-ACCEPTANCE.md), 181 logical entities/53 selected relations, 17 critical operation design contracts, 11 new test methods and I01 baseline 60 file manifest. Three stock writers by source, distinct source methods/rights, T01–07, threat and R07-01–10 matrix. This is design, no production SQL/PHP/API, real Windows/Hub/crypto/DB concurrency/device/pilot acceptance. Prior test sources unchanged; new CI pending, no local runtime claimed. I01 full file-level semantic audit remains separately open. AC07 open until exact new 4/4 and design review; P08 not started. 25 historic accepts, 0/852 newly accepted; 877 planning budget. D01–24, 11 profiles, concept2, D17 OFF, WPF .NET10 and 345/199/1080 preserved. Only PZ branch, no main merge/deploy/force/other repo writes.

> Previous records below historical; current PR #1 exact-head evidence controls.


## Güncel 001/852 — P07/80, Master v1.7 / 13.12.2026
Excel 852 benzersiz ID ve ilk 12 sıra doğrulandı; üç master aynı blob 586aad1768c448fe0290c40896836930207ba3f1, [plan özeti](https://github.com/gokhanbdag-web/Pazardayiz/blob/docs/ecosystem-master-prompt/ECOSYSTEM-COMPLETION-PLAN.md) a006f53dd510c330bc1173154c3f90a0e9b6cf5e. AC06 head 18da02f3... kabul, 4/4 ve 1624 prototip kontrolü korunur. Core e69573bd 35/36 (Chromium paket sunucusu 403), Hub 19d61eb3 0/8, Kuyumcu b8c0456c 4/4/K06 açık. P07 tasarım başladı: [mimari/ERD/API/otorite ve DLT01–06 fark matrisi](contracts/07-ARCHITECTURE-BOUNDARIES.md), SQLite ilişki fixture ve 10 Python test metodu (CI bekleniyor). Bunlar üretim API/Hub/DB/cihaz kabulü değildir; I01 tam izlenebilirlik, tam ERD/tehdit review, gerçek wire/transaction ve yeni exact-head 4/4 açık. AC07 açık, P08 başlamadı. Kabul edilen 25 tarihsel, yeni paket 0/852. D01–D24, 11 sektör, konsept2, D17 default OFF ve eski testler korunur. Core/Hub kaynak kodu değişmedi. Yalnız üç ortak docs dalı ve Pazardayız çalışma dalı; main/merge/deploy/force yok.

> Önceki kayıtlar tarihsel; güncel PR kanıtı esas.


> **Güncel kayıt — 13.12.2026 / v1.5:** 01–05/80 tarihsel kabulü korunur. 06/80 için sonlu 36 ekran + 10 bileşen + 23 test izi yerel prototip kanıtıyla ele alındı: v1.5 **1624/1624**, HTML SHA256 `0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838`. Görsel inceleme 324/324; yeni commit’in **exact-head Push/PR 4/4 kanıtı bekleniyor**. Nihai 06 kabulünü [PR #1 güncel head kanıtı](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) belirler; eski SHA kabulü taşınmaz ve bu dosyanın kendi SHA’sı için yeni kanıt commit döngüsü kurulmaz. 07 başlamadı. Üretim/native/sağlayıcı/cihaz/hukuk/pilot kapıları kendi mevcut ileri oturumlarında açıktır. Sıradaki yetkili üçlü dilim **Kuyumcu 06/60**. Aşağıdaki eski durum başlıkları tarihsel kayıttır.

> **Güncel durum — 13.12.2026:** 01–05/80 kabulü korunur. v1.4 uygulama commit’i `3d84b0b` için gerçek Push/PR CI 4/4 ve yeni sürüm 544/544, korunmuş v1.2 345/345 doğrulandı. Bu kanıt kaydı commit’inin güncel head CI’sı ayrıca kontrol edilir. AC06 genel kabulü OPEN, 07 başlamadı; sonraki üçlü dilim Kuyumcu 06/60. Aşağıdaki eski durumlar tarihsel; en sondaki v1.4 kaydı ve TEST-RESULTS.md güncel kanıtı esas alınır.

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

GitHub erişim denetimi: Pazardayiz 404; bağlı liste yok. KodPazar PR #9 ve Kuyumcu PR #1 okundu. GitHub commit/PR/Push/PR Actions yok; CI çalışmadı ve başarı oranı hesaplanamaz. Yerel statik doğrulama sonuçları pakette ayrı raporlanır; CI ile aynı şey değildir. Üretim kodu, sağlayıcı, gerçek cihaz, pilot, performans ve yasal kabul yapılmadı.

## Yerel doğrulama (2026-12-12)

PASS: 48 required documents, 80 sessions, 80 F and 80 AC groups, domain, Hub references, design checksum

Yalnız statik içerik kontrolü; GitHub Actions değil.

## Repo aktarımı
Depo erişimi başarılı, Public kullanıcı onaylı. Main başlangıç README commit'i 40d86ce296dc4c5813fc99bd7c0c268b901413bd. Hazırlık dalı açıldı. Exact-head GitHub Actions sonuçları henüz doğrulanmadı. O tarihte PNG binary aktarımı açık ve checksum zorunluydu (tarihsel kayıt; D14 ile değişti). Yerel paket doğrulaması GitHub CI yerine geçmez.

## 01/80 — GitHub CI geçmişi ve D14
Önceki head 025763ffe0b074c90d185ec0c68f789b1eb213e9: Push 49022409057 ve PR 49022428805; her ikisinde documents PASS, specification FAIL (PNG FileNotFoundError), toplam 2/4. Kullanıcı PNG/checksum zorunluluğunu kaldırdı; bu önceki hataları başarıya dönüştürmez. Yeni head için iki ayrı kontrol grubu (documents, specification: onaylı tasarım şartnamesi ve kalıcı karar tutarlılığı) her iki olayda çalışır. Güncel exact-head sonuçları [PR #1 kabul kaydında](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) kaydedilir; sonuçlar doğrulanmadan oturum kapanmaz.

01/80 final aeefd50c8ef54789322ba2484107f5cba90d92ab: Push 49023518899 2/2, PR 49023524050 2/2, kabul. 02/80 araştırma: 6 rakip resmi kamu kaynakları; Pazarama detayları UNKNOWN, 21/66/78 takip. R02-01–08/D15–D17 static validation; güncel exact-head CI sonucu PR #1 kabul kaydında, başarı doğrulanmadan 02 kapanmaz. Runtime/gerçek sağlayıcı/hukuk testleri yapılmadı.

02 ilk head eef99977e25848b5d7d9a3cb291d4baabed21b20: Push 49025237846 documents PASS, specification FAIL; logda ARCHITECTURE.md içinde birebir 'Hub vekili' ifadesi arayan assertion. Mimari kural açık şekilde yazıldı, test gevşetilmedi. İlk koşum kanıtı geçmişte korunur. Yeni head Push/PR ayrı doğrulanır.

03/80: 13.12.2026 R03-01–08 / S03-01–07 ve D18–D21; mevcut 48/80 ve geçmiş CI korunur. 03 dokümantasyon kabulü yalnız PR #1 exact-head 4/4 kanıtıyla; gerçek pilot 77, sağlayıcı 78, hukuki 04, üretim 80 ayrı. F19–24/30 katalog bypass, F29/33/69/71/72/79 teknik görünürlük ve F50/52/64 bağımsız arşiv testleri.

04/80 13.12.2026: 03 kabul 9f51f67fde1ffd70433b7f7115558b38be9b1777 Push 49031414738 ve PR 49031419807 4/4. S04-01–11/R04-01–12 ve OPEN-04A–F, D15–D21 korunur. 04 exact-head CI ve PR kapanış beklenir; uzman/üretim/cihaz/sağlayıcı kabulü yapılmadı.

05/80 13.12.2026: 04 kabul 4f7e7a7754c6a593d495ac69ea418d6d6ca42e58, Push 49045543960 ve PR 49045545753 4/4. W05-01–30/C05-01–10/R05-01–10, yerel HTML mock (sohbet teslimi), Chromium DOM 150/150 layout, 3 mock state, 5 genel durum; gerçek font ve tam navigasyon/üretim E2E yapılmadı. GitHub exact-head 4/4 ve PR kapanış kanıtı ayrı. 06/25–36/73/79 gerçek UI, D17 ve diğer hukuk/sağlayıcı kapıları OPEN. D14 PNG/checksum zorunlu değil. 48/80 korunur.

05 ilk head 174065f52907e3c3b437f14af6c9801492793fa6: Push 49082962621 documents PASS, specification FAIL (AC05 PNG/checksum literal assertion). PR 49082966626 kontrolü: specification=completed/failure, documents=completed/success. D14 ifadesi AC05'te açıklaştırıldı; CI testi ve diğer şartlar değiştirilmedi. Tarihsel sonuçlar korunur; yeni exact-head CI/PR kapanış kanıtı gerekli.


## 06/80 güncel devam kaydı (önceki tarihsel durumlara üstün)
13.12.2026 — AC05 kabul SHA a5cad4077eb2ef18fbeb79ee75fd0c473ae3ec0b, Push 49083025197 ve PR 49083029379 4/4 gerçek job doğrulandı. AC06 ilk çalışma: W06-E01–E18, W06-A01–A09, W06-M01–M09; C06-01–10/R06-01–10. Yerel HTML prototipi 36 ekran grubu; Chromium set_content (file:// ortam politikası engelledi), 108/108 H1 ve root overflow kontrolü, 180/180 alternatif durum; 11 profil seçeneği/elektronik alanı, D23 iki boş fiyat alanı, 1000 TL sentetik örnek net 904 TL, açık onay, değişimde tekrar onay, mock gönderim (Hub çağrısı yok), 0 JS pageerror/0 HTTP(S) isteği. Sentetik nakit eşitliği gerçek ekonomik kâr değildir; gerçek KDV/tevkifat/tarife ve D24 doğrulanmış rakip fiyatı açık. HTML sohbet teslimi, 48 Markdown dosyası korunur. İlk görsel inceleme E05; ayrıntılı ekran/iş akışı, gerçek font, WCAG, native Windows/Android/iOS, gerçek cihaz/sağlayıcı/hukuk ve üretim E2E açık. AC06 kabul edilmedi; exact-head CI ve kapsam incelemesi sonraki Pazardayız turunda. D01–D24, konsept 2, D17 default OFF, D15 Hub vekili, D21 bağımsız arşiv, 80/48 değişmez; 07 başlamadı. Üçlü döngü master v1.1 blob 24e01d19d4c936140f3a7e2443bd4a22885a66de; sıradaki Kuyumcu 06/60, sonra KodPazar açık Core 15/15. Main merge, deploy, üretim kodu veya diğer proje çalışma dalına yazma yok.


## EKOSİSTEM-02 / 13.12.2026 — 06/80 ikinci tur (güncel)
Önceki exact-head 7a156dc25485a6779d52af48460405fc9ebd5cdc Push 49092290953 2/2 + PR 49092295876 2/2 gerçek 4/4; AC05 korunur. Master v1.2 EKOSİSTEM-02 blob f8c96db97489ddc4803a58886624aa5b8fe52715. Ara commit 44c2a3f8 içindeki geçici prototip sayıları/örnek hesap bu doğrulanmış yeni kayıtla düzeltilir; ara head kabul edilmedi. 36 ekran grubu, E05 tarife ve manuel fiyat, A03/A05 own-target read-only, E10/E12 POS/iade, M03/M05/M06 teklif/sepet/ödeme güncellendi. Yerel Chromium set_content: 108/108 layout H1/main/root overflow/unique ID/label, 180/180 alternatif durum, 57/57 işlevsel mock kontrol (39 etkileşim/sınır/profil, 18 render private marker), toplam 345; 0 JS pageerror/HTTP(S) isteği. 36 tam ekran pafta üretildi, genel pafta ve hedefli görsel inceleme; tüm ekranların ayrıntılı manuel kabulü değil. Prototip `prototypes/session06/pazardayiz-v1.2.html`, SHA256 5d4478a53ba9fe5124c36dbb6dc6a90579ee559904515abb6f11ff0ccd380540, Git blob aede30e29934e80d01635028492b23bbdfa8c4b4; `tools/check_session06_prototype.py` CI browser regresyonu yeni ek. D23 sentetik %6/%4 örneği ve 1000 TL için 919,67/943,67 net nakit, 148,33/168,33 ekonomik kâr; vergi/mahsup varsayımları PRICING-ENGINE'de, gerçek tarife değil. Eksik/eski/tavan/izinsiz/schema fail closed; D24 kaynak yoksa boş. HTML kaynakta sentetik ERP verileri mevcut; render kontrolü backend auth veya güvenlik sınırı değildir. Gerçek Manrope (Arial fallback), detaylı statik ekran domain iş akışları, kapsamlı görsel/klavye/WCAG, native Windows/Android/iOS, gerçek Hub iki kanal/cihaz/sağlayıcı/hukuk/üretim E2E açık. AC06 açık, 07 başlamadı. D01–D24, 48 Markdown, 11 sektör, 80 oturum, konsept 2, D17 default OFF, D19/D21, D22–24, EKOSİSTEM-01/02 korunur. Yeni exact-head 4/4 CI beklenir. Sonraki Kuyumcu 06/60 master v1.2/EKOSİSTEM-02 teknik inceleme, sonra KodPazar açık Core 15/15; main merge/deploy/Hub/diğer çalışma dallarına yazma yok.


### CI ortamı düzeltmesi — 13.12.2026
Exact head fb7e04df5cf503dd1f216dcabaa540f12c939661: Push 49095070011, PR 49095074183 toplam 2/4 başarı, iki specification job (151020082207,151020095109) başarısız. Loglarda bütün şartname ve HTML SHA256 denetimleri PASS; Playwright 1.57.0 kurulmuş, fakat ubuntu-latest 26.04 üzerinde `playwright install --with-deps chromium` desteklenmediğinden browser testleri başlamadı. Kök neden runner uyumu: specification job ubuntu-24.04'e sabitlendi, tüm 345 tarayıcı kontrolü/şartname ve Playwright sürümü aynen korunur; documents job değişmedi. Yeni head için Push/PR gerçek 4/4 beklenir, ara head başarısızlık kabul değildir. AC06 açık; 07 yok. Ortak Master v1.2, EKOSİSTEM-01/02, 48/80/11 ve D01–D24 korunur; sıradaki Kuyumcu 06/60.


## 13.12.2026 — 06/80 yetkili v1.4 geliştirme dilimi

### Yeniden doğrulanan taban

| Kanıt | Exact SHA / koşum | Sonuç |
|---|---|---|
| Çalışma başı | `6eb74798d23559f04b5a14d486e42df7f5813b4c` | PR #1 / preparation/master-specification |
| Push CI | [49095160341](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49095160341) | documents + specification 2/2; browser adımı başarılı |
| PR CI | [49095164883](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49095164883) | documents + specification 2/2; browser adımı başarılı |
| Main | `40d86ce296dc4c5813fc99bd7c0c268b901413bd` | Çalışma başında doğrulandı; yazma yetkisi yok |
| Ortak master | v1.6 / Git blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843` | Üç depoda aynı içerik |

Geçmiş fb7e04d 2/4 runner uyumsuzluğu kaydı korunur. ubuntu-24.04 düzeltmesinden sonraki bu 4/4 yalnız `6eb7479` tabanını kanıtlar; yeni SHA'nın kabulü değildir.

### Kaynak sürüm ve kapsam

GitHub v1.2 `prototypes/session06/pazardayiz-v1.2.html` aynen korunur: blob `aede30e29934e80d01635028492b23bbdfa8c4b4`, SHA256 `5d4478a53ba9fe5124c36dbb6dc6a90579ee559904515abb6f11ff0ccd380540`. Önceki kişisel v1.3/384 kontrol dosyası erişilebilir depo/çalışma alanında bulunamadı. Yeni `prototypes/session06/pazardayiz-v1.4.html`, GitHub v1.2'den türetilmiş ayrı geliştirme sürümüdür; kurtarılmış eski v1.3 veya onun 384 kontrolü sayılmaz.

E01 katılım yolları; E17 sınırlı yerel CSV/mapping/profil/önizleme/karantina; E11 sentetik cihaz ve mali belirsizlik; ayrı Merkez C01 merkezi kategori yetki sözleşmesi. R06-17–23 TEST-PLAN.md'de. Testler eski 345 kontrolü v1.2 ve v1.4 için ayrı çalıştırır; ek kontroller gerçek tarayıcıda 199/199 başarılıdır.

### Bu yeni sürümün yerel doğrulanmış sonuçları / CI sınırı

| Kontrol | Durum |
|---|---|
| v1.2 mevcut 345 tarayıcı regresyonu | PASS: 108 düzen + 180 alternatif durum + 57 işlevsel; HTML baytları korunmuş |
| v1.4 mevcut 345 tarayıcı regresyonu | PASS: aynı 108 + 180 + 57; baseline assertion/check AST düğümleri tabanla aynı |
| v1.4 yeni kapsam tarayıcı kontrolleri / sayı | PASS: 199 ek kontrol; 0 JS hatası ve 0 HTTP(S) isteği |
| Yeni kapsam görsel inceleme | 390 px katılım/aktarım/merkez/cihaz ekranları incelendi; dört akışta kök yatay taşma yok; tam WCAG/görsel kabul değildir |
| 48 Markdown / 80 oturum / F01–80 / AC01–80 şartname denetimi | PASS: mevcut check_specification.py, test gevşetilmedi |
| Yeni commit SHA ve exact-head Push/PR CI | Commit sonrası doğrulanacak; henüz yeni SHA için CI başarısı iddiası yok |

Yerel sonuç GitHub Actions kabulü değildir. Yeni commit sonrasında Push/PR koşumları ve adım logları exact head ile doğrulanır; o SHA’nın sonucu ayrıca kaydedilir. Prototipteki sentetik veri/durum kontrolü gerçek API yetkisi, veri güvenliği, tam migration, native uygulama, sağlayıcı/cihaz/hukuk/pilot/üretim kabulünü kapatmaz. AC06 genel kabulü OPEN, 07 başlamadı; sonraki üçlü dilim Kuyumcu 06/60. D01–D24, 11 sektör, konsept 2, 48/80, 163 ana oturum ve 867 tahmini toplam program korunur.

### Sürüm, çalışma ortamı ve ek kontrol dağılımı

Test edilen v1.4 SHA256: `a240f98e9602d8e9574d2a58d5688e8671ec00c38aaf6bceeca4dbf99a3106f1`. Yerel gerçek tarayıcı Chromium `143.0.7499.0`, geçici çalışma ortamındaki sürümü sabitlenmiş `@sparticuz/chromium@143.0.4` paketi; Python Playwright `1.57.0`, standart launch parametreleri. CI, ubuntu-24.04 ve Playwright 1.57.0’ın kendi Chromium `143.0.7499.4` kurulumunu kullanmaya devam eder; yerel ve CI tarayıcısının patch sürümü aynı gösterilmez. Geçici yerel tarayıcı paketi uygulama bağımlılığı değildir.

| Ek kontrol grubu | Başarılı kontrol |
|---|---:|
| Kategori sihirbazı | 31 |
| Mali durum | 13 |
| Donanım | 33 |
| Düzen | 20 |
| Alan eşleme | 4 |
| Veri geçişi önizlemesi | 27 |
| Dosya akışı | 4 |
| Negatif senaryolar | 29 |
| Katılım yolları | 11 |
| Özel veri görünürlüğü | 20 |
| JS/network çalışma denetimi | 2 |
| Alternatif durumlar | 5 |
| Toplam | 199 |

Yeni v1.4 toplamı 345 + 199 = 544 gerçek tarayıcı kontrolü. Değişmeyen v1.2’nin ayrı 345 regresyonuyla bu dilimde 889 kontrol yürütüldü; bu sayı 889 farklı yeni özellik veya üretim kabulü değildir. Baseline dosyasına yalnız seçilebilir HTML yolu/tarayıcı yürütülebilir dosyası desteği eklendi; 37 mevcut assertion/check AST düğümü taban `6eb7479` ile aynı, tüm 345 koşum şartı korunur. Test edilmiş aynı v1.4 baytları üzerinde baseline ve ek testler geçti.

### Bulunan hatalar ve kök neden düzeltmeleri

Boş CSV satırlarının kayıt sayımından sessiz düşmesi giderildi; kayıt/karantina sayımı tutarlı tutuldu. Eksi işaretiyle başlayan formül benzeri CSV içerikleri ve sır alanı başlıklarının alternatif adları güvenli ret kapsamına alındı. Merkezi kategori ve cihaz işlemlerinin yalnız görsel buton durumuna güvenmesi yerine olay işleyicileri yetki/durum sınırını yeniden doğrular. Mali sorgu, daha önce tüketilmiş tekrar işlem hakkını sıfırlamaz. Asenkron dosya okumasında değişen veri/kapsamın eski onay veya geç dönen sonuçla uygulanması engellendi. İlgili negatif testler korunup genişletildi; başarısızlıkları geçirmek için assertion veya kabul kapısı gevşetilmedi.

KodPazar PR #8 `008b7a00e7b86dc3d5d8e32f707cef1b13cb1307`, PR #9 `19d61eb35d3e5e9eea6a50d604cc24f65b973cc5` ve Kuyumcu PR #1 `5d8b6ceb76550bfa1da3e38a2a751cb5768898ae` salt okunur yeniden incelendi. Core Push 49101787644 / PR 49101791558 36/36, Hub Push 49034985220 / PR 49034988555 36/36, Kuyumcu Push spec 49101213450 + teknik Push 49101213451 + PR spec 49101217254 4/4 gerçek job. Kuyumcu teknik logları MariaDB 154 PASS/154 farklı, Windows 111 PASS/45 farklı; üretim kabulü değil. Bu depolara yazılmadı; yeni Pazardayız SHA’sına bu sonuçlar aktarılmaz.


## 13.12.2026 — v1.4 uygulama commit’i için gerçek CI kanıtı

Uygulama commit’i [`3d84b0b250be02c4e8448177a123f78e08ad996b`](https://github.com/gokhanbdag-web/Pazardayiz/commit/3d84b0b250be02c4e8448177a123f78e08ad996b), dal `preparation/master-specification`, PR #1. [Push 49111147037](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49111147037) documents + specification **2/2**, [PR 49111151700](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49111151700) documents + specification **2/2**: toplam **4/4 gerçek job**, bütün job adımları success. İki run’ın `head_sha` alanı ve checkout sonrası `git rev-parse HEAD` çıktısı aynı exact SHA ile doğrulandı; PR merge adayı yanlışlıkla head yerine test edilmedi.

GitHub Chromium **143.0.7499.4** / Playwright **1.57.0** ile her iki specification job’ında korunmuş v1.2 **345/345**, v1.4 baseline **345/345** ve ek **199/199** geçti. v1.4 toplam **544/544**; 0 JS hatası ve 0 HTTP(S) isteği. Loglardaki v1.4 SHA256 `a240f98e9602d8e9574d2a58d5688e8671ec00c38aaf6bceeca4dbf99a3106f1`, yerelde test edilen dosyayla aynı. v1.2 SHA256 `5d4478a53ba9fe5124c36dbb6dc6a90579ee559904515abb6f11ff0ccd380540` değişmedi. Push specification job `151070972793`, PR specification job `151070986717`; ham loglar doğrudan okundu.

Bu kayıt, CI tamamlandıktan sonra yapılan yalnız hafıza/devir belgesi güncellemesidir ve kendi yeni commit SHA’sını oluşturur. Yukarıdaki başarı yalnız uygulama commit’ine aittir; bu kaydı içeren güncel PR head’inin Push/PR koşumları ayrıca doğrulanır. Güncel head için [PR #1](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) ve [Actions](https://github.com/gokhanbdag-web/Pazardayiz/actions) kayıtlarını yeniden oku; sonraki SHA’ya geçmiş başarıyı otomatik taşıma.

Yetkili 06 prototip geliştirme dilimi kod ve gerçek tarayıcı/CI kanıtıyla tamamlandı. **AC06 genel kabulü OPEN**, 07 başlamadı. 48 Markdown, D01–D24, 11 sektör, konsept 2, 80 oturum, 163 ana oturum ve 867 tahmini program korunur. Gerçek büyük katalog/Hub/sağlayıcı/cihaz/hukuk/pilot/üretim, tüm ekranların ayrıntılı kabulü ve tam font/WCAG/native kapıları açık. Üçlü sırada sonraki proje **Kuyumcu 06/60**, ardından açık KodPazar Core 15/15. Main merge, deploy, force push, canlı veya ücretli işlem ve diğer depo değişikliği yapılmadı.

## 13.12.2026 — 06/80 v1.5: sınırlı prototip kabul kaydı

AC06, 36 W06 ekranı (E01–E18/A01–A09/M01–M09), C06-01–10 ortak bileşeni ve R06-01–23 prototip/test izini kapsar. Yeni oturum veya özellik numarası açılmaz. Bu kapsamın ayrıntılı sentetik etkileşim, görsel/erişilebilirlik kontrolleri ve güncel Push/PR kanıtı tamamlandığında 06 prototip kabulü kapanabilir. Üretim WPF/Android/iOS, tam WCAG uygunluğu, gerçek Hub/sağlayıcı/cihaz, hukuki uzman görüşü, gerçek verili migration ve pilot kabulleri kendi mevcut numaralı oturumlarında açık kalır; bunlar 06 prototipinin tekrar tekrar çalıştırılmasını gerektiren yeni kapanış şartları değildir.

v1.5, GitHub v1.4 üzerinden yeni izlenebilir geliştirme sürümüdür. v1.2 ve v1.4 HTML baytları korunur; önceki kişisel v1.3/384 dosyası erişilebilir depo ve çalışma alanında bulunamadı, kurtarıldığı veya eski 384 kontrolün yeniden doğrulandığı iddia edilmez. v1.4 kaynak SHA256: `a240f98e9602d8e9574d2a58d5688e8671ec00c38aaf6bceeca4dbf99a3106f1`; yeni v1.5 SHA256: `0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838`.

**Yeni yerel kanıt:** `0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838` hashli v1.5 üzerinde Yerel Chromium 143.0.7499.0 / Playwright 1.57.0: v1.2 345/345; v1.4 544/544 (345+199); aynı final v1.5 HTML üzerinde 1624/1624 (korunan 345+199 ve yeni 1080). Üç sürüm toplamı 2513 kontrol yürütümüdür; 2513 ayrı yeni ürün şartı değildir. JS pageerror, HTTP(S) isteği ve console error: 0. Makinece okunabilir iz: [prototypes/session06/pazardayiz-v1.5-evidence.json](prototypes/session06/pazardayiz-v1.5-evidence.json); yerel screenshot manifest SHA256 `05eb9d5a226adba90c31bf82baea3aab22329bfa22d4d63296a50a584abda19e`. Yeni exact-head Push/PR kanıtı bekleniyor. Bu kayıt yalnız yukarıdaki HTML hashinin yerel sonucunu kesinleştirir. Bu kaydı taşıyan son çalışma dalı commit’inin literal checkout SHA, Push/PR run ve dört zorunlu job sonucu [PR #1 güncel kapanış kaydına](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) yazılacaktır. Bu metnin kendi commit hashini içermesi için yeni kanıt commit döngüsü kurulmaz; kabul kararı güncel PR head ile aynı SHA üzerinde 4/4 gerçek başarı ve görsel kapsam tamamlanması koşuluna bağlıdır.

D01–D24, D17 default OFF, D15 tek Hub vekili, D19 merkezi ürün/varyant kimliği, D21 bağımsız salt okunur arşiv, 11 sektör, konsept 2, 48 bağlayıcı Markdown, 80 Pazardayız oturumu, 163 sabit ana oturum ve 867 tahmini toplam program korunur. Master v1.6 §§13–16 uyarınca üç katılım yolu ve kaynak başına tek stok yazarı; eski yalnız masaüstü/yalnız kendi ERP kısıtlamasının tarihsel metni güncel yetki kuralı değildir. Başka projede çalışma, main merge, deploy, force push, canlı aktivasyon veya ücretli işlem yapılmaz.

### Bu head için ayrı kanıt satırları

| Kanıt | Kaynak / ölçüm | Sonuç |
|---|---|---|
| 48 şartnamenin tam okuması | Kaynak b46143c54e2297d7ee9e1d7970376beebe1a4232; 48/48; 291.710 bayt; manifest SHA256 c6243741b2450b8d81267a0f1e70b5727d28fa1eb9b5aa889ff6004edc6f8e31 | Tam okuma kaydı; ürün testi değildir |
| Arşiv v1.2 HTML / 345 kontrol | HTML `5d4478a53ba9fe5124c36dbb6dc6a90579ee559904515abb6f11ff0ccd380540`; ana test `45396f8f14e9ee474809ada71c131c4b1dd43e071373855af4ca82bc0a6bb53a`, baytları değişmedi | Yerel 345/345 PASS |
| Arşiv v1.4 HTML / 345+199 kontrol | HTML `a240f98e9602d8e9574d2a58d5688e8671ec00c38aaf6bceeca4dbf99a3106f1`; ek test `1b11bf11906befccc8239ce42d8b7dafcd6a9e59422052b94b1e10bd74e250b9`, baytları değişmedi | Yerel 544/544 PASS; 345+199 |
| v1.5 / eski 345 kontrol | 0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838 | Yerel 345/345 PASS |
| v1.5 / eski 199 ek kontrol | Aynı HTML hash | Yerel 199/199 PASS |
| v1.5 / yeni domain/a11y/negatif kontroller | `tools/check_session06_v15.py` / `d942f2200553bd6ee1d0ed91c6f9ea2b81c63120a7c016a38deecb17751c1cc5` | Yerel 1080/1080 PASS; 1624 toplam v1.5 |
| Görsel kayıt / inceleme | Yerel 324 PNG; manifest `05eb9d5a226adba90c31bf82baea3aab22329bfa22d4d63296a50a584abda19e`; GitHub artifact ID henüz oluşmadı | 324 PNG üretildi ve hash/boyut/çözümleme doğrulandı: 108 normal + 180 alternatif + 36 geçerli önizleme. ERP 162, Admin 81, Mobil 27 normal ve Mobil 45 alternatif + 9 önizleme görüntüsü gerçekten incelendi. Bu 324 görüntüde somut yerleşim engeli bulunmadı; inceleme yalnız belirtilen sentetik HTML ekranları, genişlikleri ve durumları kapsar, kullanıcı veya üretim kabulü değildir. Sınırlı görsel bulgular: bazı 768px mobil select alanlarında uzun seçeneğin sonu kısalır (M06 işlem, M08 orijinal sipariş, M09 hak talebi); karar öneki/etiket ve tam seçenek/önizleme korunur. ERP önizlemelerinde central/second, owner/profit ve pazardayiz/orders gibi iç sözleşme değerleri görünür. Bunlar kayıtlı prototip metin/yerleşim iyileştirmeleridir; sıfır görsel kusur veya tam WCAG/native uygunluk iddiası yoktur. |
| Exact-head Push | [PR #1](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) yeni head kanıtı; mevcut eski Push 49111336259 yeni sürüme ait değil | Yeni commit’te 2/2 job ve literal checkout doğrulaması bekleniyor |
| Exact-head PR | [PR #1](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) yeni head kanıtı; mevcut eski PR 49111341543 yeni sürüme ait değil | Yeni commit’te 2/2 job ve literal checkout doğrulaması bekleniyor |

Yerel çalıştırıcı/browser sürümü: Python 3.12.16 / Playwright 1.57.0 / Chromium 143.0.7499.0; yerel geçici Chromium paketi kullanıldı. CI çalıştırıcı/browser sürümü: Playwright 1.57.0 ve mevcut Ubuntu 24.04 kapısı korundu; yeni CI’daki gerçek Chromium patch sürümü logdan ayrıca doğrulanacak. Gerçek JS exception / HTTP(S) isteği sonucu: Yeni son yerel koşuda 0 JS pageerror / 0 HTTP(S) isteği / 0 console error. Farklı sürümlerde tekrar edilen 345 veya 199 kontroller farklı yeni ürün şartları gibi toplanmaz; toplam çağrı ve benzersiz kapsam sayıları ayrı etiketlenir. Node üzerinde geliştirici sözleşme önkontrolü ayrıca 104/104 idi; bu kayıt gerçek tarayıcı ve CI kanıtının yerine geçmez ve ana ürün kontrol toplamına eklenmez.

### Giderilen kök nedenler

- Yalnız genel işlem bildirimi üreten ekranlar, 36 ekrana özgü alan/önizleme/negatif doğrulama ve sayfa hafızası taslaklarıyla tamamlandı; A03/A05 düzenleme yetkisi almadı.
- Önizleme, onay ve uygulama aynı ekran/kapsam/kaynak/değer sürümüne bağlandı; alan veya kaynak değişince onay düşer. Ayrılmış eski handler, zorla enabled düğme, onaysız uygulama ve aynı planı tekrar tüketme reddedilir.
- Mobil sepet/satıcı/tutar ve orijinal iade miktarı korunur; unknown/pending ödeme veya mali sonuç tahsilata/tekrara izin vermez, yeni sorgu tüketilmiş tek tekrar planını yeniden açmaz.
- Geçersiz mobil alanın başlıktaki kaydırma altında kalması, ilgili alana focus ve merkeze görünür kaydırma ile giderildi; son hash üzerinde ilgili kontroller yeniden çalıştırıldı.
- Arial fallback ile kalan tipografi yerine lisans metniyle gömülü gerçek Manrope yüklenir; ilişkili alan hataları, görünür klavye odağı, aktif hedef boyutu ve ölçülen kontrast aynı tarayıcı koşusunda doğrulandı.

Eski 345/199 test dosyaları ve v1.2/v1.4 HTML baytları değiştirilmedi; yeni kontrol başarısı için eski kontroller gevşetilmedi.

### Kapanış sınırı

AC06, 36 W06 ekranı (E01–E18/A01–A09/M01–M09), C06-01–10 ortak bileşeni ve R06-01–23 prototip/test izini kapsar. Yeni oturum veya özellik numarası açılmaz. Bu kapsamın ayrıntılı sentetik etkileşim, görsel/erişilebilirlik kontrolleri ve güncel Push/PR kanıtı tamamlandığında 06 prototip kabulü kapanabilir. Üretim WPF/Android/iOS, tam WCAG uygunluğu, gerçek Hub/sağlayıcı/cihaz, hukuki uzman görüşü, gerçek verili migration ve pilot kabulleri kendi mevcut numaralı oturumlarında açık kalır; bunlar 06 prototipinin tekrar tekrar çalıştırılmasını gerektiren yeni kapanış şartları değildir.

Sınırlı görsel bulgular: bazı 768px mobil select alanlarında uzun seçeneğin sonu kısalır (M06 işlem, M08 orijinal sipariş, M09 hak talebi); karar öneki/etiket ve tam seçenek/önizleme korunur. ERP önizlemelerinde central/second, owner/profit ve pazardayiz/orders gibi iç sözleşme değerleri görünür. Bunlar kayıtlı prototip metin/yerleşim iyileştirmeleridir; sıfır görsel kusur veya tam WCAG/native uygunluk iddiası yoktur.

Yeni 1080 kontrol dağılımı: archive1,async-source3,chart-a11y2,consent136,contrast36,domain70,domain-branch13,domain-negative103,domain-order1,external-context7,fiscal-context3,font2,guard34,job-state2,keyboard38,layout108,payment-state4,privacy22,readonly2,reflow36,replay68,return-state1,route-focus6,runtime4,sector11,sector-negative11,stale-context36,state180,target-size36,validation-a11y104. Gruplar test iddiası sayılarıdır; aynı iş kuralının negatif/tekrar/durum kombinasyonları farklı ürün özellikleri olarak sayılmaz.

Tam 36 W + 10 C + 23 R eşlemesinin kalıcı makine kaydı: [prototypes/session06/pazardayiz-v1.5-evidence.json](prototypes/session06/pazardayiz-v1.5-evidence.json). R06-10, yeni exact-head 4/4 kapısını taşır; bütün ileri üretim programını AC06’ya ekleyen sınırsız bir liste değildir.
