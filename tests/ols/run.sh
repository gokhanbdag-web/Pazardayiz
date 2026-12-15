#!/usr/bin/env bash
set -euo pipefail
image=litespeedtech/openlitespeed:1.9.5-lsphp85@sha256:3fb5ed1249ade26447d1c7f3f453a66acb9642f92f184e9d612df7eb117444bc
network=pz010-ci
work=$(mktemp -d)
cleanup() {
  docker inspect pz010-ols --format '{{json .State}}' || true
  docker cp pz010-ols:/usr/local/lsws/logs/error.log "$work/ols-error.log" 2>/dev/null && tail -100 "$work/ols-error.log" || true
  docker logs pz010-ols 2>&1 | tail -80 || true
  docker exec pz010-ols tail -80 /usr/local/lsws/logs/error.log 2>/dev/null || true
  docker rm -f pz010-ols pz010-db >/dev/null 2>&1 || true
  docker network rm "$network" >/dev/null 2>&1 || true
  sudo rm -rf "$work"
}
trap cleanup EXIT
docker network create "$network"
docker run -d --name pz010-db --network "$network" --network-alias db -e MARIADB_ROOT_PASSWORD=ci-root-pz010 -e MARIADB_DATABASE=pz010 -e MARIADB_USER=pz010 -e MARIADB_PASSWORD=ci-only-pz010 mariadb:10.11
for i in $(seq 1 60); do
  if docker exec pz010-db healthcheck.sh --connect --innodb_initialized; then break; fi
  sleep 2
done
docker exec pz010-db healthcheck.sh --connect --innodb_initialized
mkdir -p "$work/app" "$work/state" "$work/conf"
cp -a bootstrap.php src public database bin "$work/app/"
cp tests/ols/httpd_config.conf tests/ols/vhconf.conf "$work/conf/"
# Disposable probe exists only in test container, not in application source.
cat > "$work/app/public/ci-sapi.php" <<'PHP'
<?php
header('Content-Type: application/json');
echo json_encode(['sapi'=>PHP_SAPI,'version'=>PHP_VERSION_ID,'pdo'=>extension_loaded('pdo_mysql')]);
PHP
chmod -R a+rX "$work/app" "$work/conf"
chmod 755 "$work"
sudo chown 65534:65534 "$work/state"
chmod 700 "$work/state" || sudo chmod 700 "$work/state"
docker run -d --name pz010-ols --network "$network" -p 127.0.0.1:8098:8088   -v "$work/app:/srv/pz:ro" -v "$work/state:/srv/state"   -v "$work/conf:/srv/ci-conf:ro"   --entrypoint /bin/sh "$image" -ec 'mkdir -p /tmp/lshttpd /usr/local/lsws/conf/vhosts/pz010; printf "\n" >> /usr/local/lsws/conf/httpd_config.conf; cat /srv/ci-conf/httpd_config.conf >> /usr/local/lsws/conf/httpd_config.conf; cp /srv/ci-conf/vhconf.conf /usr/local/lsws/conf/vhosts/pz010/vhconf.conf; test -s /usr/local/lsws/conf/mime.properties; set -x; /usr/local/lsws/bin/openlitespeed -t; echo CONFIG_TEST_OK; /usr/local/lsws/bin/lswsctrl start; exec tail -F /usr/local/lsws/logs/error.log'
docker image inspect "$image" --format '{{json .RepoDigests}}'
docker inspect pz010-ols --format '{{json .State}}'
url=http://127.0.0.1:8098
for i in $(seq 1 30); do
  test "$(docker inspect pz010-ols --format '{{.State.Running}}')" = true
  if curl -fsS "$url/ci-sapi.php" > "$work/sapi.json"; then break; fi
  sleep 2
done
curl -fsS "$url/ci-sapi.php" > "$work/sapi.json"
python3 - "$work/sapi.json" <<'PY'
import json,sys
p=json.load(open(sys.argv[1]))
assert p['sapi']=='litespeed' and 80500<=p['version']<80600 and p['pdo'] is True,p
print('PASS real OpenLiteSpeed LSAPI PHP 8.5 PDO MySQL',p)
PY
status() { curl -sS -o "$work/body" -w '%{http_code}' "$url$1"; }
cli() {
  docker exec -u 65534:65534 -e PZ_STATE_DIR=/srv/state -e PZ_DB_HOST=db -e PZ_DB_NAME=pz010 -e PZ_DB_USER=pz010 -e PZ_DB_PASSWORD=ci-only-pz010 pz010-ols /usr/local/lsws/lsphp85/bin/php /srv/pz/bin/lifecycle.php "$@"
}
test "$(status /health)" = 503
cli maintenance:on
cli install
test "$(status /health)" = 503
cli maintenance:off
test "$(status /health)" = 200
grep -F '{"status":"ok"}' "$work/body"
test "$(status /not-found)" = 404
test "$(curl -sS -o "$work/body" -w '%{http_code}' -X POST "$url/health")" = 405
cli maintenance:on
test "$(status /health)" = 503
cli upgrade
cli maintenance:off
test "$(status /health)" = 200
echo 'PASS OpenLiteSpeed install upgrade maintenance resume and routing'
