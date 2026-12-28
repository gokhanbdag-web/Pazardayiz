#!/usr/bin/env bash
# GitHub-hosted disposable CI only: real MariaDB 10.11, independent of Docker registry auth.
set -euo pipefail
[[ "$#" = 4 && "${GITHUB_ACTIONS:-}" = true && "${RUNNER_OS:-}" = Linux && -n "${RUNNER_TEMP:-}" ]]
database="$1"; user="$2"; password="$3"; root_password="$4"
[[ "$database" =~ ^[a-z][a-z0-9_]*$ && "$user" =~ ^[a-z][a-z0-9_]*$ ]]
[[ "$password" =~ ^[A-Za-z0-9_-]+$ && "$root_password" =~ ^[A-Za-z0-9_-]+$ ]]
# Never touch a preinstalled DB's contents. Stop services on the disposable runner.
for name in mysql mariadb; do
  if systemctl is-active --quiet "$name"; then sudo systemctl stop "$name"; fi
done
sudo apt-get -o Acquire::Languages=none -o Acquire::Retries=3 update
sudo DEBIAN_FRONTEND=noninteractive apt-get -o Acquire::Retries=3 install -y --no-install-recommends mariadb-server mariadb-client
for name in mysql mariadb; do
  if systemctl is-active --quiet "$name"; then sudo systemctl stop "$name"; fi
done
work="$(mktemp -d "$RUNNER_TEMP/pz-mariadb.XXXXXXXX")"
chmod 700 "$work"
mariadb-install-db --no-defaults --basedir=/usr --datadir="$work/data" --auth-root-authentication-method=normal --skip-test-db >"$work/init.log" 2>&1 || { cat "$work/init.log"; exit 1; }
nohup mariadbd --no-defaults --datadir="$work/data" --socket="$work/db.sock" --pid-file="$work/db.pid" --port=3306 --bind-address=127.0.0.1 --skip-name-resolve >"$work/server.log" 2>&1 </dev/null &
pid=$!
ready=0
for _ in $(seq 1 60); do
  if mariadb-admin --no-defaults --socket="$work/db.sock" -u root ping --silent; then ready=1; break; fi
  kill -0 "$pid" || break
  sleep 1
done
if [[ "$ready" != 1 ]]; then cat "$work/server.log"; exit 1; fi
version="$(mariadb --no-defaults --socket="$work/db.sock" -u root -Nse 'SELECT VERSION()')"
[[ "$version" =~ ^10\.11\.[0-9]+.*MariaDB ]] || { printf 'Unexpected MariaDB version: %s\n' "$version"; exit 1; }
mariadb --no-defaults --socket="$work/db.sock" -u root <<SQL
CREATE DATABASE \`$database\` CHARACTER SET utf8mb4;
CREATE USER '$user'@'127.0.0.1' IDENTIFIED BY '$password';
GRANT ALL PRIVILEGES ON \`$database\`.* TO '$user'@'127.0.0.1';
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY '$root_password';
ALTER USER 'root'@'127.0.0.1' IDENTIFIED BY '$root_password';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
ALTER USER 'root'@'localhost' IDENTIFIED BY '$root_password';
SQL
MYSQL_PWD="$password" mariadb --no-defaults --protocol=tcp -h 127.0.0.1 -u "$user" "$database" -Nse 'SELECT 1' | grep -Fx 1
MYSQL_PWD="$root_password" mariadb --no-defaults --protocol=tcp -h 127.0.0.1 -u root -Nse "SELECT SUPPORT FROM information_schema.ENGINES WHERE ENGINE='InnoDB'" | grep -Ex 'YES|DEFAULT'
printf 'PASS isolated real MariaDB %s; InnoDB and TCP application/root fixtures ready\n' "$version"
