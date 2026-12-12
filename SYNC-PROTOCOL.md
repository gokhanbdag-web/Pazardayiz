# Senkronizasyon ve stok otoritesi

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Sunucu tek stok otoritesi; fiziksel toplam = kullanılabilir + ayrık tahsis + rezervasyon (durumlar çakışmayacak). İşlem UUID, cihaz/tenant, sequence, base version, schema, idempotency digest, correlation, imza; transaction outbox/inbox, cursor, dedup, retry ve DLQ. Online atomik rezervasyon; offline kasa yalnız süreli yetki ve önceden tahsisli miktar, cihazlar arası aynı seri yok. Uzak listing kapanma teyidi ve bekleyen sipariş mutabakatı olmadan dış tahsis geri alınmaz. Offline lease sona ermesi tek başına yeniden satış hakkı vermez. İade fiziksel kabul/uygun kuralla stok olur. Para/stok last-write-wins yok. Hub kesintisinde yeni dış işlem güvenli durur; iç operasyon güvenli tahsisle sürer. Reconnect snapshot/sequence/charge reconciliation ve karantina. Sıfır oversell garantisi ancak doğrulanmış protokolle.
