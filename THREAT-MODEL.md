# Tehdit modeli

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Varlıklar: PII, platform/firmaya ait credential, stok, ödeme/ledger, cihaz anahtarı, imzalı güncelleme ve backup. Tehditler: IDOR/tenant crossing, forged webhook, replay, duplicate charge, oversell, SSRF, malicious upload, cache leak, privilege escalation, stolen offline device, compromised Hub, supply-chain update, insider support, ransomware. Kontroller SECURITY/SYNC/PAYMENT/DR belgelerinde; her tehdit için negatif test ve sorumlu oturum 07–08'de ayrıntılanır. Risk kabulü yalnız yetkili kullanıcı ve kanıt; gerçek pentest yok.
