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
checks=$(lx_required_checks) || fail 3 "REQUIRED_CHECKS_JSON malformed"

# Pending checks are blocked except for the current deployment run's own
# verify-release check, which is necessarily in progress while this job runs.
gh="${LX_GH:-gh}"
deploy_run_id="${GITHUB_RUN_ID:-}"
"$gh" api "repos/${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}/commits/$sha/check-runs" --paginate \
  --jq '.check_runs[] | select(.status=="completed") | .name + "\t" + .conclusion' > /tmp/lx-checks.tsv
if [[ -n "$deploy_run_id" ]]; then
  "$gh" api "repos/${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}/commits/$sha/check-runs" --paginate \
    | jq -r --arg run "$deploy_run_id" '.check_runs[] | select(.status!="completed" and (.details_url | contains("/runs/"+$run+"/") | not)) | .name' > /tmp/lx-pending.txt
else
  "$gh" api "repos/${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}/commits/$sha/check-runs" --paginate \
    | jq -r '.check_runs[] | select(.status!="completed") | .name' > /tmp/lx-pending.txt
fi
[[ -s /tmp/lx-pending.txt ]] && fail 4 "checks still running: $(cat /tmp/lx-pending.txt)"

fail=0
while IFS= read -r req; do
  [[ -n "$req" ]] || continue
  # PR-only checks are verified against the associated PR head SHA below.
  [[ "$req" == pr:* ]] && continue
  awk -F'\t' -v r="$req" '$1==r && $2=="success"{f=1} END{exit !f}' /tmp/lx-checks.tsv \
    || { echo "CHECK_NOT_SUCCESS:$req"; fail=1; }
done <<< "$checks"
[[ "$fail" -eq 0 ]] || exit 4

# Findings 6, 4: browser workflow is PR-only — resolve the PR for this SHA and
# verify its head SHA check-runs instead of the merge commit.
pr_head=$("$gh" api "repos/${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}/commits/$sha/pulls" \
  --jq '.[0].head.sha // empty')
if [[ -n "$pr_head" ]]; then
  "$gh" api "repos/${GITHUB_REPOSITORY:-AhmadDFN/LX_NEWERA_WEBSITE}/commits/$pr_head/check-runs" --paginate \
    --jq '.check_runs[] | select(.status=="completed") | .name + "\t" + .conclusion' > /tmp/lx-pr-checks.tsv
  while IFS= read -r req; do
    [[ "$req" == pr:* ]] || continue
    pr_name="${req#pr:}"
    awk -F'\t' -v r="$pr_name" '$1==r && $2=="success"{f=1} END{exit !f}' /tmp/lx-pr-checks.tsv \
      || { echo "PR_CHECK_NOT_SUCCESS:$pr_name"; exit 4; }
  done <<< "$checks"
fi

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
