# Sektör gereksinimleri

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Giyim: beden/renk/sezon; ayakkabı: numara/model; elektronik: IMEI/seri/garanti; kozmetik ve market: lot/SKT, terazili ürün ve uygun birim; mobilya: ölçü/montaj/özel sipariş; otomotiv: OEM/araç uyumu; hırdavat: adet/metre/kg/paket; toptan: koli/palet, vadeli ve miktar fiyatı. Faaliyet profili + rol + ürün izinleri ile dinamik UI/API; uygunsuz modül deny. Gıda ve kısıtlı ürünler hukuki uygunluğa bağlı. Özel kuyumcu, otel, restoran iş modelleri burada üretim kapsamı değil. Sektörel veri alanları namespaced, sürümlü ve validasyonlu.

## 03/80 — Kamu kaynakları ve sektörel iş akışı matrisi (13.12.2026)
Aşağıdaki matris iş akışı tasarımıdır, işletme görüşmesi/pilot değildir. Kimlik nitelikleri kategoriye göre merkezi sürümlü tanım; seri/lot/SKT stok izleme boyutu, merkezi ürün kimliği değil; satıcıya ait maliyet ve stok özel.

| Profil | Ürün kimliği ve izleme | Satış/satın alma ve özel operasyon | Hedef |
|---|---|---|---|
| Market/bakkal | marka/çeşit/net miktar/paket, lot, SKT/TETT ayrı | terazi, kg/adet dönüşüm, raf etiketi, FEFO, zayi, geri çağırma, hızlı POS | F19/F54–58 |
| Giyim | marka/model/renk/beden/sezon; gerçek varyant | beden matrisi, değişim, sezon iadesi, toplu alım | F19/F53–59 |
| Ayakkabı | marka/model/numara/renk/numara standardı | çift/tek satış birimi, varyant sayım, değişim | F19/F53–59 |
| Elektronik/beyaz eşya | marka/tam model/kapasite/bölge, seri/IMEI | seri bazlı kabul/satış/iade, garanti ve servis referansı | F19/F54–58 |
| Mobilya/ev | model/ölçü/malzeme/renk; hazır/özel | teklif, kapora, montaj/teslimat, siparişe üretim ayrı kapsam | F39/F42/F53–61 |
| Hırdavat/yapı | MPN/ölçü/malzeme, adet/metre/kg/paket | kesim, birim dönüşümü, koli, raf, miktar fiyatı | F19/F54–60 |
| Kozmetik | marka/seri/formül/ton/hacim, lot | SKT/PAO ayrımı, ÜTS kapsam kontrolü, geri çağırma | F19/F54–58 |
| Otomotiv yedek parça | OEM/MPN, üretici, araç yıl/motor uyumu | alternatif parça ve eşdeğer ayrı, iade uyum kontrolü, depo/raf | F19/F53–60 |
| Kırtasiye/kitap | ISBN/baskı veya marka/model/adet | dönemsel set, koli, set parçaları ve iadeler | F19/F54–58 |
| Evcil hayvan/temizlik | marka/çeşit/gramaj/paket, lot gerektiğinde | ağırlık/birim fiyatı, son kullanım, kısıtlı ürün kontrolü | F19/F54–58 |
| Toptan dağıtım | merkezi varyant + koli/palet dönüşümü | teklif, B2B miktar fiyatı, vade/cari limit, kısmi teslim, irsaliye, tahsilat | F39–42/F55–62 |

Ortak ERP çekirdeği R03-01: firma/şube/depo/raf/kasa, personel/rol/vardiya, ürün/yerel SKU, fiyat/vergi birimi, satın alma/tedarikçi/irsaliye, mal kabul, stok hareketi/sayım/transfer, satış/iade, cari müşteri/tedarikçi, kasa/banka/tahsilat/ödeme, maliyet ve kârlılık/rapor, audit, yedekleme ve offline senkron. Ön muhasebe resmi defter yerine geçmez. F49–64. R03-02: dinamik sektör profili + merkezi özellik tanımı (type/unit/enum/precision/required/identity/tracking/permission/version), migration ve audit, UI+API+import aynı validation, bilinmeyen alan karantina. R03-03: stok tek otorite, ayrık offline tahsis, lot/seri tekillik, atomik iade/rezervasyon ve idempotency. R03-04: alış/satış birimi dönüşümü, miktar hassasiyeti ve vergi/para yuvarlama ayrı, fiyat/etiket kasa tutarlılığı. R03-05: merkezi katalog D19. R03-06: mali cihaz ve regülasyon geçişleri. R03-07: pilot, kaynak sınırı. R03-08: D18/D20/D21 teknik kapsam ve hukuk kapısı.

### Doğrulanabilir kamu kaynakları
S03-01 GS1 varyantların ayrı kimlik ihtiyacı: https://support.gs1.org/support/solutions/articles/43000734071-how-many-gs1-gtins-do-i-need-for-my-products- ; https://support.gs1.org/support/solutions/articles/43000733387-what-are-the-gs1-gtin-rules- . GTIN tek başına güvenilir kimlik değil (D19 tasarım).
S03-02 GİB YN ÖKC/GMP-3 satış yazılımı bağlantı ve kapsamı: https://ynokc.gib.gov.tr/home/sss ; https://gib.gov.tr/duyuru-arsivi/guncel/15314_yeni_nesil_odeme_kaydedici_cihaz_yn_okc_kullanimina_iliskin_rehber_yayimlandi .
S03-03 Tarım ve Orman Bakanlığı parti/lot 2026/11: https://sanliurfa.tarimorman.gov.tr/Duyuru/633/Turk-Gida-Kodeksi-Gidalarin-Ait-Oldugu-Partiyi-Tanimlayan-Isaretler-Veya-Numaralar-Hakkinda-Teblig-_teblig-No-2026_11_ ; SKT/TETT ayrımı https://guvenilirgida.tarimorman.gov.tr/Haber/Detay/17236 . Yürürlük/istisna ve ürün tipi 04 doğrulanır.
S03-04 TİTCK ÜTS ve kozmetik kılavuzu: https://www.titck.gov.tr/faaliyetalanlari/kozmetik/urun-takip-sistemi-uts ; https://titck.gov.tr/mevzuat/kozmetik-urunler-icin-urun-takip-sistemi-kullanimina-ve-basvurulara-iliskin-kilavuz-28012026133724 . API/işletme erişimi UNKNOWN.
S03-05 Ticaret Bakanlığı fiyat etiketi ve birim fiyatı: https://ardahan.ticaret.gov.tr/kurumsal/birimlerimiz/tuketicinin-korunmasi-ve-piyasa-gozetimi-subesi/fiyat-etiketi-hakkinda-bilgilendirme ; https://ticaret.gov.tr/haberler/ticaret-bakanligi-fiyat-etiketi-yonetmeliginde-tuketici-lehine-yeni-duzenlemeleri-hayata-geciriyor . Güncel mevzuat kontrolü 04.
S03-06 Microsoft Commerce seri ve stok iş akışı karşılaştırması (ürün dokümanı, hukuki kaynak değil): https://learn.microsoft.com/en-us/dynamics365/commerce/pos-serialized-items ; https://learn.microsoft.com/en-us/dynamics365/commerce/work-with-store-inventory . Biz lot satırını kayıt altına almayı hedefleriz; rakip sınırlaması kopyalanmaz.
S03-07 Google teknik gereksinimleri MARKETPLACE-SPECIFICATION D20. Kamu belgeleri yalnız araştırma; sahaya ait cihaz modeli, tartı protokolü, gerçek işletme kullanım sıklığı, MPN/OEM kaynak lisansı, B2B özel vergi akışları UNKNOWN. 04/07/58/77/78 gerçek doğrulama ve izin; kapsam dışı sektörler ayrı proje.
