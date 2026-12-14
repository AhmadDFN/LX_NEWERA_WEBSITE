#!/usr/bin/env bash
# validate-deploy-design.sh — static guardrails for the inactive LX deploy draft.
# Run locally from repo root: bash docs/01-phases/workflows/validate-deploy-design.sh
set -u
F="docs/01-phases/workflows/deploy-production.draft.yml"
rc=0
pass() { echo "[PASS] $1"; }
fail() { echo "[FAIL] $1"; rc=1; }

test -f "$F" || { echo "missing $F"; exit 2; }

# 1. YAML parse
if python3 -c 'import yaml,sys; yaml.safe_load(open("'"$F"'"))' 2>/dev/null; then
  pass "YAML parses cleanly"
else
  if ! python3 -c 'import yaml' 2>/dev/null; then
    pip install --quiet pyyaml >/dev/null 2>&1 || true
    if python3 -c 'import yaml,sys; yaml.safe_load(open("'"$F"'"))' 2>/dev/null; then
      pass "YAML parses cleanly"
    else
      fail "YAML parse error or pyyaml unavailable"
    fi
  else
    fail "YAML parse error"
  fi
fi

# 2. Forbidden destructive migrations (search code only; strip comment lines)
CODE=$(grep -v '^\s*#' "$F")
for pat in 'migrate:fresh' 'db:wipe' 'migrate:rollback' 'migrate:reset'; do
  if grep -q "$pat" <<<"$CODE"; then fail "forbidden pattern present: $pat"; else pass "no $pat"; fi
done

# 3. SSH host-key verification pinned (no accept-new, no auto-add, no disable)
if grep -q 'accept-new' <<<"$CODE"; then fail "uses accept-new host-key verification"; else pass "no accept-new"; fi
if grep -q 'StrictHostKeyChecking=no' <<<"$CODE"; then fail "StrictHostKeyChecking disabled"; else pass "no StrictHostKeyChecking=no"; fi
if grep -q 'StrictHostKeyChecking=yes' "$F"; then pass "StrictHostKeyChecking=yes declared"; else fail "missing StrictHostKeyChecking=yes"; fi
if grep -q 'known_hosts' "$F"; then pass "pinned known_hosts used"; else fail "no known_hosts usage"; fi

# 4. Shell-injection guard: no direct ${{ inputs.* }} interpolation inside run: blocks.
# Heuristic: ensure inputs.* are only referenced via env: assignments.
if grep -nE '\$\{\{\s*inputs\.' "$F" | grep -vE 'env:' | grep -q 'run:' ; then
  fail "direct inputs interpolation in run block detected"
else
  pass "workflow inputs routed through env (no direct run interpolation)"
fi

# 5. Job dependencies (deploy needs rollback-snapshot; smoke needs deploy + verify-release)
python3 - "$F" <<'PY'
import sys, yaml
d = yaml.safe_load(open(sys.argv[1]))
jobs = d['jobs']
errs = []
if 'rollback-snapshot' not in jobs.get('deploy', {}).get('needs', []):
    errs.append("deploy must need rollback-snapshot")
if 'verify-release' not in jobs.get('deploy', {}).get('needs', []):
    errs.append("deploy must need verify-release")
if 'deploy' not in jobs.get('smoke', {}).get('needs', []):
    errs.append("smoke must need deploy")
if 'verify-release' not in jobs.get('smoke', {}).get('needs', []):
    errs.append("smoke must need verify-release")
if errs:
    print("[FAIL] " + "; ".join(errs)); sys.exit(1)
print("[PASS] job dependencies correct")
PY
[ $? -eq 0 ] || rc=1

# 6. Required checks list includes the seven current CI jobs + audit
for req in 'ci (8.3)' 'ci (8.4)' 'ci (8.5)' 'hostinger-assets' 'mysql' 'quality' 'audit'; do
  if grep -q "$req" "$F"; then pass "required check listed: $req"; else fail "missing required check: $req"; fi
done

# 7. CI conclusion gate: completed runs filtered + conclusion=="success" asserted
if grep -q 'select(.status=="completed")' "$F" && grep -q '\$2=="success"' "$F"; then
  pass "CI gate filters completed runs and conclusion==success"
else
  fail "missing conclusion==success gate"
fi

# 8. Dry-run must be genuinely read-only (no host writes)
if grep -nE 'mkdir|touch|rm |cp ' "$F" | grep -q 'REMOTE'; then
  # only flag write ops inside the dry-run probe job's REMOTE heredoc
  python3 - "$F" <<'PY'
import sys, yaml
d = yaml.safe_load(open(sys.argv[1]))
job = d['jobs'].get('dry-run-probe', {})
steps = job.get('steps', [])
text = "\n".join(str(s.get('run', '')) for s in steps)
bad = [w for w in ('mkdir', 'touch', 'rm ', 'cp ', 'mv ') if w in text]
if bad:
    print("[FAIL] dry-run probe contains write ops:", bad); sys.exit(1)
print("[PASS] dry-run probe is read-only")
PY
  [ $? -eq 0 ] || rc=1
else
  pass "no host write ops detected in dry-run probe"
fi

# 9. Safeguard rollback job exists and re-points the symlink
if grep -q 'Safeguard — auto-rollback' "$F" && grep -q 'ln -sfn ~/lx-app-releases' "$F"; then
  pass "safeguard rollback job present"
else
  fail "missing safeguard rollback job"
fi

# 10. Migration forward-only + explicit approval
if grep -q 'allow_migrations' "$F"; then pass "allow_migrations gate present"; else fail "missing allow_migrations gate"; fi
if grep -q 'migrate --force' "$F"; then pass "forward-only migrate --force present"; else fail "missing migrate --force"; fi

# 11. Smoke test accepts 403 or 404 for private paths
if grep -q '403|404' "$F"; then pass "smoke accepts 403/404"; else fail "smoke only accepts 403"; fi

# 12. Package-based deploy (no git checkout --detach outside comments)
if grep -q 'checkout --detach' <<<"$CODE"; then fail "deploy still uses git checkout --detach"; else pass "package-based deploy (no git checkout)"; fi
if grep -q 'lx-app-releases' "$F"; then pass "immutable release dirs used"; else fail "no release dirs"; fi

# 13. Four-layers of SHA/checksum distinction documented
for term in 'source-commit.txt' 'SOURCE_CHECKSUM' 'release.json' 'prev-revision.txt'; do
  if grep -q "$term" "$F"; then pass "layer present: $term"; else fail "missing layer: $term"; fi
done

echo
if [ "$rc" -eq 0 ]; then echo "=== ALL CHECKS PASS ==="; else echo "=== FAILURES PRESENT ==="; fi
exit "$rc"
