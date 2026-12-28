# P16 · İlk kurulum ve yükseltme

PHP 8.5 CLI ve aynı sürüm sunucu, PDO MySQL, Argon2id, Sodium, MariaDB 10.11, Linux, yerel posta aktarım aracısı ve HTTPS gerekir. Yeni, boş ve yalnız bu uygulamaya ayrılmış veritabanı kullanın. Güncellemeyi boş kurulum gibi çalıştırmayın.

1. Kaynak dizininden `bash bin/release.sh /srv/pz-v1` çalıştırın. Hedef yeni bir dizin olmalıdır. Paket sahibi çalışma hesabıdır. `cd /srv/pz-v1 && sha256sum -c SHA256SUMS` ile dosya bütünlüğünü kontrol edin. Dosyaları değiştirme yetkisini web sürecine vermeyin.
2. Yalnız **/srv/pz-v1/web** belge köküdür. Altında index.php ve .htaccess bulunur. Kardeş private dizini veya deponun kendisi servis edilmez. Apache 2.4 mod_rewrite ve AllowOverride FileInfo Options Indexes ile .htaccess kullanın. Nginx için tüm istekleri aynı PHP 8.5 FPM betiğine bağlayan aşağıdaki konumu kullanın. Gerçek TLS sunucusunda çalıştırın, istemci başlıklarından HTTPS türetmeyin. LiteSpeed ve diğer SAPI hedeflerini kendi kural ve negatif testleri tamamlanmadan açmayın.

```nginx
location / {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/php8.5-fpm.sock;
}
```

3. Örnek ortam adlarını sunucunun özel yapılandırmasına aktarın. MFA ve gizlilik için ayrı ayrı `openssl rand -base64 32` üretin. Durum ve anahtar dizinleri ayrı, mutlak, 0700 ve web kökü dışında olmalıdır. Aynı ortamı CLI ve uygulama sürecine verin. Kimlik bilgilerini depoya, web dizinine, argümanlara veya günlüklere koymayın.
4. CLI, PZ_AUTH_ORIGIN üzerinden doğrulanmış HTTPS ile kurulum öncesi sağlık ve özel yol denetimini otomatik yapar. Özel sertifika otoritesinde PZ_SETUP_CA güvenilir CA dosyasının tam yoludur. PHP allow_url_fopen etkin olmalıdır. HTTP erişimini henüz dışarı açmadan /health için 503 bekleyin. Her iki protokolde özel yolları tests/integration/installed.sh listesinden doğrulayın. Erişilebilir dosya varsa durun. CLI operatörü 20 rastgele baytlık TOTP sırrını doğrulayıcıya güvenli kanaldan Base32 olarak tanıtır. Aynı baytların Base64 değeri ile güncel altı haneli kodu kullanır. Özel girdi kaynağından tek JSON nesnesini `php private/bin/setup.php` standart girdisine iletin. Alanlar email, password (en az 12 bayt), totp_base64 ve code, hepsi metindir. Kalıcı parola dosyası bırakmayın. İkinci kurulum reddedilir.
5. Kurulumdan sonra `php private/bin/notify.php` yerel MTA'ya tek ilk yönetici bildirimi sunar. Başarısız aktarım en fazla üç kez denenir. sending durumunda kesilen gönderimi operatör posta kayıtlarıyla uzlaştırır. submitted posta kutusuna teslim garantisi vermez. Kurulum olayı pz_system_events tablosunda, bildirim durumu pz_admin_notices tablosundadır. Sağlık, MFA, oturum kapatma, bakım ve özel dosya kontrolleri geçmeden trafiği açmayın.
6. Başarısız DDL veya yarım kurulumda bakımı kaldırmayın. Önceki sağlıklı veritabanı, kod ve gizli anahtarları birlikte geri yükleyin. Yeni boş ortamda kimlik doğrulandıktan sonra baştan kurun. P15 yükseltmesinde yedek alın, worker süreçlerini durdurun, mevcut lifecycle bakım ve upgrade akışını kullanın. İlk yönetici kurulumu mevcut veritabanına uygulanmaz.

## Önceki kurulum ve bakım kaydı

# P10 installation and release lifecycle

PHP 8.5, MariaDB 10.11, CLI only. Provision a database and dedicated credentials outside the application; the historical public/ entry is retired. Use the P16 web root above. Create a private absolute PZ_STATE_DIR outside the document root, writable by the authorized deployment account and accessible to the PHP worker for the lifecycle lock. The same directory must be used by both. Single-host local filesystem lock only; multi-host rollout requires external traffic drain and deployment coordination. Do not deploy with a publicly accessible state directory or untrusted migration source.

Set PZ_DB_HOST, PZ_DB_NAME, PZ_DB_USER, PZ_DB_PASSWORD, optionally PZ_DB_PORT. Use protected environment configuration, not command-line passwords.

For an existing installation run php bin/lifecycle.php maintenance:on, then php bin/lifecycle.php upgrade, then php bin/lifecycle.php status. Only if ready, run php bin/lifecycle.php maintenance:off. For upgrades, enable maintenance and drain requests, take a verified protected backup of database and previous application release, deploy trusted reviewed release files, run upgrade and status, then resume. No automatic arbitrary remote download or executable upload. Each migration is numbered, immutable, checksummed and journaled. DDL cannot be transactionally rolled back on MariaDB; dirty or unknown history requires reviewed repair or restore from backup, never blind replay. Restore the previous compatible code and database as a pair under maintenance; reconcile external effects separately. No production restore, signed distribution, or live OpenLiteSpeed deployment is implied.

The initial migrations create installation/release metadata, not the full domain schema. Domain tables are introduced in their scheduled implementation packages. Existing prototypes are not production migration sources. Real external ERP data migration remains in its planned scope.
