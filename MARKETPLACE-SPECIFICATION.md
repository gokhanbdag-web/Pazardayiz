# Müşteri pazaryeri şartnamesi

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Çok satıcılı genel pazar: dinamik ana sayfa, mega menü, kategori/marka/kolleksiyon, filtre, arama, ürün detay medya/variasyon, ortak ürün teklifleri ve Buy Box açıklanabilir sıralama, mağaza vitrini, favori/takip, stok/fiyat bildirim, yorum/soru-cevap ve müşteri hesabı/adres. Çoklu satıcı sepeti, fiyat/teslimat snapshot, stok rezervasyonu, checkout/ön bilgilendirme, güvenli ödeme, sipariş/paket/teslimat, mağazadan teslim, iptal/iade/kısmi, müşteri destek ve uyuşmazlık. CMS, reklam, kupon, SEO/GEO, yapılandırılmış veri, PWA ve native mobil. Gerçek içerikler admin tarafından yönetilir; örnek görsel verileri üretime taşınmaz. Yasak ürün/ürün güvenliği ve satıcı doğrulaması zorunlu. B2B detayları 03–04 açık.

R02-01/02/03: Windows ilk kayıt → koşullu firma/vergi/yetkili/iletişim/banka/evrak/sözleşme doğrulaması → onay → idempotent kendi mağaza → uygun ürün hazırlığı ve yayın; satış onay öncesi kapalı. R02-04/D15: masaüstü kendi ve harici kanal işlemleri Hub vekili, web checkout domain kendi API. Başka kendi pazaryerine otomatik yönlendirme yasak. D16/D17 ekosistem lisans ve hukuk kapısı ANTI-BYPASS.md.
