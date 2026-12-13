# Fiziksel POS şartnamesi

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Gerçek WPF hızlı satış, barkod okutma, arama, klavye/dokunmatik, müşteri, fiyat/indirim yetkisi, bekletme, fiş, nakit/kart/parçalı ödeme, açık hesap yetkisi, kasa açılış/kapanış, iade ve sayım. Donanım: USB barkod, etiket/fiş yazıcı, çekmece, terazi, müşteri ekranı, yetkili mali POS. Test: gerçek cihaz, timeout, fiş/ödeme tekrar, yazıcı hatası, yetki sınırı, tahsis son ürün yarışı ve offline kota. Offline kart işlemi sağlayıcı/mali cihaz izni olmadan onaylanmaz. POS satışları pazaryeri komisyonuna dahil edilmez.

D16: Ücretsiz ERP/POS ve entegrasyon, doğrulanmış aktif kendi pazaryeri satıcı üyeliği, gerçek uygun ürün yayını ve geçerli KodPazar/cihaz lisansına bağlıdır. Genel bağımsız ERP/POS, yalnız rakip kanallar veya crack ile bypass yasak; merkezi sunucu yetkisi zorunlu, istemci güvenilir kabul edilmez. D17: yayın şartı/askı/itiraz/sözleşme, asgari yayın eşiği ve süreler 04/80 rekabet/KVKK/ticaret hukuku değerlendirmesi ve kullanıcı onayı olmadan üretimde uygulanmaz. İlk kurulumda sınırlı kayıt ve katalog hazırlığı, onay sonrası lisans; geçici stok yokluğu, moderasyon, yasak ürün, gerçek outage ayrı. Sahte/satışa uygun olmayan ilan lisans sağlamaz. Bildirim, gerekçeli karar, düzeltme ve itiraz, denetim. Geçerli imzalı süreli offline lease ve ayrık stok tahsisi; süre/kota 07/08/52 onayı, iptal çevrimiçi anında, offline en geç lease bitiminde (anlık offline iptal garantisi yok). Yeni ERP/POS/entegrasyon işlemi engellenir; mevcut sipariş/iade/yasal zorunluluklar kontrollü tamamlanır, geçmiş kayıtlar salt okunur/export, veri silme/rehin yok. Yetkili tekrar doğrulama/yenileme; açık stok ve muhasebe mutabakatı.

03: tartı miktar/birim hassasiyeti, lot ve SKT/TETT ayrı, seri/IMEI tekilliği, paket dönüşümü, kasa/şube yetkisi, split tender, iade orijinal satır referansı, vardiya mutabakatı, cihaz arızası/retry ve mali fiş durumu. Türkiye YN ÖKC/GMP-3 gereksinimi cihaz/mükellef kapsamına göre 04/58/78 doğrulanır; POS kendi başına mali cihaz/fiş yerine geçmez. Offline lease mali mevzuat veya cihaz izinlerini aşmaz; başarısız mali işlem tamamlandı sayılmaz. Kaynak https://ynokc.gib.gov.tr/home/sss .

R04-10: GİB YN ÖKC/GMP-3 kapsamı mükellef/cihaz bazlı; 593/598 GT ile izinli e-belge cihazları ve 2027 geçişi yeniden doğrulanır. Yerel POS resmi mali fiş/e-belge yerine geçmez. Cihaz yetkisi, mali işlem referansı, sorgu ve retry, iptal/iade, seri/lot kaydı; mali belirsizlikte yeni işlem çiftlenmez. Offline mali cihaz kurallarını aşmaz. 58/77/78 gerçek cihaz ve entegratör kanıtı.


## 13.12.2026 — 06/80 yetkili v1.4 geliştirme dilimi

Ortak Master v1.6 §16 doğrultusunda E11, sentetik cihaz profili ve durum ekranıyla genişletilir: bağlantı türü, eşleştirme/izin, bağlantı testi, model/firmware ve doğrulanmamış gerçek kabul durumu. Gerçek marka/model uyumluluğu, üretici lisansı, GİB/servis veya Windows sürücüsü onayı iddia edilmez. Eşleştirme ve testler prototip durum geçişidir; gerçek donanım keşfi veya aktivasyonu değildir.

Mali işlem ekranında sorgu, pending/unknown ve mutabakat ihtiyacı ayrıdır. Belirsiz ödeme/fiş sonucu doğrulanmadan tekrar tahsilat/fiş işlemi açılmaz. Prototipte gerçek tahsilat, iade, mali belge veya gün sonu üretilmez; PAN/CVV alanı ve mali fiş taklidi yoktur. Ödeme başarısı, yetkili mali belge sonucu ve stok/kasa mutabakatı birbirinin yerine geçmez. Yerel fiziksel cihaz işlemleri Hub'a gereksiz bağımlı hale gelmez; mali kurallar ve cihaz izni aşılamaz.

R06-21/22 yalnız ekran/durum prototipi; gerçek cihaz laboratuvarı ve üretici/model/firmware/driver/Windows/bağlantı matrisi, kesinti/elektrik kaybı, duplicate/retry, iptal/iade/karma ödeme ve mutabakat F57–58/F63–64/F77–78 ve HD001–164 kapsamında açık kalır. 163 ana oturum ve 867 tahmini toplam program korunur; eski 154 cihaz tahmini ortak masterdaki açık düzeltmeyle 164'tür.
