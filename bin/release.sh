#!/usr/bin/env bash
set -euo pipefail
umask 077
cd "$(dirname "$0")/.."
target=${1:?absolute new release directory}
[[ "$target" == /* && ! -e "$target" && ! -L "$target" ]]
parent=$(realpath -e -- "$(dirname "$target")")
[[ "$parent/" != "$PWD/"* ]]
tmp=$(mktemp -d "$parent/.pz-build.XXXXXXXX")
trap 'rm -rf -- "$tmp"' EXIT
mkdir "$tmp/web" "$tmp/private"
for item in bin src database/migrations bootstrap.php dispatch.php; do
    test -z "$(find "$item" -type l -print -quit)"
    mkdir -p "$tmp/private/$(dirname "$item")"
    cp -R "$item" "$tmp/private/$item"
done
rm "$tmp/private/bin/release.sh"
test -z "$(find "$tmp/private" -type f ! -name '*.php' ! -name '*.sql' -print -quit)"
sed "s|'/dispatch.php'|'/../private/dispatch.php'|" index.php > "$tmp/web/index.php"
grep -Fq '/../private/dispatch.php' "$tmp/web/index.php"
cp .htaccess "$tmp/web/"
(cd "$tmp"; find private web -type f -print0 | sort -z | xargs -0 sha256sum > SHA256SUMS; sha256sum -c SHA256SUMS >/dev/null)
mv -T --no-clobber -- "$tmp" "$target"
test ! -e "$tmp"
echo 'P16 release ready'
