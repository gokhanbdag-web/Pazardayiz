# Felaket kurtarma

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Ayrı ERP/private ve marketplace yedekleri, şifreli immutable/offsite, farklı backup kimliği/anahtarı, düzenli restore drill. DB, medya, queue, ledger, mapping ve yerel event journal dahil; sağlayıcı sırları Hub vault sorumluluğu. RPO/RTO 08 ölçülebilir hedef. Kurtarma sırasında yazma/sync kontrollü durur, cihaz journal korunur, temiz imzalı sunucu doğrulanır, event ve ödeme reconciliation, duplicate/conflict karantina, stok güvenli açılış. Restore tenant isolation ve veri silme/saklama kurallarını ihlal etmez. Gerçek tatbikat 63/75–78.

D16/D17: Hub veya Pazardayız outage geçici, kasıtlı disconnect ile eşit değil. İmzalı süreli lease ve tahsis; bitişte güvenli dur, geçmiş veri erişim/export korunur. Restore iptal edilmiş lisans/cihaz/connection yetkisini diriltmez; canlı yetki yeniden doğrulanır. Sağlayıcı kapanması ve açık stok mutabakatı olmadan tahsis açılmaz.
