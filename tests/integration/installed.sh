#!/usr/bin/env bash
set -euo pipefail
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends msmtp python3-aiosmtpd
export PZ_DB_NAME=pz016_ci
MYSQL_PWD=ci-root-only-password mariadb -h 127.0.0.1 -u root -e "CREATE DATABASE pz016_ci; GRANT ALL ON pz016_ci.* TO 'pz007'@'127.0.0.1';"
work=$(mktemp -d)
export PZ_TEST_RELEASE="$work/release"
export PZ_STATE_DIR="$work/state"
export PZ_PRIVACY_KEY_DIR="$work/keys"
mkdir -m 700 "$PZ_STATE_DIR" "$PZ_PRIVACY_KEY_DIR"
bash bin/release.sh "$PZ_TEST_RELEASE"
if bash bin/release.sh "$PZ_TEST_RELEASE"; then exit 1; fi
echo 'PASS AC16 release overwrite refused'
(cd "$PZ_TEST_RELEASE"; sha256sum -c SHA256SUMS >/dev/null; test "$(find web -type f | wc -l)" = 2)
web="$PZ_TEST_RELEASE/web"
/usr/bin/python3 tests/integration/mail_sink.py &
smtp=$!
php -S 127.0.0.1:8098 -t "$web" tests/integration/https_router.php >"$work/tls.log" 2>&1 &
backend=$!
php -S 127.0.0.1:8099 -t "$web" "$web/index.php" >"$work/http.log" 2>&1 &
plain=$!
trap 'kill "$smtp" "$backend" "$plain" 2>/dev/null || true; rm -rf -- "$work"' EXIT
for i in {1..50}; do test ! -f "$PZ_TEST_RELEASE/smtp.ready" || break; sleep .1; done
test -f "$PZ_TEST_RELEASE/smtp.ready"
status() { curl --path-as-is --cacert "$PZ_TEST_CA" -sS -o /dev/null -w '%{http_code}' "$1"; }
test "$(status https://localhost:8443/health)" = 503
export PZ_SETUP_CA="$PZ_TEST_CA"
php tests/integration/installed.php
test "$(wc -l < "$PZ_TEST_RELEASE/receipts")" = 1
echo 'PASS AC16 one real SMTP receipt at isolated mailbox'
for base in http://127.0.0.1:8099 https://localhost:8443; do
    test "$(status "$base/")" = 200
    for path in /.git/config /.env /.htaccess /database/migrations/0001_installation.sql /src/Application/Kernel.php /bin/setup.php /public/index.php /bootstrap.php /dispatch.php /tests/integration/installed.php /README.md /backup.sql /logs/app.log /SHA256SUMS /%2eenv /%2e%2e/private/bootstrap.php /index.php%2f..%2f.env /%73rc/Identity/MfaStore.php; do
        code=$(status "$base$path")
        case "$code" in 403|404) ;; *) echo "Unexpected HTTP $code $path"; exit 1 ;; esac
    done
    echo "PASS AC16 private and encoded path denial $base"
done
php "$PZ_TEST_RELEASE/private/bin/lifecycle.php" maintenance:on
test "$(status https://localhost:8443/)" = 503
touch "$PZ_STATE_DIR/provisioning.pending"
if php "$PZ_TEST_RELEASE/private/bin/lifecycle.php" maintenance:off; then exit 1; fi
test "$(status https://localhost:8443/)" = 503
rm "$PZ_STATE_DIR/provisioning.pending"
echo 'PASS AC16 interrupted setup prevents maintenance release'
php "$PZ_TEST_RELEASE/private/bin/lifecycle.php" maintenance:off
test "$(status https://localhost:8443/)" = 200
echo 'PASS AC16 packaged maintenance and readiness'
