# API taslağı

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

REST/OpenAPI sürümlü; önerilen kaynak grupları auth, devices, catalog, offers, inventory, allocations, orders, shipments, returns, payments, settlement, ERP, integrations, webhooks, notifications. Gerçek endpoint değildir. Service/user principal ayrı, scope ve tenant server-derived, rate limit, cursor, idempotency key/payload digest, version/etag, error code, correlation. Webhook imza/replay ve outbox/inbox. Hassas veri field allowlist ve redaction. OpenAPI contract fixtures PHP/Windows/mobil, negatif IDOR, cross tenant, expired/revoked tests. Hub endpointleri nihai sözleşme ile 07/13/65 doğrulanır.
