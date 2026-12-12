# Güvenlik şartnamesi

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

MFA, parola hash, ayrı session/cookie, CSRF/XSS/SQLi, SSRF/DNS/redirect guard, secure upload, rate limiting, authorization deny-default. Tenant/branch/role/app scope her sorgu, queue, cache, search, export; secrets write-only vault, no log/backup plaintext. TLS, rotation/revocation, signed webhooks, replay protection, device security/offline lease, signed updater, dependency scanning/SBOM, audit. KVKK field allowlist, retention, anonymization. Support explicit consent, no shell/backdoor. Negatif cross-tenant, compromised Hub/app, credential leak, tampered update, restore ve race testleri. 75 bağımsız kapsamlı denetim.
