#!/usr/bin/env bash
# bootstrap_release_layout.sh — ONE-TIME owner-approved migration to the
# release-directory architecture (finding 14). Not invoked by the pipeline.
# Converts an existing physical ~/lx-app-current (full Laravel app) into
#   ~/lx-app-current -> ~/lx-app-releases/<current-sha>
#   ~/lx-shared/{.env,storage/...}
# Usage: bootstrap_release_layout.sh [base-dir=$HOME]
set -euo pipefail
base="${1:-$HOME}"
cur="$base/lx-app-current"
releases="$base/lx-app-releases"
shared="$base/lx-shared"

[[ -d "$cur" && ! -L "$cur" ]] || { echo "bootstrap not applicable (already a symlink?)"; exit 1; }
[[ -f "$cur/artisan" ]] || { echo "no artisan in current dir"; exit 1; }

sha=$(git -C "$cur" rev-parse HEAD)
mkdir -p "$releases" "$shared"
mv "$cur" "$releases/$sha"

# Shared material: .env + persistent storage moved OUT of any release.
mv "$releases/$sha/.env" "$shared/.env"
chmod 600 "$shared/.env"
mkdir -p "$shared/storage/app/private" "$shared/storage/logs"
if [[ -d "$releases/$sha/storage/app/private" ]]; then
  cp -a "$releases/$sha/storage/app/private/." "$shared/storage/app/private/"
  rm -rf "$releases/$sha/storage/app/private"
fi
if [[ -d "$releases/$sha/storage/logs" ]]; then
  cp -a "$releases/$sha/storage/logs/." "$shared/storage/logs/"
  rm -rf "$releases/$sha/storage/logs"
fi
ln -sfn "$shared/.env" "$releases/$sha/.env"
mkdir -p "$releases/$sha/storage/app"
ln -sfn "$shared/storage/app/private" "$releases/$sha/storage/app/private"
ln -sfn "$shared/storage/logs" "$releases/$sha/storage/logs"

ln -sfn "$releases/$sha" "$cur"
printf 'sha=%s\ndate=%s\n' "$sha" "$(date -Iseconds)" > "$shared/BOOTSTRAP_INFO"
echo "BOOTSTRAP_OK sha=$sha"
