# Test sonuçları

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
