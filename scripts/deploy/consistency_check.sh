#!/usr/bin/env bash
# consistency_check.sh — internal consistency of a release before activation (finding 21).
# Usage: source consistency_check.sh; consistency_check <release-dir> <expected-sha>
set -euo pipefail

consistency_check() {
  local rel="$1" sha="$2"
  [[ -d "$rel" ]] || { echo "MISSING:$rel"; return 1; }
  grep -qx "sha=$sha" "$rel/RELEASE_INFO" || { echo "RELEASE_INFO_MISMATCH"; return 1; }
  grep -q "$sha" "$rel/lx-build/release.json" || { echo "ASSET_REVISION_MISMATCH"; return 1; }
  [[ -f "$rel/vendor/autoload.php" ]] || { echo "VENDOR_MISSING"; return 1; }
  [[ -e "$rel/artisan" ]] || { echo "ARTISAN_MISSING"; return 1; }
  [[ -L "$rel/.env" || -f "$rel/.env" ]] || { echo "ENV_LINK_MISSING"; return 1; }
  [[ -L "$rel/storage/app/private" || -d "$rel/storage/app/private" ]] || { echo "PRIVATE_STORAGE_MISSING"; return 1; }
  return 0
}
