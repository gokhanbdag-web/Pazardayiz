# Test planı

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

01 dokümantasyon: 48 belge, 80 sıralı oturum, F/AC izlenebilirliği, onaylı yazılı tasarım şartnamesi ve karar tutarlılığı (D14; PNG/hash zorunlu değil), açık durum, workflow lint. 08 kesin CI sayısı ve zorunlu matris; PHP 8.5/MariaDB clean+upgrade, unit/integration, API/security, Playwright responsive, Windows build/install/SQLite/offline, POS donanım, Hub contract + sandbox/live, Android/iOS build, performans/concurrency. Push ve PR exact head, required jobs success; skipped/cancelled başarısız kabul edilir. Fixture ve canlı ayrımı, regresyon. Kapsam ve risk bazlı negatif test; test verisi gerçek müşteri bilgisi içermez. 77–78 gerçek pilot/sağlayıcı; 79 tüm F/AC audit.

AC02 statik: R02-01–08 ve D15–D17, 6 rakip/source URL, UNKNOWN açık ve hedef oturum, 48/80/F/AC; yeni CI design ve D14 korunur. Runtime test planı 04 hukuk ve 07/08, 21, 50/52, 63/64, 65–68,75/77/78; negatif route/cross tenant, license/device revoke, offline expiry/quota/clock, read-only/export, secret no leak, current stock consistency, real provider. Gerçek test yapılmış sayılmaz.

03/80: 13.12.2026 R03-01–08 / S03-01–07 ve D18–D21; mevcut 48/80 ve geçmiş CI korunur. 03 dokümantasyon kabulü yalnız PR #1 exact-head 4/4 kanıtıyla; gerçek pilot 77, sağlayıcı 78, hukuki 04, üretim 80 ayrı. F19–24/30 katalog bypass, F29/33/69/71/72/79 teknik görünürlük ve F50/52/64 bağımsız arşiv testleri.
