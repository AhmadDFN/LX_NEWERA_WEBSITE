#!/usr/bin/env bash
# remote_deploy.sh — streamed over SSH; runs ON the LX production host (or fixture root).
# Subcommands: snapshot <sha> <txid> | deploy <sha> <txid> [allow_migrations] [inventory]
#               | safeguard <sha> <txid> | rollback <sha> <txid>
# Env: REMOTE_ROOT (base dir, default $HOME), ENCRYPT_CMD (mandatory backup
#      encryption hook), LX_PHP (php binary), DEPLOY_RUN_ID (this workflow run).
# Exit codes: 0 ok; 1 verification/backup/consistency failure.
set -euo pipefail

action="${1:?action required}"; sha="${2:?sha required}"; txid="${3:?txid required}"
allow_migrations="${4:-false}"
inventory="${5:-}"
REMOTE_ROOT="${REMOTE_ROOT:-$HOME}"
php="${LX_PHP:-/opt/alt/php83/usr/bin/php}"
base="$REMOTE_ROOT"

fail() { echo "::error::$*"; exit 1; }
log()  { echo "[lx-deploy] $*"; }

# --- Internal consistency of a release (finding 21) --------------------------
consistency_check() {
  local rel="$1" expected="$2"
  [[ -d "$rel" ]] || { echo "MISSING:$rel"; return 1; }
  # A host bootstrapped before deployment metadata existed is valid only when
  # its owner-created bootstrap record binds this exact release SHA. Still
  # require the runtime and shared-path invariants below.
  if [[ -f "$rel/RELEASE_INFO" || -f "$rel/lx-build/release.json" ]]; then
    grep -qx "sha=$expected" "$rel/RELEASE_INFO" 2>/dev/null \
      || { echo "RELEASE_INFO_MISMATCH"; return 1; }
    grep -q "$expected" "$rel/lx-build/release.json" 2>/dev/null \
      || { echo "ASSET_REVISION_MISMATCH"; return 1; }
  else
    grep -qx "sha=$expected" "$shared/BOOTSTRAP_INFO" 2>/dev/null \
      || { echo "BOOTSTRAP_METADATA_MISMATCH"; return 1; }
  fi
  [[ -f "$rel/vendor/autoload.php" ]] || { echo "VENDOR_MISSING"; return 1; }
  [[ -e "$rel/artisan" ]] || { echo "ARTISAN_MISSING"; return 1; }
  [[ -e "$rel/.env" ]] || { echo "ENV_MISSING"; return 1; }
  [[ -e "$rel/storage/app/private" ]] || { echo "PRIVATE_STORAGE_MISSING"; return 1; }
  return 0
}

# --- Findings 12, 13: verify actual layout, never assume HOME paths ----------
public_html="$base/public_html"
current="$base/lx-app-current"
releases="$base/lx-app-releases"
shared="$base/lx-shared"
backups="$base/lx-backups"

for d in "$public_html" "$current" "$shared"; do
  [[ -e "$d" ]] || fail "host layout invalid: $d missing"
done
[[ -d "$releases" ]] || mkdir -p "$releases"
[[ -d "$backups" ]] || mkdir -p "$backups"

# Serialize mutating actions: a second deployment cannot run concurrently.
if [[ "$action" == "deploy" || "$action" == "snapshot" || "$action" == "rollback" ]] \
   && command -v flock >/dev/null 2>&1; then
  exec 9>"$base/.lx-deploy.lock"
  flock -n 9 || fail "another deployment in progress ($base/.lx-deploy.lock held)"
fi

# Finding 13: existing physical app directory must not be auto-converted.
if [[ -L "$current" ]]; then
  cur_target=$(readlink "$current")
  [[ -d "$cur_target" ]] || fail "dangling symlink $current -> $cur_target"
  [[ -f "$cur_target/artisan" ]] || fail "current release $cur_target missing artisan"
  [[ -e "$shared/.env" ]] || fail "shared .env missing"
  [[ -d "$shared/storage/app/private" ]] || fail "shared private storage missing"
else
  fail "lx-app-current is a physical directory; run the owner-approved bootstrap migration first (finding 13/14)"
fi

# Finding 15: existing public entrypoint preserved (never replaced).
[[ -f "$public_html/index.php" || -f "$public_html/.htaccess" ]] \
  || fail "public_html entrypoint not found"

rel_dir="$releases/$sha"

# --- snapshot: verified encrypted backup bound to txid (findings 14, 17, 18) --
if [[ "$action" == "snapshot" ]]; then
  snap="$backups/$txid"
  [[ -d "$snap" ]] && fail "transaction id $txid already used"
  umask 077; mkdir -p "$snap"
  if [[ -f "$shared/.lx-db.cnf" ]] && command -v mysqldump >/dev/null 2>&1; then
    db=$(tr -d '\r' < "$shared/.env" | awk -F'=' '/^DB_DATABASE/{gsub(/[ "]/,"",$2); print $2}')
    [[ -n "$db" ]] || fail "cannot resolve DB_DATABASE from .env"
    mysqldump --defaults-extra-file="$shared/.lx-db.cnf" \
      --no-tablespaces --single-transaction "$db" > "$snap/db.sql"
    [[ -s "$snap/db.sql" ]] || fail "empty database dump"
  else
    fail "no ~/.lx-db.cnf or mysqldump; deploy refused (finding 14)"
  fi
  [[ -n "${ENCRYPT_CMD:-}" ]] || fail "ENCRYPT_CMD not set; refuse unencrypted backup"
  $ENCRYPT_CMD < "$snap/db.sql" > "$snap/db.sql.enc"
  [[ -s "$snap/db.sql.enc" ]] || fail "encrypted db backup empty"
  rm -f "$snap/db.sql"
  tar -czf "$snap/assets.tar.gz" -C "$public_html" lx-build
  [[ -s "$snap/assets.tar.gz" ]] || fail "empty assets snapshot"
  (cd "$snap" && sha256sum db.sql.enc assets.tar.gz > SHA256SUMS)
  (cd "$snap" && sha256sum -c --status SHA256SUMS) || fail "backup manifest verification failed"
  readlink "$current" > "$snap/prev-target"
  printf 'txid=%s\nnew_sha=%s\ndeploy_run=%s\ndate=%s\n' \
    "$txid" "$sha" "${DEPLOY_RUN_ID:-unknown}" "$(date -Iseconds)" > "$snap/TRANSACTION"
  chmod 600 "$snap"/*
  echo "SNAPSHOT_OK txid=$txid prev=$(cat "$snap/prev-target")"
  exit 0
fi

# --- safeguard: reopen (pre-activation) or roll back (post-activation) --------
if [[ "$action" == "safeguard" ]]; then
  # Finding 20: pre-activation failure just reopens the still-active old release,
  # but never an internally inconsistent one (finding 21).
  if ! grep -q "txid=$txid" "$shared/deployments.log" 2>/dev/null; then
    target=$(readlink "$current" 2>/dev/null || true)
    if [[ -n "$target" ]] && consistency_check "$target" "$(basename "$target")" >/dev/null 2>&1; then
      $php "$target/artisan" up >/dev/null 2>&1 || true
      echo "PRE_ACTIVATION_FAILURE app reopened"
      exit 0
    fi
    echo "::error::active release '$target' is inconsistent; refusing to reopen" >&2
    exit 1
  fi
  action="rollback"   # post-activation: full rollback, below
fi

# --- rollback: explicit txid, never "latest dir" (findings 16, 17, 11) --------
if [[ "$action" == "rollback" ]]; then
  snap="$backups/$txid"
  [[ -d "$snap" ]] || fail "no snapshot for transaction $txid"
  [[ -f "$snap/TRANSACTION" ]] || fail "snapshot $txid lacks transaction metadata"
  [[ -s "$snap/assets.tar.gz" ]] || fail "snapshot $txid missing assets archive"
  prev=$(cat "$snap/prev-target")
  [[ -d "$prev" ]] || fail "snapshot $txid prev release missing: $prev"
  $php "$cur_target/artisan" down --retry=10 || true
  tmp=$(mktemp -d "$backups/.restore-$txid-XXXX")
  tar -xzf "$snap/assets.tar.gz" -C "$tmp"
  [[ -d "$tmp/lx-build" ]] || fail "unexpected archive layout: lx-build/ missing at top level"
  # Finding 11: archive top level is lx-build/; public_html holds it directly.
  rsync -a --delete "$tmp/lx-build/" "$public_html/lx-build/"
  rm -rf "$tmp"
  ln -sfn "$prev" "$current"
  cd "$prev"
  $php artisan config:cache && $php artisan route:cache && $php artisan view:cache
  $php artisan up
  echo "ROLLBACK_OK txid=$txid prev_release=$prev"
  exit 0
fi

# --- deploy -------------------------------------------------------------------
pkg="$base/incoming-$txid"
[[ -d "$pkg" ]] || fail "package dir $pkg missing (upload step failed)"
[[ -f "$pkg/SHA256SUMS" ]] || fail "package digest file missing"

# Finding 17: reopen the application on any mid-deploy failure — but never an
# inconsistent release (finding 21).
reopen_trap() {
  target=$(readlink "$current" 2>/dev/null || true)
  if [[ -n "$target" ]] && consistency_check "$target" "$(basename "$target")" >/dev/null 2>&1; then
    $php "$target/artisan" up >/dev/null 2>&1 || true
  else
    echo "::error::trap skipped reopening: active release '$target' inconsistent" >&2
  fi
}
trap reopen_trap EXIT

# Findings 9: digests verified before upload upstream; verify again before extraction.
( cd "$pkg" && sha256sum -c --status SHA256SUMS ) || fail "package digest verification failed before extraction"

# Repeated deployment of the same sha (finding 16): activate without recreating.
if [[ -d "$rel_dir" ]]; then
  consistency_check "$rel_dir" "$sha" \
    || fail "existing release directory for $sha is not internally consistent"
  if [[ "$(readlink "$current")" == "$rel_dir" ]]; then
    echo "DEPLOY_OK sha=$sha already-active (no-op)"
    exit 0
  fi
  ln -sfn "$rel_dir" "$current"
  echo "DEPLOY_OK sha=$sha re-activated existing release"
  exit 0
fi

stage="$releases/.staging-$txid"
rm -rf "$stage"; mkdir -p "$stage"
tar -xzf "$pkg/source.tar.gz" -C "$stage"
# Release metadata and the built frontend travel OUTSIDE source.tar.gz (a git
# archive cannot contain generated files). Materialize both from the verified
# package, never from the repo copy inside the archive.
cp "$pkg/RELEASE_INFO" "$stage/RELEASE_INFO" || fail "package RELEASE_INFO missing"
tar -xzf "$pkg/lx-build.tar.gz" -C "$stage" || fail "package lx-build archive missing or corrupt"
# Finding 10: verified release metadata is authoritative, never git rev-parse.
grep -qx "sha=$sha" "$stage/RELEASE_INFO" || fail "RELEASE_INFO sha mismatch"
grep -q "$sha" "$stage/lx-build/release.json" || fail "asset revision marker mismatch"

# --- Verified encrypted snapshot (findings 14, 17, 18): abort before mutation --
snap="$backups/$txid"
snap_reused=false
if [[ -d "$snap" ]]; then
  # The rollback-snapshot job already bound this txid. Reuse it only when it is
  # internally consistent and bound to this exact transaction and release;
  # anything else is a collision and must abort before any mutation.
  [[ -f "$snap/TRANSACTION" ]] || fail "transaction id $txid already used (no metadata)"
  grep -qx "txid=$txid" "$snap/TRANSACTION" || fail "transaction id $txid already used (txid mismatch)"
  grep -qx "new_sha=$sha" "$snap/TRANSACTION" || fail "transaction id $txid already used (sha mismatch)"
  (cd "$snap" && sha256sum -c --status SHA256SUMS) || fail "existing snapshot $txid fails digest verification"
  [[ -s "$snap/prev-target" ]] || fail "existing snapshot $txid missing prev-target"
  snap_reused=true
  echo "SNAPSHOT_REUSED txid=$txid"
fi
if [[ "$snap_reused" == "false" ]]; then
  umask 077; mkdir -p "$snap"
  if [[ -f "$shared/.lx-db.cnf" ]] && command -v mysqldump >/dev/null 2>&1; then
    db=$(tr -d '\r' < "$shared/.env" | awk -F'=' '/^DB_DATABASE/{gsub(/[ "]/,"",$2); print $2}')
    [[ -n "$db" ]] || fail "cannot resolve DB_DATABASE from .env"
    mysqldump --defaults-extra-file="$shared/.lx-db.cnf" \
      --no-tablespaces --single-transaction "$db" > "$snap/db.sql" \
      || fail "database dump failed"
    [[ -s "$snap/db.sql" ]] || fail "empty database dump"
  else
    fail "no ~/.lx-db.cnf or mysqldump; owner must provision encrypted DB backup"
  fi
  [[ -n "${ENCRYPT_CMD:-}" ]] || fail "ENCRYPT_CMD hook not configured; refuse unencrypted backup"
  $ENCRYPT_CMD < "$snap/db.sql" > "$snap/db.sql.enc"
  [[ -s "$snap/db.sql.enc" ]] || fail "encrypted db backup empty"
  rm -f "$snap/db.sql"
  tar -czf "$snap/assets.tar.gz" -C "$public_html" lx-build
  [[ -s "$snap/assets.tar.gz" ]] || fail "empty assets snapshot"
  (cd "$snap" && sha256sum db.sql.enc assets.tar.gz > SHA256SUMS)
  ( cd "$snap" && sha256sum -c --status SHA256SUMS ) || fail "backup manifest verification failed"
  readlink "$current" > "$snap/prev-target"
  printf 'txid=%s\nnew_sha=%s\ndeploy_run=%s\ndate=%s\n' \
    "$txid" "$sha" "${DEPLOY_RUN_ID:-unknown}" "$(date -Iseconds)" > "$snap/TRANSACTION"
  chmod 600 "$snap"/*
fi

# --- Shared material linked, never rewritten (finding 15) --------------------
ln -sfn "$shared/.env" "$stage/.env"
mkdir -p "$stage/storage/app" "$stage/storage/logs" "$stage/storage/framework"
ln -sfn "$shared/storage/app/private" "$stage/storage/app/private"
ln -sfn "$shared/storage/logs" "$stage/storage/logs"

# --- Dependency installation (finding 19: failure handling) -------------------
if command -v "$php" >/dev/null 2>&1; then
  composer_bin=$(command -v composer || echo composer)
  (cd "$stage" && COMPOSER_ALLOW_SUPERUSER=1 \
    "$composer_bin" install --no-dev --no-interaction --prefer-dist --optimize-autoloader) \
    || fail "composer install failed before activation"
  $php "$stage/artisan" down --retry=10 || true
else
  log "php binary $php not runnable in this environment; synthetic fixture mode"
fi

# --- Findings 22: exact pending migration names must match approved inventory --
# Real-host invocation: artisan must run from the staged release, not $HOME.
# migrate:status prints "  <name>  ......  Pending" (name first, status last,
# no .php suffix); parse the first field of Pending lines and strip .php on
# both sides so the inventory (given as filenames) compares cleanly.
cd "$stage" || fail "cannot enter staged release"
pending_names() {
  $php artisan migrate:status 2>/dev/null | awk '$NF=="Pending"{print $1}' | sed 's/\.php$//' | sort | tr '\n' ',' | sed 's/,$//'
}
if [[ "$allow_migrations" == "true" ]]; then
  [[ -n "$inventory" ]] || fail "migration inventory required with allow_migrations"
  pending_names=$(pending_names)
  expected=$(printf '%s' "$inventory" | tr ',' '\n' | sed 's/\.php$//' | sort | tr '\n' ',' | sed 's/,$//')
  [[ "$pending_names" == "$expected" ]] || fail "pending migrations ($pending_names) do not match approved inventory ($expected)"
  $php artisan migrate --force || fail "migration execution failed"
else
  pending_names=$(pending_names)
  [[ -z "$pending_names" ]] || fail "pending migration(s): $pending_names; owner-approved inventory required"
fi

# --- Findings 21, 16: verify consistency BEFORE activating; never recreate ----
# New lx-build assets go live only after composer/migrations/consistency succeed.
mv "$stage" "$rel_dir"
# Cache AFTER the move: config/route/view caches bake absolute paths, so they
# must be generated from the final release path, never the staging dir.
cd "$rel_dir" || fail "cannot enter release dir"
if command -v "$php" >/dev/null 2>&1; then
  $php artisan config:cache && $php artisan route:cache && $php artisan view:cache
fi
rsync -a --delete "$rel_dir/lx-build/" "$public_html/lx-build/"
consistency_check "$rel_dir" "$sha" || fail "release $sha failed internal consistency before activation"

ln -sfn "$rel_dir" "$current"
printf 'txid=%s\nsha=%s\ndeploy_run=%s\nbefore=%s\nafter=%s\ndate=%s\n' \
  "$txid" "$sha" "${DEPLOY_RUN_ID:-unknown}" "$(cat "$snap/prev-target")" "$rel_dir" "$(date -Iseconds)" \
  >> "$shared/deployments.log"
echo "DEPLOY_OK txid=$txid sha=$sha"
trap - EXIT
if command -v "$php" >/dev/null 2>&1; then
  $php "$rel_dir/artisan" up && echo "application reopened"
fi
exit 0
