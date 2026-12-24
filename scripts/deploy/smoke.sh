#!/usr/bin/env bash
# smoke.sh — production HTTP smoke gates. Findings 3, 19, 20.
# Env: SMOKE_BASE_URL, RELEASE_SHA (expected), CURL_SHIM (optional curl replacement)
# Exit codes: 0 pass, 10 public-path fail, 11 private-path open, 12 marker mismatch.
set -u
base="${SMOKE_BASE_URL:-https://luxuryelite.web.id}"
sha="${RELEASE_SHA:?}"
curl_bin="${CURL_SHIM:-curl}"

pub() {
  local code
  code=$("$curl_bin" -s -o /dev/null -w '%{http_code}' "$1") || code=000
  echo "SMOKE $1 -> $code"
  [[ "$code" == "200" ]] || { echo "PUBLIC_FAIL:$1:$code"; ok=10; return 1; }
}
priv() {
  local code
  code=$("$curl_bin" -s -o /dev/null -w '%{http_code}' "$1") || code=000
  echo "SMOKE $1 -> $code"
  case "$code" in 403|404) return 0 ;; *) echo "PRIVATE_OPEN:$1:$code"; ok=11; return 1 ;; esac
}

ok=0
pub "$base/"            || true
pub "$base/roster"      || true
pub "$base/login"       || true
priv "$base/.env"       || true
priv "$base/.git/HEAD"  || true
priv "$base/storage/app/private/" || true

# marker check only if no worse failure
if ! "$curl_bin" -s "$base/lx-build/release.json" | grep -q "$sha"; then
  echo "MARKER_MISMATCH"
  [ "$ok" -eq 0 ] && ok=12
fi

exit "$ok"
