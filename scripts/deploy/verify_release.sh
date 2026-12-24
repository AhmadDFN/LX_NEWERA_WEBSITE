#!/usr/bin/env bash
# verify_release.sh — local-side release verification before any deployment.
# Env: LX_REQUIRED_CHECKS_JSON (JSON array of check names), LX_RELEASE_SHA,
#      LX_ARTIFACT_DIR (extracted lx-hostinger-frontend artifact), LX_GH (gh command)
# Exit codes: 2 invalid SHA, 3 non-main, 4 check pending/failing, 5 artifact digest,
#             6 marker mismatch, 7 no successful run.
set -euo pipefail
cd "$(dirname "$0")/../.."
source scripts/deploy/lib.sh

sha="${LX_RELEASE_SHA:?}"
sha=$(lx_validate_sha "$sha") || exit 2

fail() { echo "VERIFY_ERROR:$*"; exit "$1"; }

# Finding 3: parse JSON list, never fragile multiline strings.
lx_required_checks > /dev/null || fail 3 "REQUIRED_CHECKS_JSON malformed"

# Every check must finish successfully on the exact release SHA. The only
# exception is this run's own verify-release check, which cannot finish until
# the verification job completes.
gh="${LX_GH:-gh}"
deploy_run_id="${GITHUB_RUN_ID:-}"
repo="${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}"
"$gh" api "repos/$repo/commits/$sha/check-runs" --paginate --jq '.check_runs[] | @json' \
  > /tmp/lx-check-runs.ndjson
python3 scripts/deploy/check_gate.py /tmp/lx-check-runs.ndjson "$LX_REQUIRED_CHECKS_JSON" "$deploy_run_id" \
  || fail 4 "required checks are missing, pending, or unsuccessful"


# Findings 7, 8: separate deploy run id (this workflow) from source CI run id.
ci_run_id=$("$gh" run list -R "${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}" \
  --commit "$sha" --workflow tests.yml --status success --limit 1 \
  --json databaseId --jq '.[0].databaseId // empty')
[[ -n "$ci_run_id" ]] || fail 7 "no successful tests.yml run for $sha"

# Findings 9, 6: verify artifact digest + source build SHA before packaging.
[[ -d "${LX_ARTIFACT_DIR:-}" ]] || fail 5 "artifact dir missing"
cd "${LX_ARTIFACT_DIR}"
sha256sum -c --status SHA256SUMS || fail 5 "artifact checksum failed"
grep -qx "$sha" source-commit.txt || fail 6 "source build SHA mismatch"
tar -xzf lx-build.tar.gz
grep -q "$sha" lx-build/release.json || fail 6 "artifact revision mismatch"
printf 'SOURCE_CI_RUN_ID=%s\nRELEASE_SHA=%s\n' "$ci_run_id" "$sha" > verified_release.env
echo "VERIFY_OK sha=$sha ci_run=$ci_run_id"
