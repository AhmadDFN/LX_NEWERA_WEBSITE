import importlib.util
import pathlib
import unittest

path = pathlib.Path(__file__).resolve().parents[1] / "check_gate.py"
spec = importlib.util.spec_from_file_location("check_gate", path)
assert spec and spec.loader

gate = importlib.util.module_from_spec(spec)
spec.loader.exec_module(gate)


def check(name="quality", status="completed", conclusion="success", run=1, id=1):
    return dict(name=name, status=status, conclusion=conclusion, id=id,
                details_url=f"https://github.com/org/repo/actions/runs/{run}/job/1")


class CheckGateTest(unittest.TestCase):
    def test_current_verifier_does_not_block(self):
        self.assertEqual(gate.errors([check(), check("verify-release", "in_progress", None, 99, 2)], ["quality"], "99"), [])

    def test_other_check_in_same_run_is_not_excluded(self):
        self.assertEqual(len(gate.errors([check("quality", "in_progress", None, 99)], ["quality"], "99")), 2)

    def test_other_run_pending_blocks(self):
        self.assertTrue(gate.errors([check(), check("verify-release", "in_progress", None, 98, 2)], ["quality"], "99"))

    def test_latest_failure_overrides_old_success(self):
        self.assertTrue(gate.errors([check(), check(conclusion="failure", id=2)], ["quality"], "99"))

    def test_missing_required_check_blocks(self):
        self.assertTrue(gate.errors([], ["audit"], "99"))

    def test_skipped_required_check_blocks(self):
        self.assertTrue(gate.errors([check(conclusion="skipped")], ["quality"], "99"))

    def test_missing_run_id_excludes_nothing(self):
        self.assertTrue(gate.errors([check("verify-release", "in_progress", None)], [], ""))


if __name__ == "__main__":
    unittest.main()
