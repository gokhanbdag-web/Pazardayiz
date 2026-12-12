# Sürüm ve dağıtım kapısı

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

80 öncesi: bütün F/AC kanıtlı, required CI exact SHA, güvenlik ve performans kabul, gerçek Windows/mobil kurulum, pilot, sağlayıcı/sözleşme ve hukuk/mali onay, backup/restore, migration rollback, signed release, secrets/config, monitoring, destek, incident planı ve staging. Main merge ve canlı deployment ayrı açık kullanıcı izni. 01–79 bu izni varsaymaz. Canlı sonrası smoke, reconciliation ve rollback tetikleyicileri; tamamlanmamış özellik aktif edilmez.

03/80: 13.12.2026 R03-01–08 / S03-01–07 ve D18–D21; mevcut 48/80 ve geçmiş CI korunur. 03 dokümantasyon kabulü yalnız PR #1 exact-head 4/4 kanıtıyla; gerçek pilot 77, sağlayıcı 78, hukuki 04, üretim 80 ayrı. F19–24/30 katalog bypass, F29/33/69/71/72/79 teknik görünürlük ve F50/52/64 bağımsız arşiv testleri.
