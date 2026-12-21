from __future__ import annotations

import json
import sys
from pathlib import Path


def errors(checks: list[dict], required: list[str], run_id: str) -> list[str]:
    pending = []
    for item in checks:
        details = item.get("details_url") or ""
        own_verifier = (
            bool(run_id)
            and item.get("status") != "completed"
            and item.get("name") == "verify-release"
            and f"/runs/{run_id}/" in details
        )
        if item.get("status") != "completed" and not own_verifier:
            pending.append(f"PENDING:{item.get('name', '<unnamed>')}")

    failures = []
    for name in required:
        records = [item for item in checks if item.get("name") == name]
        if not records:
            failures.append(f"MISSING:{name}")
            continue
        latest = max(records, key=lambda item: int(item.get("id", 0)))
        if latest.get("status") != "completed" or latest.get("conclusion") != "success":
            failures.append(f"NOT_SUCCESS:{name}")
    return pending + failures


def main() -> int:
    if len(sys.argv) != 4:
        print("usage: check_gate.py CHECK_RUNS_NDJSON REQUIRED_JSON RUN_ID", file=sys.stderr)
        return 2
    checks = [json.loads(line) for line in Path(sys.argv[1]).read_text(encoding="utf-8").splitlines() if line]
    required = json.loads(sys.argv[2])
    if not isinstance(checks, list) or not isinstance(required, list):
        print("check runs and required checks must be JSON arrays", file=sys.stderr)
        return 2
    problems = errors(checks, required, sys.argv[3])
    for problem in problems:
        print(problem)
    return 4 if problems else 0


if __name__ == "__main__":
    raise SystemExit(main())
