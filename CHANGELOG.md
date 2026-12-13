# Değişiklik geçmişi

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

2026-12-12 — 01/80 yerel dokümantasyon başlangıcı. 48 Markdown belgesi, seçilmiş görsel, önerilen dokümantasyon CI ve yerel statik doğrulama. Depo erişilemedi; GitHub commit, PR ve CI yok. Üretim sürümü yok.

2026-12-12 — Kullanıcı Public depo tercihini onayladı; başlangıç README ve ayrı hazırlık dalı oluşturuldu. 48 belge aktarım paketi, tasarım checksum ve CI kontrolü. AC01 henüz açık; gerçek koşum kanıtları ayrı raporlanır.

2026-12-12 — D14 kullanıcı onayı: PNG ve checksum şartı kaldırıldı. Konsept 2 yazılı şartnamesi korunur; 48 belge, 80 oturum, F/AC ve diğer kabul kuralları değişmedi. Yeni exact-head CI kabulü PR #1 üzerinde kaydedilir.

2026-12-12 — 01 kabul 4/4. 02 resmi kaynak araştırması; D15 Hub vekil ve izolasyon, D16 ekosisteme bağlı ücretsiz lisans, D17 hukuk kapısı; R02-01–08. Pazarama belirsiz alanları açık. 48/80 korunur; üretim kodu yok.

03/80: 13.12.2026 R03-01–08 / S03-01–07 ve D18–D21; mevcut 48/80 ve geçmiş CI korunur. 03 dokümantasyon kabulü yalnız PR #1 exact-head 4/4 kanıtıyla; gerçek pilot 77, sağlayıcı 78, hukuki 04, üretim 80 ayrı. F19–24/30 katalog bypass, F29/33/69/71/72/79 teknik görünürlük ve F50/52/64 bağımsız arşiv testleri.

04/80 13.12.2026: 03 kabul 9f51f67fde1ffd70433b7f7115558b38be9b1777 Push 49031414738 ve PR 49031419807 4/4. S04-01–11/R04-01–12 ve OPEN-04A–F, D15–D21 korunur. 04 exact-head CI ve PR kapanış beklenir; uzman/üretim/cihaz/sağlayıcı kabulü yapılmadı.

05/80 13.12.2026: 04 kabul 4f7e7a7754c6a593d495ac69ea418d6d6ca42e58, Push 49045543960 ve PR 49045545753 4/4. W05-01–30/C05-01–10/R05-01–10, yerel HTML mock (sohbet teslimi), Chromium DOM 150/150 layout, 3 mock state, 5 genel durum; gerçek font ve tam navigasyon/üretim E2E yapılmadı. GitHub exact-head 4/4 ve PR kapanış kanıtı ayrı. 06/25–36/73/79 gerçek UI, D17 ve diğer hukuk/sağlayıcı kapıları OPEN. D14 PNG/checksum zorunlu değil. 48/80 korunur.


## 06/80 güncel devam kaydı (önceki tarihsel durumlara üstün)
13.12.2026 — AC05 kabul SHA a5cad4077eb2ef18fbeb79ee75fd0c473ae3ec0b, Push 49083025197 ve PR 49083029379 4/4 gerçek job doğrulandı. AC06 ilk çalışma: W06-E01–E18, W06-A01–A09, W06-M01–M09; C06-01–10/R06-01–10. Yerel HTML prototipi 36 ekran grubu; Chromium set_content (file:// ortam politikası engelledi), 108/108 H1 ve root overflow kontrolü, 180/180 alternatif durum; 11 profil seçeneği/elektronik alanı, D23 iki boş fiyat alanı, 1000 TL sentetik örnek net 904 TL, açık onay, değişimde tekrar onay, mock gönderim (Hub çağrısı yok), 0 JS pageerror/0 HTTP(S) isteği. Sentetik nakit eşitliği gerçek ekonomik kâr değildir; gerçek KDV/tevkifat/tarife ve D24 doğrulanmış rakip fiyatı açık. HTML sohbet teslimi, 48 Markdown dosyası korunur. İlk görsel inceleme E05; ayrıntılı ekran/iş akışı, gerçek font, WCAG, native Windows/Android/iOS, gerçek cihaz/sağlayıcı/hukuk ve üretim E2E açık. AC06 kabul edilmedi; exact-head CI ve kapsam incelemesi sonraki Pazardayız turunda. D01–D24, konsept 2, D17 default OFF, D15 Hub vekili, D21 bağımsız arşiv, 80/48 değişmez; 07 başlamadı. Üçlü döngü master v1.1 blob 24e01d19d4c936140f3a7e2443bd4a22885a66de; sıradaki Kuyumcu 06/60, sonra KodPazar açık Core 15/15. Main merge, deploy, üretim kodu veya diğer proje çalışma dalına yazma yok.


## 13.12.2026 — 06/80 yetkili v1.4 geliştirme dilimi

GitHub v1.2 korunarak yeni v1.4 prototipi geliştirildi. Kişisel v1.3/384 dosyası erişilebilir depo/çalışma alanında bulunamadı; eski sürümün kurtarıldığı iddia edilmez. E01 üç katılım yolu/tek stok yazarı, E17 yerel sınırlı CSV dry-run/alan eşleme/profil/önizleme/karantina, E11 sentetik cihaz/mali işlem sorgusu, ayrı Merkez C01 KodPazar kategori yetki sözleşmesi gösterimi; A03/A05 salt okunur. R06-17–23 yeni alt izleri, mevcut 36 ekran/80 F/AC/48 Markdown ve 345 regresyon korunur.

Taban `6eb74798d23559f04b5a14d486e42df7f5813b4c` Push 49095160341 + PR 49095164883 4/4 yeniden doğrulandı. Yerel gerçek Chromium testleri PASS: v1.2 345/345, v1.4 345/345 korunmuş regresyon + 199/199 yeni kapsam = 544/544. İki sürümde toplam 889 kontrol çalıştırıldı; bu 889 farklı yeni özellik değildir. Yeni commit ve exact-head Push/PR CI commit sonrası doğrulanacak; taban SHA başarısı yeni SHA’ya taşınmaz. Ortak master v1.6 eşit blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843`, 163 sabit ana oturum ve 867 tahmini toplam program. AC06 OPEN, 07 yok; sıradaki Kuyumcu 06/60, sonra açık Core 15/15. Main merge/deploy/force push/diğer depo/canlı aktivasyon/ücretli işlem yok; gerçek provider/cihaz/hukuk/pilot/üretim kabulü iddiası yok.


### v1.4 CI kanıt kaydı — 13.12.2026

Uygulama `3d84b0b250be02c4e8448177a123f78e08ad996b` için [Push 49111147037](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49111147037) ve [PR 49111151700](https://github.com/gokhanbdag-web/Pazardayiz/actions/runs/49111151700) toplam 4/4; Chromium143.0.7499.4 üzerinde v1.2 345 ve v1.4 544 gerçek kontrol başarılı. Hafıza/devir kanıtı ayrı commit ile yazıldı; onun güncel head CI’sı ayrıca doğrulanır. AC06 OPEN, 07 yok; sıradaki Kuyumcu06/60.

## 13.12.2026 — 06/80 v1.5: sınırlı prototip kabul kaydı

v1.5, GitHub v1.4 üzerinden yeni izlenebilir geliştirme sürümüdür. v1.2 ve v1.4 HTML baytları korunur; önceki kişisel v1.3/384 dosyası erişilebilir depo ve çalışma alanında bulunamadı, kurtarıldığı veya eski 384 kontrolün yeniden doğrulandığı iddia edilmez. v1.4 kaynak SHA256: `a240f98e9602d8e9574d2a58d5688e8671ec00c38aaf6bceeca4dbf99a3106f1`; yeni v1.5 SHA256: `0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838`.

- 36 ekran grubuna alana özgü geçerli/olumsuz örnek, önizleme ve sayfa hafızasında kayıt; A03/A05 salt okunur.
- İncelenen değer/kaynak/kapsam değişince onayı iptal eden ortak motor; açık ayrı onay, eski event handler ve tekrar planı engelleri.
- Aynı mobil sepet/tutar, kendi sipariş ve orijinal iade sınırı; varsayılan kapalı izinler ve kamu/özel veri ayrımı.
- Konsept 2 ve 11 sektör korunarak gerçek font ve ölçülebilir prototip erişilebilirliği/görsel kanıtı için çalışma.
- Eski v1.2/v1.4 ve 345/199 regresyonların korunması; yeni test/kanıt sayılarını gerçek çıktıyla tamamlama.

### Giderilen kök nedenler

- Yalnız genel işlem bildirimi üreten ekranlar, 36 ekrana özgü alan/önizleme/negatif doğrulama ve sayfa hafızası taslaklarıyla tamamlandı; A03/A05 düzenleme yetkisi almadı.
- Önizleme, onay ve uygulama aynı ekran/kapsam/kaynak/değer sürümüne bağlandı; alan veya kaynak değişince onay düşer. Ayrılmış eski handler, zorla enabled düğme, onaysız uygulama ve aynı planı tekrar tüketme reddedilir.
- Mobil sepet/satıcı/tutar ve orijinal iade miktarı korunur; unknown/pending ödeme veya mali sonuç tahsilata/tekrara izin vermez, yeni sorgu tüketilmiş tek tekrar planını yeniden açmaz.
- Geçersiz mobil alanın başlıktaki kaydırma altında kalması, ilgili alana focus ve merkeze görünür kaydırma ile giderildi; son hash üzerinde ilgili kontroller yeniden çalıştırıldı.
- Arial fallback ile kalan tipografi yerine lisans metniyle gömülü gerçek Manrope yüklenir; ilişkili alan hataları, görünür klavye odağı, aktif hedef boyutu ve ölçülen kontrast aynı tarayıcı koşusunda doğrulandı.

Eski 345/199 test dosyaları ve v1.2/v1.4 HTML baytları değiştirilmedi; yeni kontrol başarısı için eski kontroller gevşetilmedi.

**Yeni yerel kanıt:** `0795a1aaec460c897272691611689568af54262824fb2d82be864cbbbac15838` hashli v1.5 üzerinde Yerel Chromium 143.0.7499.0 / Playwright 1.57.0: v1.2 345/345; v1.4 544/544 (345+199); aynı final v1.5 HTML üzerinde 1624/1624 (korunan 345+199 ve yeni 1080). Üç sürüm toplamı 2513 kontrol yürütümüdür; 2513 ayrı yeni ürün şartı değildir. JS pageerror, HTTP(S) isteği ve console error: 0. Makinece okunabilir iz: [prototypes/session06/pazardayiz-v1.5-evidence.json](prototypes/session06/pazardayiz-v1.5-evidence.json); yerel screenshot manifest SHA256 `05eb9d5a226adba90c31bf82baea3aab22329bfa22d4d63296a50a584abda19e`. Yeni exact-head Push/PR kanıtı bekleniyor. Bu kayıt yalnız yukarıdaki HTML hashinin yerel sonucunu kesinleştirir. Bu kaydı taşıyan son çalışma dalı commit’inin literal checkout SHA, Push/PR run ve dört zorunlu job sonucu [PR #1 güncel kapanış kaydına](https://github.com/gokhanbdag-web/Pazardayiz/pull/1) yazılacaktır. Bu metnin kendi commit hashini içermesi için yeni kanıt commit döngüsü kurulmaz; kabul kararı güncel PR head ile aynı SHA üzerinde 4/4 gerçek başarı ve görsel kapsam tamamlanması koşuluna bağlıdır.

AC06, 36 W06 ekranı (E01–E18/A01–A09/M01–M09), C06-01–10 ortak bileşeni ve R06-01–23 prototip/test izini kapsar. Yeni oturum veya özellik numarası açılmaz. Bu kapsamın ayrıntılı sentetik etkileşim, görsel/erişilebilirlik kontrolleri ve güncel Push/PR kanıtı tamamlandığında 06 prototip kabulü kapanabilir. Üretim WPF/Android/iOS, tam WCAG uygunluğu, gerçek Hub/sağlayıcı/cihaz, hukuki uzman görüşü, gerçek verili migration ve pilot kabulleri kendi mevcut numaralı oturumlarında açık kalır; bunlar 06 prototipinin tekrar tekrar çalıştırılmasını gerektiren yeni kapanış şartları değildir.
