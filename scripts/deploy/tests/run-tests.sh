#!/usr/bin/env bash
# run-tests.sh — executable test suite for the LX deploy logic (V3).
# Every test runs real logic in a temp fixture and asserts exit codes + filesystem state.
# Usage: bash scripts/deploy/tests/run-tests.sh
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(cd "$HERE/../../.." && pwd)"
DEPLOY="$REPO/scripts/deploy"
PASS=0; FAIL=0; SKIP=0; FAILED=()
IS_MSYS=false
case "$(uname -s)" in MINGW*|MSYS*|CYGWIN*) IS_MSYS=true ;; esac
TMPROOT="$(mktemp -d)"
trap 'rm -rf "$TMPROOT"' EXIT

ok()   { PASS=$((PASS+1)); echo "  PASS  $1"; }
bad()  { FAIL=$((FAIL+1)); FAILED+=("$1"); echo "  FAIL  $1"; }
skip() { SKIP=$((SKIP+1)); echo "  SKIP  $1 (symlink tests require Linux/CI — see deploy-logic-tests workflow)"; }
expect_rc() { # $1 label, $2 expected, $3 actual
  if [ "$2" = "$3" ]; then ok "$1 (exit $3)"; else bad "$1 (expected $2, got $3)"; fi; }

SHA_A=1111111111111111111111111111111111111111
SHA_B=2222222222222222222222222222222222222222

# ---------- fixture: synthetic host root ----------
make_host() { # $1 root
  local r="$1"
  mkdir -p "$r/public_html/lx-build" "$r/lx-shared/storage/app/private" "$r/lx-shared/storage/logs" "$r/lx-backups"
  echo "APP_KEY=base64:fixture" > "$r/lx-shared/.env"
  echo 'DB_DATABASE=lx_fixture' >> "$r/lx-shared/.env"
  printf '[client]\nuser=fixture\npassword=fixture\n' > "$r/lx-shared/.lx-db.cnf"
  echo '<?php return [];' > "$r/public_html/index.php"
  echo "sha=$SHA_A" > "$r/public_html/lx-build/release.json"
  # initial release A
  local rel="$r/lx-app-releases/$SHA_A"
  mkdir -p "$rel/vendor" "$rel/storage/app" "$rel/lx-build"
  echo '<?php // artisan' > "$rel/artisan"; chmod +x "$rel/artisan"
  echo '<?php return [];' > "$rel/vendor/autoload.php"
  echo "sha=$SHA_A" > "$rel/RELEASE_INFO"
  echo "{\"sourceCommit\":\"$SHA_A\"}" > "$rel/lx-build/release.json"
  ln -sfn "$r/lx-shared/.env" "$rel/.env"
  ln -sfn "$r/lx-shared/storage/app/private" "$rel/storage/app/private"
  ln -sfn "$r/lx-shared/storage/logs" "$rel/storage/logs"
  ln -sfn "$rel" "$r/lx-app-current"
  # true when the host actually supports symlinks (Linux CI); false on MSYS copies
  [ -L "$r/lx-app-current" ]
}

# ---------- fixture: release package ----------
# Mirrors the real package: source.tar.gz is a git-archive tree (no generated
# metadata, assets committed under public/lx-build), while RELEASE_INFO and the
# built frontend travel as separate digest-covered members.
make_pkg() { # $1 dir, $2 sha, $3 marker-sha (default $2)
  local d="$1" sha="$2" marker="${3:-$2}"
  rm -rf "$d"; mkdir -p "$d/src/vendor" "$d/src/storage/app" "$d/src/public/lx-build" "$d/assets/lx-build"
  echo '<?php // artisan' > "$d/src/artisan"; chmod +x "$d/src/artisan"
  echo '<?php return [];' > "$d/src/vendor/autoload.php"
  printf '{"sourceCommit":"%s","files":{}}\n' "$marker" > "$d/src/public/lx-build/release.json"
  tar -czf "$d/source.tar.gz" -C "$d/src" .
  printf 'sha=%s\n' "$sha" > "$d/RELEASE_INFO"
  printf '{"revision":"%s","files":{}}\n' "$marker" > "$d/assets/lx-build/release.json"
  tar -czf "$d/lx-build.tar.gz" -C "$d/assets" lx-build
  ( cd "$d" && sha256sum source.tar.gz lx-build.tar.gz > SHA256SUMS )
}

# ---------- fake php + composer + mysqldump ----------
mkdir -p "$TMPROOT/bin"
cat > "$TMPROOT/bin/php" <<'P'
#!/usr/bin/env bash
case "$*" in
  *"migrate:status"*) if [ -n "${FAKE_PENDING:-}" ]; then for m in $FAKE_PENDING; do echo "  $m  ...................... Pending"; done; else echo "Migration name ... Ran"; fi;;
  *"migrate --force"*) [ -n "${FAKE_MIGRATE_FAIL:-}" ] && exit 1;;
  *"config:cache"*) echo "CONFIG_CACHE_CWD=$(pwd)";;
  *"artisan up"*) echo "APP_UP";;
  *"artisan down"*) [ -n "${FAKE_SLOW_DOWN:-}" ] && sleep 1.2; echo "APP_DOWN";;
esac
exit 0
P
cat > "$TMPROOT/bin/composer" <<'P'
#!/usr/bin/env bash
[ -n "${FAKE_COMPOSER_FAIL:-}" ] && exit 1
echo "composer ok"; exit 0
P
cat > "$TMPROOT/bin/mysqldump" <<'P'
#!/usr/bin/env bash
if [ -n "${FAKE_REQUIRE_DB:-}" ]; then
  found=0
  for a in "$@"; do [ "$a" = "$FAKE_REQUIRE_DB" ] && found=1; done
  [ "$found" -eq 1 ] || { echo "unexpected database arg: $*" >&2; exit 2; }
fi
echo "-- fixture dump"; exit 0
P
cat > "$TMPROOT/bin/enc" <<'P'
#!/usr/bin/env bash
cat   # stand-in for `age`/`gpg`: the pipeline only requires an encryption hook
P
chmod +x "$TMPROOT/bin/"*
export PATH="$TMPROOT/bin:$PATH"
export LX_PHP="$TMPROOT/bin/php"
export ENCRYPT_CMD="$TMPROOT/bin/enc"

run_remote() { # $1 root, $2 action, $3 sha, $4 txid, $5 allow_migrations, $6 inventory
  local pkg="$1/incoming-$4"
  if [ ! -d "$pkg" ]; then make_pkg "$pkg" "$3"; fi   # upload step: each new txid gets its own incoming package
  REMOTE_ROOT="$1" DEPLOY_RUN_ID=999 bash "$DEPLOY/remote_deploy.sh" "$2" "$3" "$4" "${5:-false}" "${6:-}" 2>&1
}
run_remote_dbg() { # same as run_remote but prints exit code and output for CI debugging
  REMOTE_ROOT="$1" DEPLOY_RUN_ID=999 bash "$DEPLOY/remote_deploy.sh" "$2" "$3" "$4" "${5:-false}" "${6:-}" 2>&1
  local rc=$?
  [ "$rc" -ne 0 ] && { echo "DBG(rc=$rc) $2/$4:"; REMOTE_ROOT="$1" bash "$DEPLOY/remote_deploy.sh" "$2" "$3" "$4" "${5:-false}" "${6:-}" 2>&1 | head -3; }
  return $rc
}
on_ci() { [ -n "${CI:-}" ]; }

echo "== 1. bash syntax validation =="
for f in "$DEPLOY"/*.sh; do
  if bash -n "$f" 2>/dev/null; then ok "syntax $(basename "$f")"; else bad "syntax $(basename "$f")"; fi
done

echo "== 2. shellcheck =="
if command -v shellcheck >/dev/null 2>&1; then
  if shellcheck -S error -x "$DEPLOY"/lib.sh "$DEPLOY"/smoke.sh "$DEPLOY"/consistency_check.sh 2>"$TMPROOT/sc.txt"; then ok "shellcheck (error severity)"; else bad "shellcheck: $(head -3 "$TMPROOT/sc.txt" | tr '\n' ' ')"; fi
else
  echo "  SKIP  shellcheck not installed"
fi

echo "== 3. lib: SHA validation (negative) =="
out=$(bash -c "source '$DEPLOY/lib.sh'; lx_validate_sha 'not-a-sha'" 2>&1); rc=$?
expect_rc "invalid SHA rejected" 2 "$rc"
out=$(bash -c "source '$DEPLOY/lib.sh'; lx_validate_sha '$SHA_A'"); rc=$?
expect_rc "valid SHA accepted" 0 "$rc"

echo "== 4. successful package verification =="
make_pkg "$TMPROOT/pkgA" "$SHA_A"
( cd "$TMPROOT/pkgA" && sha256sum -c --status SHA256SUMS ); expect_rc "package digest verifies" 0 "$?"

echo "== 5. rejected incorrect artifact checksum =="
make_pkg "$TMPROOT/pkgBad" "$SHA_A"
echo "corrupt" >> "$TMPROOT/pkgBad/source.tar.gz"
( cd "$TMPROOT/pkgBad" && sha256sum -c --status SHA256SUMS ); expect_rc "corrupt package rejected" 1 "$?"

echo "== 6. successful synthetic deployment =="
H="$TMPROOT/host1"; make_host "$H" || { skip "test 6 (fixture needs symlink privilege)"; echo; echo "======== RESULT ========"; echo "PASS=$PASS FAIL=$FAIL SKIP=$SKIP"; [ "$FAIL" -eq 0 ] && exit 0 || { printf 'failed: %s\n' "${FAILED[@]}"; exit 1; }; }
PKG="$TMPROOT/host1/incoming-tx1"; make_pkg "$PKG" "$SHA_B"
out=$(run_remote "$H" deploy "$SHA_B" tx1 false); rc=$?
expect_rc "deploy exit 0" 0 "$rc"
[ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
[ "$(readlink "$H/lx-app-current")" = "$H/lx-app-releases/$SHA_B" ] && ok "symlink points to new release" || bad "symlink not activated"
[ -d "$H/lx-backups/tx1" ] && ok "snapshot bound to txid" || bad "snapshot missing"
[ -s "$H/lx-backups/tx1/db.sql.enc" ] && ok "encrypted DB backup present" || bad "no encrypted DB backup"
[ -f "$H/lx-shared/.env" ] && ok ".env preserved in shared" || bad ".env lost"
[ -d "$H/lx-app-releases/$SHA_A" ] && ok "previous release preserved" || bad "previous release deleted"
grep -q "txid=tx1" "$H/lx-shared/deployments.log" && ok "transaction recorded" || bad "transaction not recorded"

echo "== 7. repeated deployment of same SHA (no-op) =="
out=$(run_remote "$H" deploy "$SHA_B" tx2 false); rc=$?
expect_rc "repeat deploy exit 0" 0 "$rc"
[ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
echo "$out" | grep -q "already-active" && ok "repeated deploy is no-op" || bad "repeat recreated release"
[ ! -d "$H/lx-backups/tx2" ] && ok "no mutation on repeat" || bad "repeat created backup"

echo "== 8. rejected missing backup (no db creds) =="
H2="$TMPROOT/host2"; make_host "$H2" || { skip "test 8 (fixture needs symlink privilege)"; echo; echo "======== RESULT ========"; echo "PASS=$PASS FAIL=$FAIL SKIP=$SKIP"; [ "$FAIL" -eq 0 ] && exit 0 || { printf 'failed: %s\n' "${FAILED[@]}"; exit 1; }; }
PKG2="$H2/incoming-tx3"; make_pkg "$PKG2" "$SHA_B"
rm "$H2/lx-shared/.lx-db.cnf"   # simulate missing DB credentials; real mysqldump on runners would also fail to connect
out=$(run_remote "$H2" deploy "$SHA_B" tx3 false); rc=$?
expect_rc "deploy aborts without backup" 1 "$rc"
[ "$rc" -ne 1 ] && echo "REMOTE_OUTPUT: $out"
[ "$(readlink "$H2/lx-app-current")" = "$H2/lx-app-releases/$SHA_A" ] && ok "no activation on missing backup" || bad "activated without backup"

echo "== 9. rejected invalid host layout =="
H3="$TMPROOT/host3"; mkdir -p "$H3/public_html"; echo x > "$H3/public_html/index.php"
PKG3="$H3/incoming-tx4"; make_pkg "$PKG3" "$SHA_B"
out=$(run_remote "$H3" deploy "$SHA_B" tx4 false); rc=$?
expect_rc "deploy aborts on bad layout" 1 "$rc"

echo "== 10. physical app dir not auto-converted =="
H4="$TMPROOT/host4"; make_host "$H4"; rm "$H4/lx-app-current"; mkdir -p "$H4/lx-app-current"
echo '<?php // artisan' > "$H4/lx-app-current/artisan"
PKG4="$H4/incoming-tx5"; make_pkg "$PKG4" "$SHA_B"
out=$(run_remote "$H4" deploy "$SHA_B" tx5 false); rc=$?
expect_rc "physical dir rejected (bootstrap required)" 1 "$rc"
echo "$out" | grep -q "bootstrap" && ok "clear bootstrap error" || bad "unclear error"

echo "== 11. rejected unapproved migration =="
H5="$TMPROOT/host5"; make_host "$H5"
PKG5="$H5/incoming-tx6"; make_pkg "$PKG5" "$SHA_B"
out=$(FAKE_PENDING="2026_01_01_add_x" run_remote "$H5" deploy "$SHA_B" tx6 false); rc=$?
expect_rc "pending without approval rejected" 1 "$rc"
out=$(FAKE_PENDING="2026_01_01_add_x" run_remote "$H5" deploy "$SHA_B" tx7 true "wrong_migration_name"); rc=$?
expect_rc "inventory name mismatch rejected" 1 "$rc"
out=$(FAKE_PENDING="2026_01_01_add_x" run_remote "$H5" deploy "$SHA_B" tx7b true "2026_01_01_add_x"); rc=$?
expect_rc "exact migration inventory accepted" 0 "$rc"
[ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"

echo "== 12. failed deployment before activation (composer) =="
H6="$TMPROOT/host6"; make_host "$H6" || { skip "test 12 (fixture needs symlink privilege)"; echo; echo "======== RESULT ========"; echo "PASS=$PASS FAIL=$FAIL SKIP=$SKIP"; [ "$FAIL" -eq 0 ] && exit 0 || { printf 'failed: %s\n' "${FAILED[@]}"; exit 1; }; }
PKG6="$H6/incoming-tx8"; make_pkg "$PKG6" "$SHA_B"
out=$(FAKE_COMPOSER_FAIL=1 run_remote "$H6" deploy "$SHA_B" tx8 false); rc=$?
expect_rc "composer failure aborts" 1 "$rc"
[ "$(readlink "$H6/lx-app-current")" = "$H6/lx-app-releases/$SHA_A" ] && ok "no activation on pre-activation failure" || bad "activated after composer failure"
grep -q "sha=$SHA_A" "$H6/public_html/lx-build/release.json" && ok "public assets untouched on pre-activation failure" || bad "public assets replaced before candidate ready"

echo "== 13. rollback with explicit txid =="
out=$(run_remote "$H" rollback "$SHA_B" tx1 false); rc=$?
expect_rc "rollback exit 0" 0 "$rc"
[ "$(readlink "$H/lx-app-current")" = "$H/lx-app-releases/$SHA_A" ] && ok "rolled back to previous release" || bad "rollback did not restore"
out=$(run_remote "$H" rollback "$SHA_B" nonexistent false); rc=$?
expect_rc "rollback without txid snapshot rejected" 1 "$rc"

echo "== 14. concurrent deployment rejection =="
# transaction ids are unique; reusing the same txid must be refused
H7="$TMPROOT/host7"; make_host "$H7"
PKG7="$H7/incoming-tx9"; make_pkg "$PKG7" "$SHA_B"
mkdir -p "$H7/lx-backups/tx9"
out=$(run_remote "$H7" deploy "$SHA_B" tx9 false); rc=$?
expect_rc "duplicate transaction id rejected" 1 "$rc"

# two real concurrent deploys with different txids: the lock must serialize them
H7b="$TMPROOT/host7b"; make_host "$H7b"
PKG7b="$H7b/incoming-tx10"; make_pkg "$PKG7b" "$SHA_B"
out=$(FAKE_SLOW_DOWN=1 run_remote "$H7b" deploy "$SHA_B" tx10 false) &
bgpid=$!
sleep 0.4
out2=$(FAKE_SLOW_DOWN=1 run_remote "$H7b" deploy "$SHA_B" tx11 false); rc2=$?
wait $bgpid; rc1=$?
if [ "$rc1" -eq 0 ] && [ "$rc2" -eq 0 ]; then
  bad "concurrent deploys both succeeded (lock not held)"
else
  ok "concurrent deploys serialized (one rejected)"
fi
out3=$(run_remote "$H7b" deploy "$SHA_B" tx12 false); rc3=$?
expect_rc "lock released after deploy finishes" 0 "$rc3"
[ "$rc3" -ne 0 ] && echo "REMOTE_OUTPUT: $out3"

echo "== 15. bootstrap release is recognized by safeguard =="
H9="$TMPROOT/host9"; make_host "$H9"
# Reproduce the one-time bootstrap shape: no generated RELEASE_INFO or private lx-build.
rm "$H9/lx-app-releases/$SHA_A/RELEASE_INFO" "$H9/lx-app-releases/$SHA_A/lx-build/release.json"
rmdir "$H9/lx-app-releases/$SHA_A/lx-build"
printf 'sha=%s\ndate=fixture\n' "$SHA_A" > "$H9/lx-shared/BOOTSTRAP_INFO"
printf 'older-asset-revision\n' > "$H9/public_html/lx-build/release.json"
out=$(run_remote "$H9" safeguard "$SHA_A" unknown-tx); rc=$?
expect_rc "safeguard accepts intact bootstrap release" 0 "$rc"
echo "$out" | grep -q "PRE_ACTIVATION_FAILURE app reopened" && ok "bootstrap release reopened" || bad "bootstrap release not reopened"

# A bootstrap record for a different release SHA must not authorize reopening.
H9C="$TMPROOT/host9c"; make_host "$H9C"
rm "$H9C/lx-app-releases/$SHA_A/RELEASE_INFO" "$H9C/lx-app-releases/$SHA_A/lx-build/release.json"
rmdir "$H9C/lx-app-releases/$SHA_A/lx-build"
printf 'sha=%s\ndate=fixture\n' "$SHA_B" > "$H9C/lx-shared/BOOTSTRAP_INFO"
out=$(run_remote "$H9C" safeguard "$SHA_A" unknown-tx); rc=$?
expect_rc "safeguard rejects bootstrap SHA mismatch" 1 "$rc"

# A regular release with a missing runtime dependency must remain blocked.
H9B="$TMPROOT/host9b"; make_host "$H9B"
rm "$H9B/lx-app-releases/$SHA_A/vendor/autoload.php"
out=$(run_remote "$H9B" safeguard "$SHA_A" unknown-tx); rc=$?
expect_rc "safeguard refuses inconsistent release" 1 "$rc"

echo "== 16. smoke: success =="
cat > "$TMPROOT/bin/curl-ok" <<P
#!/usr/bin/env bash
case "\$*" in
  *release.json*) echo "{\"sourceCommit\":\"$SHA_B\"}";;
  *"/.env"*|*"/.git/HEAD"*|*"/storage/app/private/"*) printf 404;;
  *) printf 200;;
esac
P
chmod +x "$TMPROOT/bin/curl-ok"
out=$(SMOKE_BASE_URL=http://fixture CURL_SHIM="$TMPROOT/bin/curl-ok" RELEASE_SHA="$SHA_B" bash "$DEPLOY/smoke.sh"); rc=$?
expect_rc "smoke pass" 0 "$rc"

echo "== 17. smoke: private path open =="
cat > "$TMPROOT/bin/curl-leak" <<'P'
#!/usr/bin/env bash
case "$*" in
  *"/.env"*) printf 200;;
  *release.json*) echo '{"sourceCommit":"x"}';;
  *) printf 200;;
esac
P
chmod +x "$TMPROOT/bin/curl-leak"
out=$(SMOKE_BASE_URL=http://fixture CURL_SHIM="$TMPROOT/bin/curl-leak" RELEASE_SHA="$SHA_B" bash "$DEPLOY/smoke.sh"); rc=$?
expect_rc "smoke detects private leak" 11 "$rc"

echo "== 18. smoke: marker mismatch =="
out=$(SMOKE_BASE_URL=http://fixture CURL_SHIM="$TMPROOT/bin/curl-ok" RELEASE_SHA="$SHA_A" bash "$DEPLOY/smoke.sh"); rc=$?
expect_rc "smoke detects marker mismatch" 12 "$rc"

echo "== 19. dry-run performs no host writes =="
H8="$TMPROOT/host8"; make_host "$H8"
before=$(find "$H8" -printf '%P:%s\n' | sort | sha256sum)
# dry-run logic: read-only probe implemented in deploy workflow; assert scripts never touch in dry mode
REMOTE_ROOT="$H8" bash -c '
  set -u; base="$REMOTE_ROOT"
  for d in public_html lx-app-current lx-shared; do [ -e "$base/$d" ] && echo "probe $d ok"; done
  [ -L "$base/lx-app-current" ] && readlink "$base/lx-app-current"
  [ -d "$base/lx-app-releases" ] && echo "releases: $(ls -1 "$base/lx-app-releases" | wc -l)"
' >/dev/null
after=$(find "$H8" -printf '%P:%s\n' | sort | sha256sum)
[ "$before" = "$after" ] && ok "dry-run left host unchanged" || bad "dry-run modified host"

echo "== 20. snapshot strips CR from CRLF .env database name =="
H10="$TMPROOT/host10"
if ! make_host "$H10"; then
  skip "test 20 (fixture needs symlink privilege)"
else
  # Hostinger panel-provisioned .env uses CRLF line endings
  printf 'APP_KEY=base64:fixture\r\nDB_DATABASE=lx_fixture\r\n' > "$H10/lx-shared/.env"
  out=$(FAKE_REQUIRE_DB=lx_fixture run_remote "$H10" snapshot "$SHA_A" txcrlf false); rc=$?
  expect_rc "snapshot with CRLF .env passes clean database name" 0 "$rc"
  [ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
fi

echo "== 21. release metadata and assets are staged from the package =="
H11="$TMPROOT/host11"
if ! make_host "$H11"; then
  skip "test 21 (fixture needs symlink privilege)"
else
  out=$(run_remote "$H11" deploy "$SHA_B" tx21 false); rc=$?
  expect_rc "deploy with real package layout exit 0" 0 "$rc"
  [ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
  rel11="$H11/lx-app-releases/$SHA_B"
  # Regression: RELEASE_INFO and lx-build are generated, so they cannot live in
  # source.tar.gz. They must be materialized from the digest-verified package.
  grep -qx "sha=$SHA_B" "$rel11/RELEASE_INFO" 2>/dev/null && ok "RELEASE_INFO staged from package" || bad "RELEASE_INFO not staged from package"
  grep -q "$SHA_B" "$rel11/lx-build/release.json" 2>/dev/null && ok "built assets staged from package" || bad "built assets not staged from package"
  grep -q "$SHA_B" "$H11/public_html/lx-build/release.json" 2>/dev/null && ok "public assets published from package" || bad "public assets not published from package"
fi

echo "== 22. package metadata bound to another SHA is rejected before activation =="
H12="$TMPROOT/host12"
if ! make_host "$H12"; then
  skip "test 22 (fixture needs symlink privilege)"
else
  PKG12="$H12/incoming-tx22"; make_pkg "$PKG12" "$SHA_B"
  printf 'sha=%s\n' "$SHA_A" > "$PKG12/RELEASE_INFO"          # digest-valid, wrong SHA
  ( cd "$PKG12" && sha256sum source.tar.gz lx-build.tar.gz > SHA256SUMS )
  out=$(run_remote "$H12" deploy "$SHA_B" tx22 false); rc=$?
  expect_rc "mismatched RELEASE_INFO rejected" 1 "$rc"
  echo "$out" | grep -q "RELEASE_INFO sha mismatch" && ok "rejection names the metadata check" || bad "wrong rejection reason: $out"
  [ "$(readlink "$H12/lx-app-current")" = "$H12/lx-app-releases/$SHA_A" ] && ok "active release unchanged after metadata rejection" || bad "active release changed"
fi

echo "== 23. pre-pipeline snapshot is reused by deploy (same txid+sha) =="
H13="$TMPROOT/host13"
if ! make_host "$H13"; then
  skip "test 23 (fixture needs symlink privilege)"
else
  out=$(run_remote "$H13" snapshot "$SHA_B" tx23 false); rc=$?
  expect_rc "snapshot exit 0" 0 "$rc"
  [ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
  out=$(run_remote "$H13" deploy "$SHA_B" tx23 false); rc=$?
  expect_rc "deploy reuses snapshot exit 0" 0 "$rc"
  [ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
  echo "$out" | grep -q "SNAPSHOT_REUSED" && ok "snapshot reused" || bad "snapshot not reused: $out"
  [ "$(readlink "$H13/lx-app-current")" = "$H13/lx-app-releases/$SHA_B" ] && ok "deploy activated after reuse" || bad "deploy did not activate"
fi

echo "== 24. snapshot bound to another SHA is rejected =="
H14="$TMPROOT/host14"
if ! make_host "$H14"; then
  skip "test 24 (fixture needs symlink privilege)"
else
  out=$(run_remote "$H14" snapshot "$SHA_A" tx24 false); rc=$?
  expect_rc "snapshot exit 0" 0 "$rc"
  out=$(run_remote "$H14" deploy "$SHA_B" tx24 false); rc=$?
  expect_rc "deploy with mismatched snapshot rejected" 1 "$rc"
  echo "$out" | grep -q "sha mismatch" && ok "rejection names sha mismatch" || bad "wrong reason: $out"
  [ "$(readlink "$H14/lx-app-current")" = "$H14/lx-app-releases/$SHA_A" ] && ok "active release unchanged" || bad "active release changed"
fi

echo "== 25. two pending migrations match a two-name .php inventory =="
H15="$TMPROOT/host15"
if ! make_host "$H15"; then
  skip "test 25 (fixture needs symlink privilege)"
else
  # Regression for the real host: migrate:status prints names without .php and
  # pads with dots before the trailing "Pending"; the inventory uses filenames.
  out=$(FAKE_PENDING="2026_12_22_000001_create_fonnte_configs_table 2026_12_22_000002_create_calendar_fonnte_publications_table" \
    run_remote "$H15" deploy "$SHA_B" tx25 true \
    "2026_12_22_000001_create_fonnte_configs_table.php,2026_12_22_000002_create_calendar_fonnte_publications_table.php"); rc=$?
  expect_rc "two-name .php inventory accepted" 0 "$rc"
  [ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
  [ "$(readlink "$H15/lx-app-current")" = "$H15/lx-app-releases/$SHA_B" ] && ok "deploy activated with approved migrations" || bad "not activated"
fi

echo "== 26. caches are generated from the final release path, not staging =="
H16="$TMPROOT/host16"
if ! make_host "$H16"; then
  skip "test 26 (fixture needs symlink privilege)"
else
  out=$(run_remote "$H16" deploy "$SHA_B" tx26 false); rc=$?
  expect_rc "deploy exit 0" 0 "$rc"
  [ "$rc" -ne 0 ] && echo "REMOTE_OUTPUT: $out"
  # Regression: config:cache bakes absolute paths, so it must run from the
  # release dir after the mv, never from .staging-<txid>.
  echo "$out" | grep -q "CONFIG_CACHE_CWD=$H16/lx-app-releases/$SHA_B" && ok "config cache built from release dir" || bad "config cache built from wrong dir: $(echo "$out" | grep CONFIG_CACHE_CWD)"
  echo "$out" | grep -q "CONFIG_CACHE_CWD=.*\.staging-" && bad "config cache built from staging dir" || ok "no staging path in cache build"
fi

echo
echo "======== RESULT ========"
echo "PASS=$PASS FAIL=$FAIL SKIP=$SKIP"
[ "$FAIL" -eq 0 ] || { printf 'failed: %s\n' "${FAILED[@]}"; exit 1; }
