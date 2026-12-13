# Test sonuçları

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
