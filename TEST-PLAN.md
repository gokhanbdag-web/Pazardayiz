# Test planı

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

01 dokümantasyon: 48 belge, 80 sıralı oturum, F/AC izlenebilirliği, onaylı yazılı tasarım şartnamesi ve karar tutarlılığı (D14; PNG/hash zorunlu değil), açık durum, workflow lint. 08 kesin CI sayısı ve zorunlu matris; PHP 8.5/MariaDB clean+upgrade, unit/integration, API/security, Playwright responsive, Windows build/install/SQLite/offline, POS donanım, Hub contract + sandbox/live, Android/iOS build, performans/concurrency. Push ve PR exact head, required jobs success; skipped/cancelled başarısız kabul edilir. Fixture ve canlı ayrımı, regresyon. Kapsam ve risk bazlı negatif test; test verisi gerçek müşteri bilgisi içermez. 77–78 gerçek pilot/sağlayıcı; 79 tüm F/AC audit.

AC02 statik: R02-01–08 ve D15–D17, 6 rakip/source URL, UNKNOWN açık ve hedef oturum, 48/80/F/AC; yeni CI design ve D14 korunur. Runtime test planı 04 hukuk ve 07/08, 21, 50/52, 63/64, 65–68,75/77/78; negatif route/cross tenant, license/device revoke, offline expiry/quota/clock, read-only/export, secret no leak, current stock consistency, real provider. Gerçek test yapılmış sayılmaz.

03/80: 13.12.2026 R03-01–08 / S03-01–07 ve D18–D21; mevcut 48/80 ve geçmiş CI korunur. 03 dokümantasyon kabulü yalnız PR #1 exact-head 4/4 kanıtıyla; gerçek pilot 77, sağlayıcı 78, hukuki 04, üretim 80 ayrı. F19–24/30 katalog bypass, F29/33/69/71/72/79 teknik görünürlük ve F50/52/64 bağımsız arşiv testleri.

## 04/80 negatif ve olumlu kabul vakaları
R04-01 eksik ETBİS/kimlik ve eşik versiyonu → canlı kapalı (21/80); R04-02 geriye dönük komisyon değişimi ve eksik sözleşme → deny (21/45); R04-03 açıklama süresi dolmadan fesih/fiyat sebebi/stockout → deny, acil gerekçe audit, açık sipariş ve arşiv korunur (50/52/64/75); R04-04 rakip fiyat eşitleme ve gizli veri sızıntısı → deny, bağımsız fiyat kabul (20/30/67); R04-05 eksik ön bilgi/gizli ücret/teslim gecikmesi → ödeme engeli veya yasal çözüm (36/42); R04-06 14 gün, cep telefonu iadesi, kargo, kısmi ve taksitli iade → doğru olay/süre/tek ödeme (43–48); R04-07 cookie ret, tenant export, silme/restore, yurt dışı aktarım, 72 saat olay tatbikatı → hukuki sebep/izolasyon (14/75); R04-08 yetkisiz PSP/çift tahsilat/izin iptali → deny ve mutabakat (37–48/78); R04-09 beş iş günü, %1 tevkifat, muaf/istisna, iade, dönem/tatil → versioned ledger (45–48/78); R04-10 GİB e-belge ve mali cihaz arıza/retry, 2026/2027 sınırı → gerçek cihaz/entegratör ve doğru mali belge (58/68/77–78); R04-11 yasak/güvensiz ürün ve gerçek farklı varyant → yayın bloke/geri çağırma/itiraz, geçerli teklif korunur (24/69/75); R04-12 2026-08-01 sınırı, 10 gün geçmişi, eksik kanıt, izin iptali → doğru rozet/feed/opt-out (29/33/71–72/79). Bunlar ileri test senaryoları, bugün runtime test edilmedi.

## AC05 — R05 müşteri tasarımı ve ileri test matrisi
| ID | 05 tasarım kontrolü | Sonraki gerçek kabul |
|---|---|---|
| R05-01 | Konsept 2 token, logo, header/footer, masaüstü/mobil navigasyon, C05-01–10 | F25–26/F72/F79 gerçek görsel |
| R05-02 | W05-01–04 kategori/arama/filtre/marka, seçili chip, sıralama ve boş sonuç | F26–28 gerçek arama/URL/klavye |
| R05-03 | W05-05–06/08 tek ürün, varyant/satıcı seçimi, teklif/kargo/toplam, sponsorlu ayrım | F19–24/F29–31/F75/F79, sahte barkod/URL/ingress/yarış negatif |
| R05-04 | W05-07/09/16 geçmiş/target alarm/opt-in/fırsat kartı | F29/F33/F71–72 doğrulanmış fiyat ve 10 gün kuralı |
| R05-05 | W05-10–16/29 hesap, adres, izin, ret ve yasal metin | F14/F32–33/F75 veri ve auth |
| R05-06 | W05-17–20 çoklu satıcı sepeti, checkout, toplam, ödeme belirsizliği | F35–38/F48 gerçek E2E ve provider |
| R05-07 | W05-21–28 sipariş/paket, fatura, iade/cayma, yorum, destek | F34/F39–44/F68/F79 gerçek iş akışı |
| R05-08 | 30 W05 ekran × 5 referans genişlik, görünür h1, taşma, 3 mock state değişimi | 25–36/73/79 gerçek font, tüm focus/klavye, WCAG 2.2 AA ve Safari/Chrome/cihaz |
| R05-09 | D20 SEO/GEO, canonical, schema, sitemap, feed, organik analiz ve gizlilik | F69/F72/F78/F79 gerçek veri ve onay |
| R05-10 | 6 genel ekran durumu, no offline payment, no private markup, 404 ve bakım | F14/F36/F73/F75/F79 gerçek güvenlik ve durum testi |

05 yerel prototip kanıtı: HTML içerik Chromium DOM'a set_content ile yüklenerek dış ağ ve font isteği kapalı; 30 ekran × 320/390/768/1024/1440 = 150 kontrol, document scrollWidth ve tek H1; 0 taşma, 0 JS pageerror. Mock sepete ekle sayacı, seçili satıcı state ve alarm flag (3); 5 alternatif durum DOM render (loading/empty/error/offline/denied). Masaüstü ve mobil ana sayfa görselleri yerel inceleme. Doğrudan file:// ve test adresi navigation ortam politikası ile engellendi; tam route history/klavye, gerçek font, kontrast ölçümü, ödeme, veri, ekran okuyucu, gerçek cihaz/SEO performans veya production E2E kabulü değil. Gerçek sayfalar 25–36/71–74/79. PNG/checksum zorunlu değil (D14).


## 06/80 test izi
| ID | Kapsam | Kanıt ve ileri kapı |
|---|---|---|
| R06-01 | W06-E01–E18 / A01–A09 / M01–M09 kapsam ve F izleri | Yerel prototip 36 ekran; ayrıntılı tasarım kabulü açık |
| R06-02 | D23 boş manuel fiyat, sentetik net hesap, açık onay ve fiyat değişince yeniden onay | Mock PASS; gerçek ekonomik kâr/vergi/tarife F45–48/F53 |
| R06-03 | D24 izinli güncel kaynak yoksa fiyat yok, eksik tarife kanal gönderimi kapalı | Mock görünüm; gerçek kaynak/Hub F65–67/F78 |
| R06-04 | 11 sektör profil seçimi ve nitelik alanları | 11 seçenek ve elektronik alanı mock PASS; dinamik schema F19/F53–54 |
| R06-05 | ERP özel finans/maliyet/cari/fiziksel veri admin/mobilde yok | Ayrı mock ekran alanları; gerçek API/tenant F75 |
| R06-06 | D17 default OFF, D21 arşiv, D15 tek Hub ve offline lease | Tasarım; gerçek Windows/Hub/hukuk F50/F52/F64–68 |
| R06-07 | POS mali cihaz ve gerçek ödeme onayı; offline kart fail-closed | Mock; gerçek mali cihaz F57–58/F77–78 |
| R06-08 | 36 ekran × 3 referans genişlik, H1/root overflow | 108/108 yerel Chromium PASS; WPF DPI, iOS/Android, gerçek font ve WCAG açık |
| R06-09 | 36 ekran × 5 alternatif durum; veri tablosu ve mock CTA yok | 180/180 yerel Chromium PASS; gerçek role/tenant ve offline F75/F77 |
| R06-10 | Gerçek GitHub exact-head dokümantasyon CI, 48/80/F/AC korunması | Yeni head Push/PR 4/4 beklenir; runtime/üretim değildir |


## EKOSİSTEM-02 / 13.12.2026 — 06/80 ikinci tur (güncel)
R06-11 A03 merkezi çoklu hedef ve kendi projeksiyonu; E05 schema uyumsuzluğu ve yetki ret mock; gerçek iki kanal/replay/cross-app F17/F19/F65–67/F75. R06-12 E05 doğrudan %6 T-12 / inherited %4 T-11, missing/stale/overcap/unauthorized/schema, boş/invalid fiyat ve yeniden onay; 1000 TL örnek net 919,67/943,67 ve ekonomik kâr 148,33/168,33; gerçek F45–48/F53/F67/F78. R06-13 A05 eski snapshot ve yeni tarife read-only; gerçek order-line/refund/ledger/cap F45–48/F70/F78. R06-14 E10 SKU/adet sınırı/bekletme/kapalı ödeme, E12 iade miktarı/neden/taslak, M03/M05/M06 toplam ve ödeme fail closed; F35–38/F57–58/F74/F77. R06-15 18/18 Admin/Mobil render private marker; gerçek F75/F79. R06-16 108/108 layout,180/180 durum,57/57 mock functional,36 ekran paftası; exact-head 4/4 belge+browser CI, gerçek native/Manrope/WCAG ve ayrıntılı ekranlar açık.


## 13.12.2026 — 06/80 yetkili v1.4 geliştirme dilimi

R06-01–16 ve mevcut 345 tarayıcı kontrolü korunur. v1.2 arşiv dosyası aynı baytlarla saklanır; aynı 345 kontrol v1.4 üzerinde de çalıştırılır. Yeni davranışlar ayrı ek kontrollerle izlenir; yerel sonuç v1.2 345/345 ve v1.4 345/345 + 199/199 olarak TEST-RESULTS.md’de kayıtlıdır. Yeni exact-head CI ayrı doğrulanır.

| ID | Bu dilimde doğrulanacak davranış | Gerçek uygulama / ileri kabul |
|---|---|---|
| R06-17 | E01 üç katılım yolu, kaynak değişiminde tek stok yazarı, kendi hedef ve Hub rotası, desktop zorunluluğu olmaması | F21/F49–52/F65–68; gerçek satıcı/istemci kimliği ve yetkilendirme açık |
| R06-18 | Merkez C01 yetki sınırı; alt ağaç/istisna/üst yol, ad/#ID arama, sayfa/profil sürekliliği, kapsam ve sürüm değişince tekrar onay, retry/iptal/geçmiş ve yerel sunum korunması | F17–24/F65–68/F75; gerçek KodPazar/Hub merkezi uygulaması, büyük katalog ve iki hedef kabulü ayrı |
| R06-19 | E17 sınırlı CSV dry-run; bozuk/eksik kayıt, mükerrer kimlik, uygunsuz değer ve güvenli metin gösterimi; hataları sessiz atlamama | F24/F49–64/F75; gerçek kaynak adaptörü, dosya/DB güvenlik matrisi, yüksek hacim ve pilot ayrı |
| R06-20 | E17 alan/profil eşleştirme, önizleme ve karantina, kapsam değişince onay iptali; özel ERP verisini admin/mobil alana taşımama; tarihsel satış yeni sipariş/komisyon yaratmama | F53–62/F65–68; gerçek finans/stok mutabakatı, checkpoint/rollback ve kontrollü cutover ayrı |
| R06-21 | E11 sentetik cihaz eşleştirme/test/bağlantı durumu ve model/firmware kanıt eksikliği; yerel cihaz çalışması için gereksiz Hub bağımlılığı olmaması | F57–58/F63–64/F77–78 ve HD001–164; gerçek cihaz/üretici/servis kanıtı açık |
| R06-22 | E11 belirsiz mali işlem sorgusu; pending/unknown iken yeniden tahsilat yok, kart/PAN/CVV alanı ve mali fiş taklidi yok | R04-10; gerçek ödeme/fiş/mutabakat, elektrik/ağ kesintisi ve tekrar güvenliği gerçek cihazla doğrulanır |
| R06-23 | v1.2 ve v1.4 üzerinde eski 345 kontrol; yeni akışlarda düzen, label/ID, klavye ve hata/çevrimdışı/yetkisiz durumlar; JS/network denetimi | Tam WCAG/native/gerçek veri güvenliği kabulü değildir; exact-head Push/PR CI ayrıca doğrulanır |

Test adımı veya assertion gevşetilmez. Mevcut runner düzeltmesi ubuntu-24.04 ve Playwright 1.57.0 korunur. Test sonucu, kullanılan sürüm/dosya, SHA ve koşum bağıyla kaydedilir; eski SHA'nın kabulü yeni SHA'ya taşınmaz.
