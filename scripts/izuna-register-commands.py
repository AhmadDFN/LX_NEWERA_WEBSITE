"""Guild-only iZuna registration. Offline by default; run apply only during approved activation."""
import argparse
import getpass
import http.client
import json
import re
import sys
import warnings

COMMANDS = (
    ("help", "Panduan penggunaan iZuna LX"),
    ("calendar", "Buka kalender Luxury Elite"),
    ("schedule", "Lihat agenda yang dipublikasikan untuk channel ini"),
    ("today", "Lihat agenda hari ini dalam WIB"),
    ("scrim", "Lihat jadwal scrim untuk divisi channel ini"),
    ("nextscrim", "Lihat scrim berikutnya untuk divisi channel ini"),
)


def snowflake(value):
    if not re.fullmatch(r"[0-9]{17,20}", value):
        raise argparse.ArgumentTypeError("Discord ID must be 17–20 digits")
    return value


def manifest():
    return [{"type": 1, "name": name, "description": description} for name, description in COMMANDS]


def request(token, method, path, payload=None):
    if method not in ("GET", "POST") or not path.startswith("/api/v10/"):
        raise RuntimeError("Unexpected API operation")
    connection = http.client.HTTPSConnection("discord.com", timeout=12)
    try:
        connection.request(
            method, path,
            body=None if payload is None else json.dumps(payload).encode("utf-8"),
            headers={"Authorization": "Bot " + token, "Content-Type": "application/json",
                     "User-Agent": "LX-iZuna-Registration/1.0"},
        )
        response = connection.getresponse()
        if not 200 <= response.status < 300:
            raise RuntimeError(f"Discord returned HTTP {response.status}; stopped")
        raw = response.read(1024 * 1024 + 1)
        if len(raw) > 1024 * 1024:
            raise RuntimeError("Unexpected response size")
        return json.loads(raw)
    finally:
        connection.close()


def matches(existing, desired):
    return (
        existing.get("type") == 1
        and existing.get("name") == desired["name"]
        and existing.get("description") == desired["description"]
        and not existing.get("options")
        and existing.get("default_member_permissions") is None
        and not existing.get("nsfw")
        and not existing.get("name_localizations")
        and not existing.get("description_localizations")
    )


def plan(existing):
    if not isinstance(existing, list):
        raise RuntimeError("Unexpected command list")
    result = []
    for desired in manifest():
        same = [item for item in existing
                if item.get("type") == 1 and item.get("name") == desired["name"]]
        if len(same) > 1:
            raise RuntimeError("Ambiguous existing command")
        if not same:
            result.append(desired)
        elif not matches(same[0], desired):
            # Do not overwrite a manually restricted or otherwise different command.
            raise RuntimeError("Existing command differs: /" + desired["name"] + "; review manually")
    return result


def register(api, application, guild, confirm):
    me = api("GET", "/api/v10/users/@me")
    if me.get("id") != application or me.get("bot") is not True:
        raise RuntimeError("Bot identity mismatch")
    server = api("GET", f"/api/v10/guilds/{guild}")
    if server.get("id") != guild:
        raise RuntimeError("Guild identity mismatch")
    base = f"/api/v10/applications/{application}/guilds/{guild}/commands"
    pending = plan(api("GET", base))
    if not pending:
        print("All six commands already match; no writes.")
        return
    print("Create missing guild commands only: " + ", ".join("/" + p["name"] for p in pending))
    if not confirm():
        print("Cancelled; no writes.")
        return
    for desired in pending:
        # POST is guild-scoped name/type upsert. Do not retry an uncertain response.
        created = api("POST", base, desired)
        if (created.get("application_id") != application
                or created.get("guild_id") != guild or not matches(created, desired)):
            raise RuntimeError("Unexpected creation response; stop and reconcile with GET")
        print("Verified /" + desired["name"])
    if plan(api("GET", base)):
        raise RuntimeError("Final command list incomplete")
    print("Registration verified; endpoint/authorization/activation are separate gates.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--application-id", required=True, type=snowflake)
    parser.add_argument("--guild-id", required=True, type=snowflake)
    parser.add_argument("--apply", action="store_true", help="Only after separate activation GO")
    args = parser.parse_args()
    if not args.apply:
        print(json.dumps({"mode": "offline", "application_id": args.application_id,
                          "guild_id": args.guild_id, "commands": manifest()}, indent=2, ensure_ascii=True))
        return 0
    if not sys.stdin.isatty() or not sys.stderr.isatty():
        print("Apply requires an interactive owner terminal.", file=sys.stderr)
        return 1
    print("Only run after iZuna activation approval. Target application/guild:",
          args.application_id, args.guild_id)
    if input("Type ACTIVATE to allow read-only identity preflight: ") != "ACTIVATE":
        return 1
    try:
        with warnings.catch_warnings():
            warnings.simplefilter("error", getpass.GetPassWarning)
            token = getpass.getpass("iZuna bot token (hidden): ")
        if not token or any(c.isspace() for c in token):
            raise RuntimeError("Invalid token input")
        register(lambda method, path, payload=None: request(token, method, path, payload),
                 args.application_id, args.guild_id,
                 lambda: input("Type REGISTER to create the listed commands: ") == "REGISTER")
    except RuntimeError as exc:
        # All explicit errors are sanitized; never print transport bodies or credentials.
        print(str(exc), file=sys.stderr)
        return 1
    except Exception:
        print("Registration stopped; inspect command list before retrying.", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
