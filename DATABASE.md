# Mantıksal veri modeli

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Tablo adları ve migration taslağı 07–10: admin/customer/owner/personnel ayrı kimlikler ve oturumlar; tenant/branch/warehouse/device/grants; global category/attribute/value/brand; product/variant/offer/media; stock pool/movement/allocation/reservation; cart/order/suborder/line/shipment/return; payment attempt/refund/settlement/ledger; CRM/cari/kasa/banka/private cost; provider binding ref/outbox/inbox/audit. Tenant-consistent composite FK ve unique idempotency; transaction ve row lock, indeks, decimal, immutable ledger/history. Ayrı veri sınırları, en az DB yetkisi, backup ve restore. Fiziksel veriler admin sorgusuna girmez. Gerçek SQL/migration henüz yok.
