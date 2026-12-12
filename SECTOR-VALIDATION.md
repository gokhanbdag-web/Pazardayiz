# Sektör doğrulaması

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

03'te işletme türü, şube/depo/kasa, ürün çeşitleri, alış/satış, iade, offline süre, cihazlar, raporlar, mevcut ERP ve sorunlar belgelenir. Gerçek iş akışı örnekleri anonimleştirilir; görüşme ve pilot izni alınır. Her ihtiyaç F kimliği ile eşleşir. 77'de fiziksel mağaza pilotu, 78'de sağlayıcı kabulü. Şu anda gerçek işletme görüşmesi veya pilot yok.

## AC03 araştırma kabulü ve ileri test vakaları
| ID | Senaryo | Beklenen | Gerçek kabul |
|---|---|---|---|
| R03-01 | Her profil ortak satın alma→stok→satış→iade→cari→rapor | tek defter, şube/depo/personel ayrımı | 55–64/77 |
| R03-02 | Giyim beden, elektronik model, gıda gramaj; profil ve nitelik sürüm değişimi | dinamik form/API/import aynı, eski veri korunur | 17–24/53–54 |
| R03-03 | Lot/SKT/TETT, seri/IMEI, iki kasada son stok, offline tahsis | yanlış seri/çifte satış yok, SKT kuralı ve iade izlenir | 52/54/58/64/76–77 |
| R03-04 | Terazi 0,375 kg, koli→adet, hırdavat metre, fiyat etiketi ve yuvarlama | birim dönüşümü doğru, mali toplam tutarlı, yetkisiz override yok | 54/57–58/77 |
| R03-05 | Farklı barkod/başlık/görsel/kategori ile aynı ürünü ve gerçek farklı varyantı gönder | merkezi ID, tek sayfa, tüm teklifler; şüpheli bekler, yanlış birleşme yok | 19–24/30/75/79 |
| R03-06 | YN ÖKC bağlantı kesilir, çift retry, iade; ÜTS ve gıda kapsamı | mali durum doğru, cihaz uyumu; kapsam/onay yoksa üretime açma | 04/58/78 |
| R03-07 | Fiziksel işletme pilotu, gerçek cihaz/iş akışı/işletme izni | her profil temsil edilsin, açık eksik ve kanıt kaydı; fixture gerçek pilot değil | 77/78 |
| R03-08 | Bağımsız fiyat, arşiv offline, sitemap/feed/fiyat alarmı ve fırsat kartı | fiyat engeli yok, arşiv ücretsiz, teknik tutarlılık ve hukuki gate | 04/30/33/52/69/71–72/79 |

03/80 masa başı araştırma tamamlanabilir: en az 10 profil, ortak/dinamik ayrım, S03-01–07 kaynakları, R03-01–08 izlenebilir, UNKNOWN ve sahip/hedef açık, D18–21 tutarlı, exact-head Push/PR 4/4. Gerçek saha görüşmesi, mali cihaz/sağlayıcı sertifikasyonu, saha veya hukuki kabul yapılmadı; 77/78 ve 04 ayrı kapılar. Kapanış [PR #1](https://github.com/gokhanbdag-web/Pazardayiz/pull/1).
