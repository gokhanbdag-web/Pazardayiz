# Mantıksal mimari

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Modüler monolit, bağımsız Pazardayız DB ve güven alanları. Web müşteri + admin + API + worker; ERP/POS Windows API ve yerel SQLite; mobil müşteri API. Domain modülleri: auth, katalog, teklif, envanter, sipariş, ödeme, ledger, kargo, CRM/ERP, CMS, bildirim, entegrasyon. Kendi pazaryeri iç trafik Hub zorunlu aracı değil. Hub dış çağrıları ayrı retry/timeout/bulkhead; ödeme doğrulanmazsa order paid değil. Arama/medya/queue/cache ileride ayrıştırılabilir. Ortak Windows/SDK bileşenleri sürümlü ve testli; repo kopyası veya shared SQL yok. 07/08 prototip ve kapasite onayı.
