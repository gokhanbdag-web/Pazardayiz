# Sürüm ve dağıtım kapısı

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

80 öncesi: bütün F/AC kanıtlı, required CI exact SHA, güvenlik ve performans kabul, gerçek Windows/mobil kurulum, pilot, sağlayıcı/sözleşme ve hukuk/mali onay, backup/restore, migration rollback, signed release, secrets/config, monitoring, destek, incident planı ve staging. Main merge ve canlı deployment ayrı açık kullanıcı izni. 01–79 bu izni varsaymaz. Canlı sonrası smoke, reconciliation ve rollback tetikleyicileri; tamamlanmamış özellik aktif edilmez.

03/80: 13.12.2026 R03-01–08 / S03-01–07 ve D18–D21; mevcut 48/80 ve geçmiş CI korunur. 03 dokümantasyon kabulü yalnız PR #1 exact-head 4/4 kanıtıyla; gerçek pilot 77, sağlayıcı 78, hukuki 04, üretim 80 ayrı. F19–24/30 katalog bypass, F29/33/69/71/72/79 teknik görünürlük ve F50/52/64 bağımsız arşiv testleri.

## 04/80 hukuk kapısı
04/80 kamu mevzuatı araştırması tamamlanmaya hazır; AC04 dokümantasyon kabulü PR exact-head 4/4 ile, gerçek hukuki onay değildir. D15–D21 korunur. D16 ticari hedef, D17 zorunlu yayın/üyelik ve fiziksel ERP/POS kapatma hukuki riski OPEN; bağımsız uzman yazılı değerlendirme, ölçülülük, daha az sınırlayıcı alternatifler ve açık kullanıcı onayı olmadan üretimde etkinleştirilmez (default OFF). Kuruma ön başvuru zorunlu değil; muafiyet koşullarının karşılandığı varsayılmaz. D18 fiyat serbestisi: fiyat paritesi, rakip fiyatına bağlı limit, zorunlu fiyat algoritması veya fiyat nedeniyle yayın/entegrasyon/lisans/POS engeli yok. D21 ücretsiz süresiz bağımsız salt okunur arşiv/backup/export, yasal saklama/imha ve erişim yetkileriyle uyumlu; kişisel verilerin sınırsız saklanması anlamına gelmez. Gerçek sipariş, iade, hakediş, yasal kayıt ve geçiş süreçleri korunur. D20 teknik özellikler mevcut 80 oturumda; pazarlama operasyonu ayrı, Akakçe/Cimri yok.
R04-01–12 ve S04-01–11, OPEN-04A–F LEGAL-COMPLIANCE.md. 80/80 uzman, mali müşavir, resmi kayıt ve gerçek sağlayıcı kanıtı olmadan üretim yok.
