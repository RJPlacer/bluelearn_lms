#!/usr/bin/env python3
"""C1.11 regression, artifact hygiene and optional local acceptance checks."""

import argparse
from concurrent.futures import ThreadPoolExecutor
import io
from pathlib import Path
import re
import subprocess
import sys
from urllib.error import HTTPError
from urllib.parse import urlsplit
from urllib.request import HTTPRedirectHandler, ProxyHandler, build_opener


ROOT = Path(__file__).resolve().parents[1]
SECRET_PATTERNS = {
    "private key material": rb"-----BEGIN (?:[A-Z0-9]+ )*PRIVATE KEY-----",
    "cloud access token": rb"\b(?:AKIA|ASIA)[A-Z0-9]{16}\b",
    "GitHub access token": rb"\b(?:gh[pousr]_[a-zA-Z0-9]{30,255}|github_pat_[a-zA-Z0-9_]{30,255})\b",
    "database URL with a password": rb"\b(?:mysql|mariadb|postgresql)://[^\s:/]+:[^\s/@]+@[^\s/]+",
    "literal mail password": rb"[\x22\x27]BLUELEARN_SMTP_PASSWORD[\x22\x27]\s*=>\s*[\x22\x27](?!(?:replace_me|replace-me)[\x22\x27])[^\r\n\x22\x27]+",
}


def git(*args, data=None):
    return subprocess.run(["git", *args], cwd=ROOT, input=data, capture_output=True, check=True).stdout


def forbidden(path):
    filename = path.name.lower()
    return (filename in {"tatus", "verify_admin", "local.php"}
            or filename.startswith((".env", "bluelearn_phase_", "bluelearn_admin_password_reset"))
            and filename != ".env.example"
            or path.suffix.lower() in {".pyc", ".pyo", ".pem", ".key", ".p12", ".pfx", ".sqlite", ".db"}
            or any(part in {"__pycache__", "graphify-out", ".taste-skill", "dependencies",
                            "vendor", "TCPDF", "PHPMailer", "backups"} for part in path.parts)
            or path.as_posix().startswith(("storage/private/", "error_logs/", "reports/"))
            or path.parts[0] == "uploads" and path.as_posix() != "uploads/branding/.htaccess"
            or path.suffix.lower() == ".sql" and path.as_posix() != "config/database/schema.sql"
            and path.parts[:-1] != ("config", "database", "migrations"))


def scan_content(path, content):
    if b"\0" in content:
        return []
    return [f"{path}: {label}" for label, pattern in SECRET_PATTERNS.items() if re.search(pattern, content)]


def hygiene():
    paths = git("ls-files", "-z", "--cached", "--others", "--exclude-standard").decode("utf-8").split("\0")
    failures = []
    present = []
    for name in sorted(set(filter(None, paths))):
        path = Path(name)
        if not (ROOT/path).is_file():
            continue
        present.append(path)
        if forbidden(path):
            failures.append(f"{name}: generated or private path")
            continue
        failures.extend(scan_content(name, (ROOT/path).read_bytes()))
    return present, failures


def history_findings():
    # Review each distinct blob reachable from local refs. Only report paths and match categories.
    tree = git("rev-list", "--objects", "--all").splitlines()
    objects = {}
    for entry in tree:
        oid, _, name = entry.partition(b" ")
        path = Path(name.decode("utf-8", errors="replace"))
        if name and (path.suffix.lower() in {".php", ".sql", ".json", ".yaml", ".yml", ".ini",
                                                ".py", ".js", ".txt", ".md", ".key", ".pem"}
                     or path.name.startswith(".env")):
            if not path.parts or path.parts[0] in {"vendor", "PHPMailer", "TCPDF"}:
                continue
            objects[oid] = path
    if not objects:
        return []

    output = io.BytesIO(git("cat-file", "--batch", data=b"\n".join(objects) + b"\n"))
    findings = set()
    for oid, path in objects.items():
        header = output.readline().split()
        if len(header) != 3 or header[0] != oid:
            raise RuntimeError("Git history scan could not read an object.")
        content = output.read(int(header[2]))
        output.read(1)
        if header[1] == b"blob":
            findings.update(scan_content(path.as_posix(), content))
            if path.name == "local.php" or path.as_posix() == "config/database/lmsdb.sql":
                findings.add(f"{path.as_posix()}: private configuration or database export")
    print(f"History: {len(objects)} distinct scoped objects checked. Values omitted.")
    return sorted(findings)


def lint(php, paths):
    def check(path):
        result = subprocess.run([php, "-l", str(path)], cwd=ROOT, capture_output=True)
        return (str(path), result.stderr.decode(errors="replace").strip()) if result.returncode else None

    files = [path for path in paths if path.suffix.lower() == ".php"]
    with ThreadPoolExecutor(max_workers=6) as pool:
        failures = [error for error in pool.map(check, files) if error]
    for path, error in failures:
        print("FAIL:", path, error)
    print(f"PHP lint: {len(files) - len(failures)}/{len(files)} files passed.")
    return not failures


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def guards(base):
    opener = build_opener(ProxyHandler({}), NoRedirect())
    endpoints = (
        "composer.json", "composer.lock", "dependencies/autoload.php", "vendor/autoload.php",
        "TCPDF/examples/index.php", "PHPMailer/PHPMailer/get_oauth_token.php",
        "docs/C1_11_SYSTEM_AUDIT.md", "src/pages/mailer.php", "src/pages/get_normalmode_colors.php",
    )
    valid = True
    for endpoint in endpoints:
        try:
            with opener.open(base.rstrip("/") + "/" + endpoint, timeout=5) as response:
                code = response.status
        except HTTPError as error:
            code = error.code
            error.close()
        except OSError:
            code = None
        print(f"{'PASS' if code == 403 else 'FAIL'}: {endpoint} returned {code}")
        valid &= code == 403
    return valid


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", default="php")
    parser.add_argument("--history", action="store_true", help="Scan reachable local application history")
    parser.add_argument("--live", action="store_true", help="Run loopback HTTP and read-only configured DB diagnostics")
    parser.add_argument("--base", default="http://127.0.0.1/bluelearnlms")
    args = parser.parse_args()
    base = urlsplit(args.base)
    if args.live and (base.scheme not in {"http", "https"} or base.hostname not in {"localhost", "127.0.0.1", "::1"}
                      or base.username or base.password or base.query or base.fragment):
        parser.error("--base must be a loopback HTTP(S) URL without credentials")

    paths, findings = hygiene()
    if args.history:
        findings.extend(history_findings())
    for finding in findings:
        print("FAIL:", finding)
    print(f"Repository hygiene: {len(findings)} findings.")
    passed = not findings
    passed &= lint(args.php, paths)

    def run(command):
        return subprocess.run(command, cwd=ROOT).returncode == 0

    passed &= run([args.php, "tests/c1_11_contracts.php"])
    passed &= run([sys.executable, "-B", "scripts/check_b8.py"])
    c1 = [sys.executable, "-B", "scripts/check_c1_10.py", "--php", args.php]
    if args.live:
        c1 += ["--live", "--base", args.base]
        passed &= guards(args.base)
        passed &= run([args.php, "scripts/check_c1_11_database.php"])
    passed &= run(c1)
    print("C1.11 checks " + ("passed." if passed else "found failures."))
    return not passed


if __name__ == "__main__":
    sys.exit(main())
