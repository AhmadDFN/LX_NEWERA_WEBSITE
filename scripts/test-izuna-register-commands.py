import contextlib
import importlib.util
import io
import pathlib
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location("register_commands", pathlib.Path(__file__).with_name("izuna-register-commands.py"))
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
APP = "111111111111111111"
GUILD = "222222222222222222"
BASE = f"/api/v10/applications/{APP}/guilds/{GUILD}/commands"


class Fake:
    def __init__(self, commands=(), identity=APP, guild=GUILD):
        self.commands = list(commands)
        self.identity = identity
        self.guild = guild
        self.calls = []

    def __call__(self, method, path, payload=None):
        self.calls.append((method, path))
        if path == "/api/v10/users/@me":
            return {"id": self.identity, "bot": True}
        if path == f"/api/v10/guilds/{GUILD}":
            return {"id": self.guild}
        if path != BASE:
            raise AssertionError("unexpected target")
        if method == "GET":
            return self.commands[:]
        assert method == "POST"
        result = dict(payload, application_id=APP, guild_id=GUILD)
        self.commands.append(result)
        return result


class RegistrationTests(unittest.TestCase):
    def register(self, fake, confirm=True):
        with contextlib.redirect_stdout(io.StringIO()):
            module.register(fake, APP, GUILD, lambda: confirm)

    def test_manifest(self):
        self.assertEqual({item["name"] for item in module.manifest()}, {"help", "calendar", "schedule", "today", "scrim", "nextscrim"})

    def test_default_no_network_or_token(self):
        with patch.object(module, "request", side_effect=AssertionError), patch.object(module.getpass, "getpass", side_effect=AssertionError), patch.object(module.sys, "argv", ["register", "--application-id", APP, "--guild-id", GUILD]), contextlib.redirect_stdout(io.StringIO()):
            self.assertEqual(module.main(), 0)

    def test_wrong_identity_no_write(self):
        fake = Fake(identity=GUILD)
        with self.assertRaises(RuntimeError):
            self.register(fake)
        self.assertEqual(fake.calls, [("GET", "/api/v10/users/@me")])

    def test_wrong_guild_no_write(self):
        fake = Fake(guild=APP)
        with self.assertRaises(RuntimeError):
            self.register(fake)
        self.assertFalse(any(method == "POST" for method, _ in fake.calls))

    def test_existing_restriction_not_overwritten(self):
        fake = Fake([dict(module.manifest()[0], default_member_permissions="16")])
        with self.assertRaises(RuntimeError):
            self.register(fake)
        self.assertFalse(any(method == "POST" for method, _ in fake.calls))

    def test_cancel_no_write(self):
        fake = Fake()
        self.register(fake, confirm=False)
        self.assertFalse(any(method == "POST" for method, _ in fake.calls))

    def test_missing_only_and_idempotent(self):
        unrelated = {"type": 1, "name": "other", "description": "Other"}
        fake = Fake([unrelated, module.manifest()[0]])
        self.register(fake)
        self.assertEqual(sum(method == "POST" for method, _ in fake.calls), 5)
        self.assertIn(unrelated, fake.commands)
        self.register(fake)
        self.assertEqual(sum(method == "POST" for method, _ in fake.calls), 5)

    def test_invalid_id_rejected(self):
        with self.assertRaises(module.argparse.ArgumentTypeError):
            module.snowflake("bad")


if __name__ == "__main__":
    unittest.main()
