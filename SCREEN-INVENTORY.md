# Ekran envanteri

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Web: home, category, search, brand, product, seller offer/store, favorite, account/address, cart, checkout, order/tracking, invoice, return, dispute, support, legal. Admin: dashboard, seller verification, catalog/moderation, online offer/stock, order/finance/settlement, disputes, campaign/ads/CMS, settings/payment Hub connections, roles/security/device health. ERP: login/device, dashboard, catalog/product, stock/warehouse/transfer/count, procurement, POS, returns, customer/supplier/cari, finance, staff/reports, integrations, settings/support. Mobil: web müşteri akışları. Her ekran loading/empty/error/permission-denied/offline durumları; role/tenant test, erişilebilirlik ve responsive. Ayrı konsept onayı yok.

R02: Windows ilk kayıt dinamik firma türü, temsilci/iletişim OTP, adres, vergi ve koşullu belgeler, sözleşme, başvuru takip/eksik/itiraz, mağaza oluşturma, ürün hazırlığı/yayın, cihaz/lisans durum ve uyarıları, salt okunur/export, dinamik Hub provider alanları ve OAuth. Admin başvuru/kanıt inceleme ve ölçülü askı, audit; sır gösterimi yok.

## 05/80 — Müşteri web wireframe ve responsive ekran sözleşmesi
Aşağıdaki 30 ekranın her biri için bileşen yerleşimi, route örneği (07 API/URL tasarımıyla kesinleşir), F izi, masaüstü/mobil akış ve negatif durum belirlenmiştir. Oklar okuma sırasıdır, iki kolon yan yana bölgeler; mobilden masaüstüne ayrı marka yok. 320/390/768/1024/1440 CSS px referans genişlikler. Yerel 30 ekranlı HTML prototipi sohbet teslimi, depoda 48 belge sınırı nedeniyle yeni dosya değildir. Bu tablo kalıcı düşük detaylı wireframe referansıdır; HTML prototip üretim kodu değildir.
| ID | Prototip anahtarı | URL örneği | Ekran | Özellik | Masaüstü wireframe | Mobil wireframe | Kritik kural |
|---|---|---|---|---|---|---|---|
| W05-01 | home | / | Ana sayfa | F25/F26 | Header/arama → mega menü → iki kolon hero → kategori grid → ürün/fırsat grid → footer | Logo/hesap/sepet → arama → kaydırılabilir kategori → hero → 2 kolon kart → alt menü | CMS vitrini, gerçek stok/teklif, örnek olmayan içerik; banner klavye ve durdurma |
| W05-02 | category | /kategori/{slug} | Kategori ve filtre | F26/F28 | Breadcrumb/H1 → sol nitelik filtresi + sağ grid/sıralama → sayfalama | Breadcrumb → filtre ve sırala → açılır filtre paneli → 2 kolon grid | Dinamik kategori nitelikleri, seçili chip, temizle, URL state, boş sonuç |
| W05-03 | search | /ara?q=… | Arama sonuçları | F27/F28 | Arama öneri paneli → sonuç/filtre/sıralama → grid | Arama alanı → öneri listesi → filtre aç → 2 kolon grid | Yazım hatası, eş anlam, debounce, geçmiş kullanıcı tercihi, noindex |
| W05-04 | brand | /marka/{slug} | Marka/ koleksiyon | F26 | Marka başlığı → kategori/filtre → ürün grid | Marka başlığı → filtre → 2 kolon grid | Merkezi marka alias; dinamik koleksiyon ve SEO, markasız ürün ayrımı |
| W05-05 | product | /urun/{slug}-{id} | Ürün detay | F29/F30 | Breadcrumb → galeri/thumbnail sol + varyant/teklif/CTA sağ → özellik/güvenlik/yorum/geçmiş | Galeri → başlık/varyant → teklif ve teslimat → CTA → satıcılar → özellikler → yorum | Tek canonical ürün ve varyant, tüm uygun satıcılar; gerçek seçili satıcı/stock/price snapshot |
| W05-06 | offers | /urun/{id}#teklifler | Tüm satıcı teklifleri | F30 | Sıralama açıklaması → satıcı/ürün fiyatı/kargo/toplam/teslim/puan satırları → seç | Her teklif tek kart; toplam maliyet ve satıcı seçimi görünür | Buy Box organik, fiyat/teslim/güvenilirlik nesnel; en düşük fiyat ayrı, sponsorlu ayrımı |
| W05-07 | history | /urun/{id}#fiyat-gecmisi | Fiyat geçmişi ve alarm | F29/F33 | Grafik/erişilebilir veri tablosu → dönem/koşullar → hedef fiyat ve izin | Grafik → veri tablosu → hedef fiyat/kanal → kaydet | Gerçek tarihli teklifler, eksik veri boş, 10 gün indirim kuralı sürümlü; opt-in/ret |
| W05-08 | store | /magaza/{slug} | Mağaza vitrini | F31 | Mağaza adı/puan/bilgiler → takip → ürün/filtre grid | Mağaza özeti → takip → ürün grid | Teklif linki canonical ürüne; mağaza özel kopya ürün sayfası açamaz |
| W05-09 | deals | /firsatlar | Fırsatlar ve paylaşım | F71 | Doğrulanmış fırsat filtre/grid → paylaşım önizleme | 2 kolon fırsat → native paylaş veya kopyala | Kaynak/zaman/koşul, kanıtsız ucuzluk rozeti yok, Open Graph |
| W05-10 | login | /giris | Giriş | F32 | Sade tek form → e-posta/şifre → güvenlik/yenileme | Tek kolon form, erişilebilir hata | Rate limit, MFA gerektiğinde, güvenli dönüş URL, ayrı müşteri oturumu |
| W05-11 | register | /uye-ol | Üyelik | F32 | Form → koşullar → ayrı isteğe bağlı izin → doğrulama | Tek kolon, alan bazlı hata/OTP | Aydınlatma ve sözleşme ayrı, ticari izin varsayılan kapalı |
| W05-12 | reset | /sifre-yenile | Şifre yenileme | F32 | E-posta → tek kullanımlık bağlantı → yeni şifre | Tek kolon adımlar | Hesap varlığını ifşa etme, süre ve tekrar sınırı |
| W05-13 | account | /hesabim | Hesap özeti | F32 | Sol hesap menüsü + özet/güvenlik/tercih kartları | Hesap sekmeleri → özet kartları | Yalnız kendi müşteri hesabı; oturum/şifre ve veri talepleri |
| W05-14 | addresses | /hesabim/adresler | Adresler | F32 | Adres listesi → ekle/düzenle formu | Adres kartları → tek kolon form | İl/ilçe, adres doğrulama, teslim/fatura ayrı, izinsiz paylaşım yok |
| W05-15 | favorites | /hesabim/favoriler | Favoriler ve takip | F33/F31 | Sol hesap menüsü + ürün/mağaza listesi | Liste/2 kolon → kaldır/takip | Fiyat ve stok güncelliği; liste boş/ürün kaldırıldı |
| W05-16 | alerts | /hesabim/bildirimler | Bildirimler ve alarmlar | F16/F33 | Alarm/okunmuş durum/kanal tercihleri → düzenle/iptal | Bildirim kartları → tercih ve kapatma | İşlemsel ve ticari ayrı, hedef fiyat ve opt-out |
| W05-17 | cart | /sepet | Çoklu satıcı sepeti | F35 | Satıcı/paket grupları sol → tutar özeti sağ | Satıcı kartları → kupon/teslimat → toplam CTA | Adet/stok/fiyat yeniden kontrol, kargo ve kupon satırları, silme/boş |
| W05-18 | checkout | /siparis/teslimat | Teslimat ve ön bilgilendirme | F36/F42 | Adres ve teslimat → sözleşme/ön bilgi sol + sabit özet sağ | Adım adım adres → teslimat → ön bilgi → özet | Vergi dahil toplam, teslimat seçeneği, kalıcı belge, onaysız ek masraf yok |
| W05-19 | payment | /siparis/odeme | Ödeme | F36/F37/F38 | Yetkili sağlayıcı paneli → ödeme yükümlülüğü açık CTA + özet | Özet → sağlayıcı yönlendirme → onay CTA | Hosted ödeme, 3DS, kart/CVV depolanmaz; tekrar tahsilat yok |
| W05-20 | result | /siparis/sonuc | Ödeme sonucu | F38/F39 | Başarılı/beklemede/başarısız kart → sonraki adım | Durum kartı → takip veya güvenli tekrar | Belirsiz ödeme sorgu, yanlış başarı yok; gerçek sipariş id ve referans |
| W05-21 | orders | /hesabim/siparisler | Siparişler | F39/F42 | Hesap menüsü + filtreli sipariş kartları | Sipariş kartı/filtre → detay | Kendi siparişi, satıcı alt sipariş ve tarih; teslim/iptal durumları |
| W05-22 | order | /hesabim/siparis/{id} | Sipariş detayı ve takip | F39/F42/F43/F44 | Paket zaman çizgisi → satırlar → belge/iade/destek | Her paket ayrı adım kartı → işlemler | Kısmi teslimat/iptal, gerçek kargo/teslimat kanıtı, mağazadan teslim |
| W05-23 | invoice | /hesabim/siparis/{id}/belgeler | Fatura ve belgeler | F46/F68 | Belge türü/tarih/satıcı → görüntüle/indir | Belge kartları → indir | Satıcı faturası ve sözleşme ayrı, yetki ve e-belge durumu |
| W05-24 | returns | /hesabim/iade | İptal/iade/cayma | F43/F44 | Sipariş/satır/adet → neden → kargo/iade takibi | Adımlı form → talep durumu | Cayma ve ayıplı mal ayrı; 14 gün genel, istisna ve kısmi ödeme |
| W05-25 | reviews | /urun/{id}#yorumlar | Yorumlar ve soru-cevap | F34 | Puan dağılımı → doğrulanmış yorum/soru → form | Özet → yorum kartı → erişilebilir form | Doğrulanmış satın alma, fotoğraf izinleri, moderasyon ve raporla |
| W05-26 | support | /hesabim/destek | Destek ve uyuşmazlık | F44 | Talep listesi + mesaj/konu/ek → takip | Talep kartı → mesaj ve durum | Sürekli talep kanalı, SLA ve güvenli ek; tüketici hakları engellenmez |
| W05-27 | help | /yardim | Yardım merkezi | F25/F44/F72 | Arama → konu kartları → makale ve destek | Konu listesi → makale → destek | CMS, güncel yasal bilgi; müşteri destek erişimi |
| W05-28 | legal | /yasal/{slug} | Yasal belgeler | F21/F36/F72 | Belge menüsü → tarihli okunabilir metin | Belge seçici → tam metin | Sürüm, yürürlük, ön bilgilendirme, cayma formu, gerçek hukuk onayı açık |
| W05-29 | privacy | /gizlilik-tercihleri | KVKK ve çerez tercihleri | F14/F32/F72 | Amaç/kategori kontrolü → eşit ret/kabul → talep | Tek kolon tercih ve ret → veri başvurusu | İsteğe bağlı varsayılan kapalı, kayıt ve geri alma, yasal saklama |
| W05-30 | notfound | 404 | Bulunamadı/bakım | F10/F25/F72 | Anlaşılır hata → arama/ana sayfa | Kısa hata → ana sayfa | HTTP 404/410/503 doğru, noindex gerekirse, sonsuz redirect yok |
Her W05 ekranı normal + loading + empty + error + offline + denied durumları: iskelet yalnız bekleyen veriyi temsil eder; boş durumda filtreyi sıfırla/yeniden dene; hata gerekçesi ve güvenli tekrar; offline eski fiyat/stock ile yeni ödeme yok; izin gerektiren ekranlarda veri sızmadan giriş; gerçek 404, bakım ve ödeme pending ayrıca. Her form label, hata ilişkilendirme, focus restore ve klavye; mobil menü/drawer Escape ve geri, browser history, safe-area. Açık satış butonu, onay öncesi toplam tutar ve satıcı, iade hakları. Tüm üretim durumları 25–36/39–48/71–74/79 gerçek browser ve cihaz kabulü.
D23/D24 yalnız ERP/satıcı 06/53 ve finans/Hub oturumları; müşteri webinde satıcı alış maliyeti, net hakediş, özel rakip verileri gösterilmez.


## 06/80 — İlk üç arayüz prototip paketi (13.12.2026)
36 ekran grubu, mevcut şartname kapsamı için ilk wireframe/HTML tasarım dilimi; ayrıntılı iş akışı ve gerçek native UI kabulü açık. E = Windows ERP/POS, A = süper yönetim, M = mobil müşteri. Masaüstü 768/1024/1440, mobil 320/390/768 CSS px test referansı. Ekran kimlikleri F/AC veya oturum numaralarını değiştirmez.

| ID | Ekran | Yerleşim/iş akışı | F izi |
|---|---|---|---|
| W06-E01 | Cihaz aktivasyonu ve üyelik | Firma tipi → temsilci/OTP → evrak/sözleşme → inceleme → cihaz/binding; pending | F21/F49–52/F65 |
| W06-E02 | ERP çalışma merkezi | Şube/depo seçimi → yetkili yerel KPI → işlem trendi → kritik stok ve kuyruk | F51/F55/F62 |
| W06-E03 | Ürün ve varyant kataloğu | Yerel SKU/arama → merkezi eşleşme → inceleme / yerel ürün → taslak | F19/F53–54 |
| W06-E04 | Ürün düzenleme ve sektör profili | 11 dinamik profil → SKU/merkezi kimlik → fiziksel alış/satış → nitelik/izleme | F19/F53–54 |
| W06-E05 | Pazaryerlerine gönder | Kanal başına boş fiyat → salt okunur eşit kâr hedefi / net hakediş / diğer mağaza fiyatı → açık onay → Hub | F45–48/F53/F65–67 |
| W06-E06 | Stok ve depo | Şube/depo/raf → fiziksel stok / ayrık tahsis / satılabilir → hareket | F52/F55 |
| W06-E07 | Sayım ve transfer | Kaynak/hedef → fark/transit → kabul; tek otorite | F55/F56 |
| W06-E08 | Satın alma ve mal kabul | Tedarikçi/belge → kısmi kabul → lot/seri/irsaliye | F56/F60 |
| W06-E09 | Barkod, etiket ve izlenebilirlik | SKU/barkod → seri/IMEI/lot/SKT/birim → etiket; GTIN tek kanıt değil | F54/F58 |
| W06-E10 | Hızlı POS satış | Barkod/arama → sepet/adet → yetkili indirim → beklet/nakit/kart/parçalı; mali onay | F57/F58 |
| W06-E11 | Kasa ve mali cihaz | Vardiya → kasa açılış/kapanış → cihaz durumu → mutabakat | F57/F58 |
| W06-E12 | Satış iadesi | Orijinal satır → miktar sınırı → ödeme/mali referans → taslak | F58 |
| W06-E13 | Müşteri ve cari | Yerel CRM → sadakat/vade/bakiye → tahsilat; özel veri | F59/F61 |
| W06-E14 | Tedarikçi ve cari | Vade/belge → alış/ödeme → bakiye | F60/F61 |
| W06-E15 | Ön muhasebe ve finans | Kasa/banka → gelir/gider → maliyet/kâr; resmi defter değil | F61 |
| W06-E16 | Personel, şube ve raporlar | Rol/şube/kasa → vardiya/prim → yetkili rapor/export | F51/F62 |
| W06-E17 | Hub bağlantıları ve online işlemler | Yetkili capability/OAuth → bağlantı → sipariş/kargo/e-belge; sır yok | F65–68 |
| W06-E18 | Offline, lisans, arşiv ve destek | D17 default OFF → lease/tahsis → mutabakat → bağımsız arşiv → onaylı destek | F50/F52/F63–64 |
| W06-A01 | Platform kontrol merkezi | Kendi online KPI → işlem eğilimi → yayın/destek; özel ERP yok | F69 |
| W06-A02 | Satıcı başvurusu ve doğrulama | Belge → gerekçeli inceleme → eksik/itiraz | F21/F69 |
| W06-A03 | Merkezi katalog ve moderasyon | Canonical varyant → aday eşleşme → inceleme/merge geçmişi → Buy Box | F19–24/F30/F69 |
| W06-A04 | Yayın ve online siparişler | Satılabilir stok projeksiyonu → online sipariş/kargo/iade/uyuşmazlık | F39–44/F69 |
| W06-A05 | Komisyon, ödeme ve hakediş | Online mutabakat → tarife onay kapısı → D22 hedef ve tavan | F37/F45–48/F70 |
| W06-A06 | Destek, risk ve yetkiler | Rol/tenant → gerekçeli talep → denetim; D17 OFF | F70/F75 |
| W06-A07 | Kampanya ve fırsatlar | Kupon/sponsor etiketi → fiyat geçmişi kanıtı → taslak | F71 |
| W06-A08 | CMS, SEO ve organik trafik | Sayfa/menü → sitemap/canonical/Google Merchant → ölçüm | F69/F72 |
| W06-A09 | Sistem sağlığı ve Hub | Yetkili teknik sağlık → olay/queue → denetim; sır/özel veri yok | F68/F70/F75 |
| W06-M01 | Keşfet | Vitrin → kategori/arama → ürün kartları/fırsat → alt menü | F25–28/F73–74 |
| W06-M02 | Arama ve filtreler | Arama → nitelik/sıralama/temizle → sonuçlar | F27/F28/F74 |
| W06-M03 | Ürün ve satıcı teklifleri | Canonical varyant → uygun teklif / teslimat / Buy Box → sepet | F29/F30/F74 |
| W06-M04 | Favoriler ve fiyat alarmı | Favori → fiyat geçmişi → opt-in alarm | F33/F73–74 |
| W06-M05 | Sepet ve teslimat | Satıcı → toplam/kargo → stok yeniden doğrulama | F35/F36/F74 |
| W06-M06 | Ödeme | Toplam → yetkili ödeme akışı → açık onay / pending; offline ödeme yok | F36–38/F74 |
| W06-M07 | Sipariş ve takip | Kendi sipariş → paket/kargo/fatura → takip | F39–44/F74 |
| W06-M08 | İade ve destek | Orijinal sipariş → neden/koşul → talep takibi | F43/F44/F74 |
| W06-M09 | Hesabım ve gizlilik | Adres/izin → bildirim/gizlilik → güvenli oturum | F34/F73–75 |

Her ekran normal/loading/empty/error/offline/denied; alternatif durumlarda tablo ve işlem CTA gizli (mock). Üretimde geçerli yerel lease ile izinli offline iş akışları ayrıca korunur. Prototip HTML sohbet teslimidir, üretim kaynak kodu değil; bu envanter kalıcı referans. D14 PNG/checksum şartı yok. D23/D24 fiyat karşılaştırması ve eşit ekonomik kâr gerçek veriye bağlı; sentetik nakit örneği gerçek tarife/kâr değildir. Harici tarife yoksa değer/gönderim kapalı; diğer mağaza fiyatı doğrulanmadığında boş. D17 default OFF; D21 bağımsız arşiv; D15 Hub vekili; ERP özel verisi admin/mobil dışında kalır.


## EKOSİSTEM-02 / 13.12.2026 — 06/80 ikinci tur (güncel)
Aynı 36 grup korunur. E05 CAT-103 v12 / tarife T-12 doğrudan, T-11 açık üst kategori, eksik/eski/tavan/izinsiz/schema, boş fiyat, yeniden onay, ayrı net nakit ve sentetik ekonomik kâr; E10 SKU/adet tahsis sınırı/bekletme, mali cihaz kapalı ödeme; E12 orijinal fiş, iade miktarı/neden ve taslak (stok/ödeme değişmez). A03 yalnız kendi hedef kategori projeksiyonu salt okunur; multi-target seçim yalnız KodPazar. A05 kendi tarife kaynağı/sürümü ve geçmiş snapshot, aktivasyon kapalı. M03 teklif seçimi -> M05 seçili satıcı toplamı -> M06 aynı toplam ve kapalı ödeme; sepet temizleme. Diğer gruplar ilk wireframe; bütün ayrıntılı domain etkileşimleri tamamlandı iddiası yok.


## 13.12.2026 — 06/80 yetkili v1.4 geliştirme dilimi

Mevcut W06-E01–E18 / A01–A09 / M01–M09 envanteri ve 36 ekran kimliği korunur. Yeni alt akışlar `prototypes/session06/pazardayiz-v1.4.html` içinde, GitHub v1.2 kaynak alınarak geliştirilir. Önceki kişisel çalışma alanına ait v1.3/384 kontrol dosyası erişilebilir depo/çalışma alanında bulunamadı; v1.4 onun kurtarılmış veya aynı sürümü değildir.

| Mevcut ekran / ayrı sözleşme gösterimi | Bu dilimin prototip kapsamı | Yetki ve gerçek uygulama sınırı |
|---|---|---|
| E01 | Kendi ücretsiz Windows ERP/POS, ücretsiz KodPazar web/SaaS entegrasyonu, yetkili harici ERP; seçime bağlı tek stok yazarı ve hedef özeti | Masaüstü zorunluluğu yok; web entegrasyonu tam sektör ERP'si değildir; gerçek kayıt/aktivasyon yapılmaz |
| E17 | Kaynak ve veri grubu seçimi; sınırlı yerel CSV örneği; alan eşleştirme/profil; geçerli-hatalı/çakışan kayıt önizleme ve karantina; kapsam onayı | Salt okunur yerel dry-run; özel ERP verileri işletme alanında, sırlar aktarılmaz; gerçek migration/API/DB bağlantısı yok |
| E11 | Sentetik cihaz profili, eşleştirme/bağlantı testi durumları; model/firmware ve gerçek kanıt eksikliği; mali işlem sorgusu ve belirsiz sonuç | Gerçek cihaz/servis/GİB kabulü yok; belirsiz ödeme/fişte tekrar tahsilat kapalı, mali fiş oluşturulmaz |
| Merkez C01 | KodPazar yetkisini temsil eden kategori sihirbazı: alt ağaç/istisna/üst yol, Türkçe ad ve #ID arama, sayfa değişiminde seçim, profil, sürümlü önizleme/onay, kısmi aktarım/tekrar ve iptal geçmişi | Ayrı merkez sözleşmesi demonstrasyonu; Pazardayız Admin'e merkezi seçim yetkisi vermez, Hub veya KodPazar deposunda uygulama başlatmaz |
| A03 / A05 | Kendi hedef kategori ve tarife projeksiyonları salt okunur kalır | Merkezdeki seçim kategori dağıtımıdır; satıcı/tenant/cihaz/yayın yetkisi değildir |

Kategori aktarımı yerel görsel, SEO, açıklama, slug, menü/vitrin sırasını ezmez; iptal geçmiş ürün/sipariş/tarife kayıtlarını silmez. Önizleme kapsam/sürümü değişirse onay yeniden alınır. Başarılı sentetik etkileşim gerçek Hub aktarımı, büyük katalog performansı veya güvenlik kabulü sayılmaz. Konsept 2, 11 sektör ve 80 oturum korunur.
