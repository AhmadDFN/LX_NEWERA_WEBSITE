#!/usr/bin/env bash
# lib.sh — shared helpers for LX controlled deployment (V3)
# POSIX-friendly bash. Strict mode on by default for callers via `set -euo pipefail`.
set -euo pipefail

# --- Transaction IDs -------------------------------------------------------
# 32-hex transaction id, unique per deployment attempt.
lx_txid() { printf 'tx-%s-%s\n' "$(date -u +%Y%m%dT%H%M%SZ)" "$(head -c 8 /dev/urandom | od -An -tx1 | tr -d ' \n')"; }

# --- SHA validation --------------------------------------------------------
lx_validate_sha() {
  [[ "${1:-}" =~ ^[0-9a-f]{40}$ ]] || { echo "INVALID_SHA"; return 2; }
  printf '%s\n' "$1"
}

# --- SSH invocation (findings 1, 2) ---------------------------------------
# Usage: lx_ssh <remote-base> <command-string...>
# Env: LX_SSH_KEY, LX_KNOWN_HOSTS, LX_SSH_USER, LX_SSH_HOST, LX_SSH_PORT
lx_ssh_opts() {
  printf -- '-i\0%s\0-o\0IdentitiesOnly=yes\0-o\0BatchMode=yes\0-o\0StrictHostKeyChecking=yes\0-o\0UserKnownHostsFile=%s\0-p\0%s\0' \
    "$LX_SSH_KEY" "$LX_KNOWN_HOSTS" "$LX_SSH_PORT"
}

lx_ssh() {
  local cmd="$*"
  # shellcheck disable=SC2046
  ssh $(lx_ssh_opts) "${LX_SSH_USER}@${LX_SSH_HOST}" "$cmd"
}

# --- Checksum helpers -------------------------------------------------------
lx_sha256_file() { sha256sum "$1" | awk '{print $1}'; }

lx_verify_digest() {
  # $1 file, $2 expected hex digest
  local got
  got=$(lx_sha256_file "$1")
  [[ "$got" == "$2" ]] || { echo "DIGEST_MISMATCH $got != $2"; return 1; }
}

# --- Filesystem assertions --------------------------------------------------
lx_require() {
  for p in "$@"; do
    [[ -e "$p" ]] || { echo "MISSING:$p"; return 1; }
  done
}

lx_die() { echo "ERROR: $*" >&2; exit 1; }

# --- JSON parsing of REQUIRED_CHECKS (finding 3) ---------------------------
# Expects JSON array string in env LX_REQUIRED_CHECKS_JSON
lx_required_checks() {
  printf '%s\n' "${LX_REQUIRED_CHECKS_JSON:-[]}" | python3 -c '
import json,sys
try:
    data=json.load(sys.stdin)
except Exception:
    sys.exit(2)
for item in data:
    print(item)
'
}

# --- Consistency check (finding 21) ---------------------------------------
# $1 release dir, $2 expected sha
lx_release_consistent() {
  local rel="$1" sha="$2"
  [[ -d "$rel" ]] || return 1
  [[ -f "$rel/RELEASE_INFO" ]] || return 1
  grep -qx "sha=$sha" "$rel/RELEASE_INFO" || return 1
  [[ -f "$rel/lx-build/release.json" ]] || return 1
  grep -q "$sha" "$rel/lx-build/release.json" || return 1
  [[ -f "$rel/vendor/autoload.php" ]] || return 1
  [[ -x "$rel/artisan" ]] || [[ -f "$rel/artisan" ]] || return 1
  return 0
}

# --- Migration inventory compare (finding 22) ------------------------------
# $1 actual pending list (newline), $2 approved inventory (newline)
lx_migrations_approved() {
  local actual="$1" approved="$2"
  [[ "$(printf '%s\n' "$actual" | sort)" == "$(printf '%s\n' "$approved" | sort)" ]]
}