# Merkezi ödeme sözleşmesi

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

Platform süper admin kendi ana üye işyeri hesabını Hub capability üzerinden seçer, maskeli API bilgisi/OAuth girer, test eder, aktive eder; ERP firmalarının bağlantıları ayrı principal, scope ve vault. Ayrı KodPazar kullanıcı girişi/token kurulumu yok. PayTR, iyzico ve Türkiye’de API/sanal POS sunan bütün uygun banka/ödeme kuruluşları aday. Her sağlayıcı için sözleşme, yasal yetki, alt üye işyeri/hakediş, 3DS, taksit, provizyon/tahsilat, iptal/iade/kısmi, chargeback, valör/komisyon, sorgu ve webhook yeteneği doğrulanır. Standart sanal POS otomatik pazaryeri dağıtımı sayılmaz; yalnız uygun model kullanılır. Hub fon tutmaz; kart/CVV saklanmaz; hosted/tokenize akış ve PCI kapsamı doğrulanır. Router yalnız uygun sağlayıcı ve kesin başarısızlık sonrası; belirsiz işlem sorgu/mutabakat bekler, çift tahsilat yok. İmzalı webhook, idempotency, tutar/para/order doğrulaması, sandbox/canlı ayrımı. 37–38 protokol; 46–48 finans; 68/78 gerçek kabul. Henüz sağlayıcı bağlantısı yok.

D15: masaüstü kanal/ödeme bağlantıları Hub vekilinden; platform ödeme hesabı ve satıcı kimlikleri ayrı. Kendi web checkout domain akışı Pazardayız; ödeme adaptörü Hub, fon tutmaz. D16 üyelik iptalinde mevcut iade/hakediş ve yasal mutabakat kontrollü tamamlanır.
