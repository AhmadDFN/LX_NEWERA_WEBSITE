"""Dependency-free checks of the static LX Shield policy, not live access control."""
from pathlib import Path
import unittest
from urllib.robotparser import RobotFileParser

ROOT = Path(__file__).resolve().parents[1]
SITE = "https://luxuryelite.web.id"
BLOCKED = ("GPTBot", "ClaudeBot", "Google-Extended", "CCBot")
ALLOWED = ("Googlebot", "Bingbot", "OAI-SearchBot", "ChatGPT-User",
           "Claude-SearchBot", "Claude-User", "LX-QA", "Mozilla")


class ShieldPolicyTests(unittest.TestCase):
    def setUp(self):
        self.robots = (ROOT / "public/robots.txt").read_text(encoding="utf-8")
        self.policy = (ROOT / "public/ai-policy.txt").read_text(encoding="utf-8")
        self.parser = RobotFileParser()
        self.parser.parse(self.robots.splitlines())

    def test_training_opt_out(self):
        for agent in BLOCKED:
            for path in ("/", "/roster", "/ai-policy.txt", "/lx-build/assets/app.js"):
                with self.subTest(agent=agent, path=path):
                    self.assertFalse(self.parser.can_fetch(agent, SITE + path))

    def test_search_and_qa_preferences_unchanged(self):
        for agent in ALLOWED:
            for path in ("/", "/roster", "/login", "/calendar"):
                with self.subTest(agent=agent, path=path):
                    self.assertTrue(self.parser.can_fetch(agent, SITE + path))

    def test_only_expected_groups(self):
        groups = [line.split(":", 1)[1].strip() for line in self.robots.splitlines()
                  if line.startswith("User-agent:")]
        self.assertCountEqual(groups, ("*", *BLOCKED))

    def test_policy_preserves_authorized_qa_and_licenses(self):
        self.assertIn("Authorized LX developers", self.policy)
        self.assertIn("normal authentication and authorization", self.policy)
        self.assertIn("respective licenses", self.policy)
        self.assertIn("lawful exceptions", self.policy)
        self.assertIn("not an access control mechanism", self.policy)

    def test_public_policy_has_no_credential_instructions(self):
        self.assertIn(SITE + "/ai-policy.txt", self.robots)
        self.assertIn(SITE + "/robots.txt", self.policy)
        for marker in ("CF-Access-Client-Secret", "Bearer ", "BEGIN PRIVATE KEY",
                       "bypass_token", "master_password"):
            self.assertNotIn(marker, self.policy + self.robots)


if __name__ == "__main__":
    unittest.main(verbosity=2)
