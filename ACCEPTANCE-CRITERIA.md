# Oturum kabul kriterleri

## 13.12.2026 — P07/80 continuation, Master v1.8 / v0.3
Authorized draft PR1 preparation/master-specification; start efb9e00caf9adea1e5373409cb617b597fa87fc0, main 40d86ce296dc4c5813fc99bd7c0c268b901413bd. Three common docs refs af69cc34/7499c19a/bc2e0019, identical Master 5e64c6f47b4c22ee9421e1a937b37620a8221287 and plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. Parent Push49157016565 and PR49157020572 all four actual checkout logs verified; 10+11 P07 test methods and AC06 345/199/1080 regressions passed. AC06 historical accepted at 18da02f3 remains valid. Core 15e248b C15-A accepted on 285e3b0, current B01 CI failure; actual job151225004398 SQLSTATE HY000 1364 Field description doesn't have a default value, fix only in next authorized Core turn. Hub 19d61eb3 0/8; K06 28ed973 4/4 recorded PR evidence, unresolved reconciliation. 25 historical +1/852 new =26/877, AC07 open.
[Finite review](contracts/07-DESIGN-REVIEW-V03.md), [v0.3 scoped design](contracts/07-design-v03.json), [I01 current pinned inventory](contracts/07-I01-current-inventory.json). 181 original entity IDs, 53 original relation triples retained plus 20 new classified relations (73 total); cross-zone verified references, not cross-DB SQL/FK. 17 original wire operations, 21 old P07 tests retained; 10 new isolated Python/SQLite test methods for grant scope/method/right/expiry, stable source identity across versions, quarantine, per-stream sequence/outbox rollback, refund cap, fiscal one-use, ERD preservation. Added one mandatory step to both specification jobs; documents jobs and AC06 tests untouched. New exact 4/4 pending; no local execution or production proof claimed. I01 65-file pinned manifest and reviewed subset, full semantic audit still separate/open. Remaining finite P07 review: typed wire/error, T01/T02 state/close, T04 effective interval/inheritance, T05 approval/cutover, owner/key/threat review and fresh exact-head CI. Actual crypto/MariaDB race/Hub/native device/provider/legal/pilot gates remain at existing downstream sessions. All F/AC01–80, D01–24, 11 profiles, concept2, D17 OFF, prior prototype bytes and tests unchanged. P08 not started.
Next ONLY Kuyumcu K06 continuation: verify live exact-head 4/4, A01–13 and remote vs unsubmitted candidate reconciliation, inaccessible bytes not assumed; no K07 until acceptance. Then Core C15-B repair required description fixture, verify full new 36/36; then P07 continuation unless AC07 accepted. Only own authorized working branch; no main merge/deploy/force/other repo write. New source SHA and actual CI evidence in PR1, no inherited success.

> Earlier records below are historical; current PR1 evidence controls.

## Güncel P07/80 devam — Master v1.7 (13.12.2026)
Three master/plan copies identical blobs 586aad1768c448fe0290c40896836930207ba3f1/a006f53dd510c330bc1173154c3f90a0e9b6cf5e. P07 parent 1e17d7fc8331f053cbbb76b644b9ca1e1bee370f 4/4 verified (prior four exact checkout logs and 10 tests in both event runs). K06 20a8aa5 4/4 verified, K06 open; Core 285e3b0 new 36 jobs pending at initial query, C15-A open; Hub 19d61eb3 unchanged 0/8. P07 design v0.2: [finite acceptance](contracts/07-DESIGN-ACCEPTANCE.md), 181 logical entities/53 selected relations, 17 critical operation design contracts, 11 new test methods and I01 baseline 60 file manifest. Three stock writers by source, distinct source methods/rights, T01–07, threat and R07-01–10 matrix. This is design, no production SQL/PHP/API, real Windows/Hub/crypto/DB concurrency/device/pilot acceptance. Prior test sources unchanged; new CI pending, no local runtime claimed. I01 full file-level semantic audit remains separately open. AC07 open until exact new 4/4 and design review; P08 not started. 25 historic accepts, 0/852 newly accepted; 877 planning budget. D01–24, 11 profiles, concept2, D17 OFF, WPF .NET10 and 345/199/1080 preserved. Only PZ branch, no main merge/deploy/force/other repo writes.

> Previous records below historical; current PR #1 exact-head evidence controls.


Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

AC01: doğru depo ve base doğrulanır; 48 belge ve onaylı 2 numaralı tasarımın yazılı şartnamesi hazırlık dalında; 80 oturum ve F izlenebilirliği; açık kararlar ve bağımlılıklar kaydedilir; taslak PR; exact final SHA Push/PR dokümantasyon CI başarı; kullanıcıya kanıtlı rapor. AC01 kabul edildi: aeefd50c8ef54789322ba2484107f5cba90d92ab, Push 49023518899 2/2 ve PR 49023524050 2/2; PR #1 geçmiş kabul kaydı korunur. Sonraki değişiklikler kendi exact-head CI ve kabul kapısına tabidir. D14 uyarınca PNG ve checksum kabul şartı değildir. AC02–AC80 aşağıdaki kapsam grupları için asgari kapıdır; 02–08 atomik test vakaları ile genişletilir. Her oturum gerçek gerekli test, güvenlik, regresyon, doküman, kanıt ve açık bağımlılık kontrolü. Dış sağlayıcı/sandbox/gerçek donanım/pilot şartları fixture ile kapatılamaz.

| ID | Kapsam | Asgari kanıt |
|---|---|---|
| AC01 | Proje anayasası, Master Prompt, kalıcı proje hafızası, bütün şartnameler ve çalışma kuralları | Depo, 48 belge, onaylı yazılı tasarım şartnamesi, taslak PR, exact-head Push/PR CI |
| AC02 | Rakip satıcı kabul şartları, katalog/yayın ve masaüstü bağlantı formu metadata araştırması | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC03 | Perakende, toptan ticaret, fiziksel mağaza ve sektörel ERP ihtiyaçlarının araştırılması | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC04 | İş modeli, ücretsiz yazılım politikası, komisyon, yasal yükümlülükler ve satıcı kazanma stratejisi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC05 | Pazardayız müşteri web sitesi, marka kimliği, premium tasarım ve responsive prototipler | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC06 | Windows ERP/POS, süper yönetim paneli ve mobil uygulama tasarım prototipleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC07 | Sunucu mimarisi, veritabanı, modüler yapı ve Universal Hub sözleşmelerinin belirlenmesi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC08 | Teknik prototipler, performans hedefleri, test matrisi ve hazırlık aşamasının nihai kabulü | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC09 | PHP 8.5 Core altyapısı, modüler yazılım mimarisi ve bağımlılık yönetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC10 | Otomatik kurulum, veritabanı migration, sürüm yönetimi, güncelleme ve bakım sistemi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC11 | Süper yönetici, müşteri, firma sahibi ve personel hesaplarının fiziksel izolasyonu | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC12 | Rol, yetki, şube, depo, personel, MFA ve oturum güvenliği | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC13 | REST API, OpenAPI belgeleri, API yetkileri, rate limiting ve cihaz kimlikleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC14 | Tenant izolasyonu, saldırı önleme, dosya güvenliği, şifreleme ve KVKK altyapısı | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC15 | Worker, görev kuyrukları, webhook, zamanlayıcı, outbox/inbox ve idempotency | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC16 | Bildirim motoru, e-posta, sistem logları, audit ve Core kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC17 | Merkezi Türkçe kategori ağacı, Shopify Product Taxonomy değerlendirmesi ve katalog aktarımı | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC18 | Merkezi marka, nitelik, nitelik değeri, kategori eşleştirme ve katalog talep sistemi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC19 | Ürün kimlikleri, barkod, GTIN, SKU, varyasyon ve sektörel ürün özellikleri; barkod bağımsız merkezi kimlik | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC20 | Ortak ürün kataloğu, çoklu satıcı teklifleri, Buy Box ve mükerrer ürün önleme; tüm yayın yollarında zorunlu Buy Box, mükerrer kontrol | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC21 | Firma üyeliği, ticari belge doğrulaması, sözleşmeler ve satıcı onay sistemi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC22 | Mağaza yönetimi, şubeler, depolar, cihaz aktivasyonu ve firma personeli | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC23 | Ürün fotoğrafları, videolar, medya optimizasyonu, moderasyon ve sahte ürün denetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC24 | Excel, CSV, XML, API ürün aktarımı ve merkezi katalog kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC25 | Premium ana sayfa, header, footer, mega menü ve dinamik vitrinler | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC26 | Kategori ve alt kategori sayfaları, banner, koleksiyon ve marka sayfaları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC27 | Gelişmiş ürün arama, otomatik tamamlama, eş anlamlılar ve yazım hatası toleransı | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC28 | Dinamik filtreleme, fiyat aralığı, sıralama, kategoriye özel nitelikler | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC29 | Premium ürün detay sayfası, fotoğraf, video, varyasyon ve teknik bilgiler; fiyat geçmişi ve canonical ürün URL | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC30 | Satıcı teklif karşılaştırması, Buy Box, teslimat ve fiyat karşılaştırması; bağımsız fiyat rekabeti ve doğrulanabilir karşılaştırma | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC31 | Satıcı mağazaları, mağaza vitrinleri, mağaza puanlama ve takip sistemi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC32 | Müşteri üyeliği, giriş, profil, adresler, güvenlik ve müşteri paneli | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC33 | Favoriler, kayıtlı aramalar, fiyat düşüşü ve stok bildirimleri; hedef fiyat ve izinli alarm | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC34 | Doğrulanmış yorumlar, ürün puanları, soru-cevap ve moderasyon | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC35 | Çoklu satıcı sepeti, kuponlar, kampanya hesaplamaları ve kargo seçenekleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC36 | Checkout, ön bilgilendirme, sipariş özeti ve müşteri arayüzü kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC37 | Universal Hub Payment sözleşmesi, platform ödeme hesapları ve admin bağlantı ekranları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC38 | Ödeme işlemleri, 3D Secure, taksit, güvenli rezervasyon ve çift tahsilat engelleme | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC39 | Çoklu satıcı sipariş motoru, alt siparişler ve sipariş durumları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC40 | Çoklu depo, parçalı gönderim, paketleme ve atomik stok tahsisi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC41 | Universal Hub kargo entegrasyonları, tarifeler, otomatik kargo hesaplamaları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC42 | Kargo etiketi, takip, teslimat, mağazadan teslim ve teslimat doğrulama | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC43 | Tam ve kısmi sipariş iptalleri, stok serbest bırakma ve ödeme iadesi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC44 | İade yönetimi, iade kargosu, uyuşmazlık ve müşteri destek sistemi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC45 | Kategori, satıcı, sözleşme ve kampanya bazlı komisyon motoru | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC46 | Alt üye işyeri, hakediş, komisyon KDV'si, tevkifat ve finansal kayıtlar | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC47 | Banka, ödeme sağlayıcısı, satıcı ve kargo finansal mutabakatı | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC48 | Ters ibraz, mali güvenlik, finansal tutarlılık ve ödeme/sipariş kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC49 | C# / .NET 10 / WPF masaüstü uygulamasının modüler temeli ve MVVM mimarisi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC50 | İmzalı EXE/MSI kurulumu, cihaz kaydı, firma aktivasyonu ve otomatik güncelleme | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC51 | Şifreli SQLite, yerel veri katmanı ve çevrimdışı işlem altyapısı | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC52 | Merkezi senkronizasyon, stok otoritesi, çevrimdışı tahsis ve çakışma yönetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC53 | Masaüstü ürün yönetimi, merkezi katalog, marka, varyasyon ve ürün yayınlama | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC54 | Barkod oluşturma, etiket yazdırma, seri numarası, lot ve sektörel ürün özellikleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC55 | Stok hareketleri, çoklu depo, raf, stok sayımı ve kritik stok yönetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC56 | Çoklu şube, depo transferi, satın alma, mal kabul ve tedarik yönetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC57 | Profesyonel barkodlu POS, hızlı satış, nakit, kart ve parçalı ödeme | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC58 | Fiziksel satış iadeleri, kasa açılış/kapanış, mali cihaz ve çevre birimi entegrasyonları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC59 | Müşteri yönetimi, CRM, sadakat, fiyat grupları ve müşteri cari hesapları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC60 | Tedarikçi yönetimi, tedarikçi cari hesapları, vadeli alış ve ödeme takibi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC61 | Ön muhasebe, kasa, banka, gelir, gider, tahsilat ve maliyet yönetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC62 | Personel, vardiya, prim, kârlılık, satış ve yönetim raporları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC63 | Güvenli uzaktan destek, cihaz güvenliği, yerel ve merkezi yedekleme, felaket kurtarma | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC64 | Gerçek Windows kurulum, güncelleme, offline, POS ve bütün ERP kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC65 | Pazardayız uygulama kaydı, otomatik firma binding, güvenli servis kimliği ve Hub yetkilendirmesi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC66 | Dinamik entegrasyon ekranları, sağlayıcı keşfi, güvenli API bilgisi girişi ve bağlantı yönetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC67 | Pazaryeri, e-ticaret, ürün, fiyat, stok, sipariş, kampanya ve iade entegrasyonlarının gerçek kabulü | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC68 | Ödeme, banka, kargo, e-belge, muhasebe entegrasyonları ve kapsamlı Hub uçtan uca kabulü | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC69 | Premium süper yönetim paneli, dashboard, satıcı, müşteri, ürün ve operasyon yönetimi; organik trafik analiz paneli | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC70 | Finans yönetimi, risk merkezi, destek ekipleri, güvenlik, sistem sağlığı ve denetim | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC71 | Kampanyalar, kuponlar, sponsorlu ürünler, reklam motoru ve promosyon yönetimi; doğrulanmış fırsat kartları ve paylaşım | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC72 | Dinamik CMS, menü, sayfa yönetimi, SEO, GEO, sitemap ve yapılandırılmış veriler; Google Merchant Center ücretsiz listeleme ve teknik doğrulama | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC73 | Mobil PWA, push bildirimleri, mobil performans ve mobil alışveriş deneyimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC74 | Android ve iOS müşteri uygulamaları, güvenli API bağlantıları ve mobil kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC75 | Kapsamlı güvenlik denetimi, yetki izolasyonu, KVKK, veri sızıntısı ve saldırı testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC76 | Yük testleri, yüksek ürün hacmi, eşzamanlı sipariş, performans ve stok yarışları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC77 | Gerçek işletmelerle fiziksel mağaza, ERP/POS, cihaz ve offline pilot çalışmaları | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC78 | Gerçek ödeme, banka, kargo, e-belge ve harici pazaryeri sağlayıcı kabul testleri | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC79 | Bütün FEATURES.md maddeleri, ekranlar, belgeler, görsel kalite ve nihai regresyon denetimi | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |
| AC80 | Nihai proje kabulü, sürüm paketi, üretim hazırlığı ve açık onayla kontrollü canlı dağıtım | Kapsama özgü kabul vakaları, gerçek test ve güncel CI; gerekli onay/harici kanıt |

AC02: 6 rakip resmi kamu kaynakları, satıcı başvuru/evrak ve katalog ile form metadata matrisi, bilinmeyenlerin açık işaretlenmesi ve sahip/hedef oturum (Pazarama 21/66/78), R02-01–08 ve D15–D17, çelişen eski direct routing/yayın kararlarının düzeltilmesi, 48/80/F/AC ve onaylı tasarım korunması; exact-head Push/PR 4/4 ve PR kapanış kanıtı. 04 hukuk, 07/65 Hub yeni sözleşme, 21/66/78 gerçek firma/sağlayıcı erişimi ayrı kapı; 02 kamu araştırması gerçek canlı kabul değildir. 03 başlamadan doğrula.

AC03: R03-01–08 ve S03-01–07, en az 10 sektör, ortak/dinamik matris, açık UNKNOWN ve 04/77/78 kapıları; D18–D21, 48/80 ve önceki kabul korunur; exact-head Push/PR 4/4 ve PR kapanış. F19/20/24/30/53/75/79 tüm girişler ve eşzamanlılıkla sıfır teknik katalog bypass, %100 uygun teklif Buy Box; sahte veri otomatik tespit garantisi yok. F29/30/33/69/71/72/79 D20 teknik standartlar; F78 Google Merchant Center gerçek uygunluk ve feed kontrolü, fiyat/stok tutarlılığı; organik trafik garantisi yok. F04/50/52/64 D21 arşiv erişim ve yasal gate; F45/67 D18 fiyat yaptırımı yok.

AC04: S04-01–11 resmi kaynak, R04-01–12 gereksinim ve test izi, OPEN-04A–F sahip ve canlı kapıları; önceki kararlar ve 48/80 korunur, fiyat yaptırımı yok, D17 default OFF ve D21 saklama-imha/bağımsız arşiv; tarihli tevkifat, 2026 indirim, e-belge, tüketici ve KVKK kuralları; exact-head Push/PR 4/4 ve PR kapanış. AC04 kamu araştırma/dokümantasyon kabulüdür; uzman görüşü, yasal uygunluk, gerçek cihaz/sağlayıcı ve üretim kabulü değildir.

AC05: Onaylı konsept 2 ve D14, 30 W05 ekranın desktop/mobile wireframe ve F izleri, C05-01–10 ortak bileşen, R05-01–10 test izi; D15–D24 ve R04 kapıları, 48/80 ve önceki kabul korunur. Sohbet yerel 30 ekran HTML prototipi ve Chromium DOM düzen testi 150/150, 3 mock state ve 5 genel durum kanıtı; gerçek font/route navigation/WCAG ve production E2E ayrı kabul, blokaj açık. D19 sıfır teknik Buy Box bypass hedefi üretim testinde; D20 standart teknik özellikler, D22–D24 sadece ERP/finans/Hub kapsamı. Exact-head Push/PR 4/4 ve PR kapanışı. AC05 prototip ve dokümantasyon kabulü; üretim, gerçek tasarım uygulaması, erişilebilirlik sertifikası, sağlayıcı ve hukuki kabul değildir.

AC05 D14: PNG/checksum zorunlu değildir; gerçek görsel kabul, onaylı konsept 2 ve sonraki uygulama testleri korunur.


AC06: W06-E01–E18, W06-A01–A09, W06-M01–M09, C06-01–10, R06-01–10; onaylı konsept 2 ve D01–D24, 48 belge ve 80 oturum. İlk HTML prototip diliminde 108/108 layout ve 180/180 alternatif durum mock kanıtı; D23 boş manuel kanal fiyatı ve açık onay, D24 eksik doğrulanmış kaynakta değer yok, D17 default OFF, D21 arşiv, D15 Hub vekili, özel veri ayrımı. Ayrıntılı tasarım/iş akışı incelemesi ve exact-head Push/PR 4/4 ile kapsam kabulü; üretim WPF/native, erişilebilirlik, gerçek sağlayıcı/cihaz ve hukuki kabul ilgili numaralı oturumlarda. AC06 açık; 07 başlamaz.


## EKOSİSTEM-02 / 13.12.2026 — 06/80 ikinci tur (güncel)
AC06 ikinci tur: R06-01–10 korunur; EKOSİSTEM-02 R06-11–16. 108/108 düzen+label/ID/main/H1, 180/180 alternatif durum, 57/57 işlevsel mock (39 etkileşim/sınır/profil + 18/18 Admin/Mobil private marker render), toplam 345, 0 JS/network. 36 ekran paftası, genel ve hedefli inceleme; üretim, native/gerçek auth/veri güvenliği değil. Diğer ekranlarda ayrıntılı iş akışı, gerçek font, tam klavye/WCAG ve görsel kabul açık. Yeni exact-head 4/4 (mevcut doküman ve yeni browser adımı) ve AC06 kapanışı olmadan 07 yok. Gerçek Hub/hukuk/sağlayıcı kabulü sonraki sabit oturumlarda.


## 13.12.2026 — 06/80 yetkili v1.4 geliştirme dilimi

AC06 kapsamında yeni R06-17–23 alt kabul izleri eklenir; AC01–AC80 ve mevcut R06-01–16 değişmez. Bu dilim v1.2'den izlenebilir yeni v1.4 prototipi, E01 üç katılım yolu, E17 kaynak/alan eşleştirme/önizleme, E11 donanım ve mali durum, ayrı Merkez C01 merkezi kategori sözleşmesi gösterimini kapsar. A03/A05 salt okunur, D01–D24, 11 sektör, konsept 2, 48 Markdown ve 80 oturum korunur.

Dilimin kanıtı: eski v1.2 baytları ve bütün 345 kontrol korunmuş; aynı 345 yeni sürümde çalışmış; yeni kapsam için gerçek tarayıcı kontrolleri ve görsel inceleme; son commit için Push/PR CI; kalıcı hafıza ve açık sınırlar. Önceki kişisel v1.3/384 dosyası bulunamadığından yeni v1.4 eski sürümün kurtarılmış kopyası veya eski 384 testin kanıtı sayılamaz.

AC06 genel kabulü halen OPEN. Bu dilimin kod/CI başarısı tek başına kalan 36 ekranın ayrıntılı domain akışı, gerçek font, tam klavye/WCAG ve görsel kabulünü kapatmaz; 07/80 başlamaz. Prototip, gerçek migration/Hub/cihaz/ödeme/sağlayıcı/hukuk/pilot veya üretim kabulü değildir. Yerel gerçek Chromium testleri PASS: v1.2 345/345, v1.4 345/345 korunmuş regresyon + 199/199 yeni kapsam = 544/544. İki sürümde toplam 889 kontrol çalıştırıldı; bu 889 farklı yeni özellik değildir. Yeni commit ve exact-head Push/PR CI commit sonrası doğrulanacak; taban SHA başarısı yeni SHA’ya taşınmaz. Ayrıntılı kanıt TEST-RESULTS.md; AC06 genel kabulü açık kalır.

## 13.12.2026 — 06/80 v1.5: sınırlı prototip kabul kaydı

AC06, 36 W06 ekranı (E01–E18/A01–A09/M01–M09), C06-01–10 ortak bileşeni ve R06-01–23 prototip/test izini kapsar. Yeni oturum veya özellik numarası açılmaz. Bu kapsamın ayrıntılı sentetik etkileşim, görsel/erişilebilirlik kontrolleri ve güncel Push/PR kanıtı tamamlandığında 06 prototip kabulü kapanabilir. Üretim WPF/Android/iOS, tam WCAG uygunluğu, gerçek Hub/sağlayıcı/cihaz, hukuki uzman görüşü, gerçek verili migration ve pilot kabulleri kendi mevcut numaralı oturumlarında açık kalır; bunlar 06 prototipinin tekrar tekrar çalıştırılmasını gerektiren yeni kapanış şartları değildir.

AC01–AC80 tablosu, C06-01–10 ve R06-01–23 kimlikleri değişmez. Bu ek, daha önce prototip ve ileri üretim kapılarının birlikte açık yazılmasından doğan yorum belirsizliğini giderir. Tasarım prototipinin sonlu kapanış kanıtı şudur:

1. W06 36 ekranın kendi bağlayıcı iş akışını gösteren somut alan/önizleme/negatif davranışı; görünür etki yalnız sentetik sayfa hafızasında.
2. 10 C06 bileşen ve 23 R06 test izinin güncel prototip kanıtına eşlenmesi; D01–D24/11 sektör/konsept 2/48/80 korunması.
3. Korunan 345 ve 199 regresyonlar ile yeni gerçek browser kontrolleri; source HTML/hash, checkout SHA ve run bilgisiyle ilişki.
4. Gerçek font yükleme, prototip klavye/focus/alan-hata/kontrast/44px/reflow ve kapsamı açık görsel inceleme. Bu ifade tam WCAG sertifikası veya native uygulama kabulü değildir.
5. Son head üzerinde gerçek Push ve PR checkout/test kanıtı ile dört zorunlu job; güncel kalıcı hafıza ve açık sonraki kapılar.

Sonuç: Yerel prototip kontrolleri ve sınırlı görsel inceleme tamam; yeni exact-head 4/4 doğrulamasıyla koşullu kapanış. 36 ekran, 10 ortak bileşen ve 23 test izi sonlu kapsamdır. Yerel 1624 kontrol doğrulandı; görsel inceleme bu kayıtta 324/324, yeni CI kapısı henüz doğrulanmadı. Bu yüzden 06 için nihai ACCEPTED sonucu burada uydurulmaz; PR #1 güncel exact-head kapanış kararı üst kayıttır. Kanıt eksik bir kalem varsa adı ve gerekli somut düzeltme yazılır; gelecekteki bütün ürün/sağlayıcı/kabul programı 06 kapanışına taşınmaz. 07 ancak 06 kabulü doğrulandıktan sonraki yetkili Pazardayız diliminde başlar.

**Yeni yerel kanıt:** `0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838` hashli v1.5 üzerinde Yerel Chromium 143.0.7499.0 / Playwright 1.57.0: v1.2 345/345; v1.4 544/544 (345+199); aynı final v1.5 HTML üzerinde 1624/1624 (korunan 345+199 ve yeni 1080). Üç sürüm toplamı 2513 kontrol yürütümüdür; 2513 ayrı yeni ürün şartı değildir. JS pageerror, HTTP(S) isteği ve console error: 0. Makinece okunabilir iz: [prototypes/session06/pazardayiz-v1.5-evidence.json](prototypes/session06/pazardayiz-v1.5-evidence.json); yerel screenshot manifest SHA256 `05eb9d5a226adba90c31bf82baea3aab22329bfa22d4d63296a50a584abda19e`. Yeni exact-head Push/PR kanıtı bekleniyor. Bu kayıt yalnız yukarıdaki HTML hashinin yerel sonucunu kesinleştirir. Bu kaydı taşıyan son çalışma dalı commit’inin literal checkout SHA, Push/PR run ve dört zorunlu job sonucu [PR #1 güncel kapanış kaydına](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) yazılacaktır. Bu metnin kendi commit hashini içermesi için yeni kanıt commit döngüsü kurulmaz; kabul kararı güncel PR head ile aynı SHA üzerinde 4/4 gerçek başarı ve görsel kapsam tamamlanması koşuluna bağlıdır.


## Güncel 001/852 — P07/80, Master v1.7 / 13.12.2026
Excel 852 benzersiz ID ve ilk 12 sıra doğrulandı; üç master aynı blob 586aad1768c448fe0290c40896836930207ba3f1, [plan özeti](https://github.com/gokhanbdag-web/Pazardayiz/blob/docs/ecosystem-master-prompt/ECOSYSTEM-COMPLETION-PLAN.md) a006f53dd510c330bc1173154c3f90a0e9b6cf5e. AC06 head 18da02f3... kabul, 4/4 ve 1624 prototip kontrolü korunur. Core e69573bd 35/36 (Chromium paket sunucusu 403), Hub 19d61eb3 0/8, Kuyumcu b8c0456c 4/4/K06 açık. P07 tasarım başladı: [mimari/ERD/API/otorite ve DLT01–06 fark matrisi](contracts/07-ARCHITECTURE-BOUNDARIES.md), SQLite ilişki fixture ve 10 Python test metodu (CI bekleniyor). Bunlar üretim API/Hub/DB/cihaz kabulü değildir; I01 tam izlenebilirlik, tam ERD/tehdit review, gerçek wire/transaction ve yeni exact-head 4/4 açık. AC07 açık, P08 başlamadı. Kabul edilen 25 tarihsel, yeni paket 0/852. D01–D24, 11 sektör, konsept2, D17 default OFF ve eski testler korunur. Core/Hub kaynak kodu değişmedi. Yalnız üç ortak docs dalı ve Pazardayız çalışma dalı; main/merge/deploy/force yok.
