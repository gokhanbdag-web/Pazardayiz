# Veri izolasyonu

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Pazardayız admin yalnız kendi online siparişi, satıcı doğrulama, yayın, satılabilir stok, komisyon, hakediş, destek ve teknik sağlık. Fiziksel satış, özel müşteri, alış maliyeti, cari/kasa/banka, personel maaş/prim, dış kanal özel satışları ERP alanında. Hub yalnız sağlayıcı işlemi için asgari veri ve scoped connection; app DB/anahtar/yedek ayrı. Özel altyapı erişimi istisnai, denetimli ve yetkili. API, cache, search, queue, log, export, support ve restore testleri. Ürün ve stok otoritesi tek; projection ayrı fiziksel düşüm yapmaz.
