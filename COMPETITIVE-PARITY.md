# 02/80 — Araştırma / gereksinim izlenebilirliği

Kaynak ve sağlayıcı bazlı durum: [COMPETITOR-ANALYSIS.md](COMPETITOR-ANALYSIS.md), 2026-12-12. Genel rakip entegrasyon protokolü/adapter analizi kapsam dışı. Kamu kanıtı runtime kabulü değildir. Mevcut 80 F/AC grupları korunur.

| Kimlik | Gereksinim | Hedef | Kabul kanıtı |
|---|---|---|---|
| R02-01 | Firma tipine göre kimlik, iletişim ve koşullu belge | F21/F22, 04/21 | doğru türe doğru alan; eksik/uygunsuz belge; yetkili veri erişimi ve aydınlatma |
| R02-02 | Tek masaüstü kayıt, firma/mağaza, onay ve itiraz | F21/F22/F50 | eşzamanlı tekrar başvuru tek kayıt; red/suspension; satış öncesi onay |
| R02-03 | Ortak katalog, teklif ve moderasyon | F17–24 | GTIN eşleşme/çakışma, barkodsuz, yasak/izinsiz, stok ve fiyat testleri |
| R02-04 | Tüm masaüstü kanal işlemleri Hub vekili ve kaynak/hedef izolasyonu | F07/F13/F14/F52/F65–68 | cross-app/tenant/connection/target negatif; kendi ve dış route, tek stok otoritesi |
| R02-05 | Ücretsiz ekosistem lisansı ve uygun yayın şartı | F04/F50/F57/F63 | hukuk onayı; aktif/pasif/uyarı/itiraz; sahte yayın, bağlantı kesme |
| R02-06 | Offline yetki ve güvenli çıkış | F51/F52/F58/F63/F64 | expiry, iptal, saat geri alma, kota, çökme, salt okunur ve export |
| R02-07 | Dinamik sağlayıcı formu, credential vault, OAuth | F65/F66/F68 | şema revizyonu, write-only, mask, deny, iptal, no local secret |
| R02-08 | Açık resmi kaynak eksikleri ve gerçek kabul | F21/F66/F78 | Pazarama alanları, HB auth modu, Çiçeksepeti ek alanı, izinler doğrulanmadan ilgili canlı bağlantı yok |

02 kabul: kaynak URL ve tarih, bilinmeyenlerin açık sınıflanması, R02-01–08, D15–D17, 48 belge ve 80 sıra, exact-head Push/PR 4/4. Üretim/gerçek sağlayıcı kanıtı iddia edilmez. 03 perakende/ERP sektör araştırması; 04 hukuk kapısı değişmez.
