#!/usr/bin/env python3
"""Validate multi-page and empty report PDFs using synthetic records and Poppler."""

import argparse
from collections import Counter
from pathlib import Path
import re
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[1]
REPORTS = {
    "students": 6,
    "courses": 3,
    "tasks": 2,
}


def extract(executable, path):
    result = subprocess.run(
        [executable, "-raw", "-enc", "UTF-8", str(path), "-"],
        check=True, capture_output=True, text=True, encoding="utf-8",
    )
    return result.stdout


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", default="php")
    parser.add_argument("--pdftotext", default="pdftotext")
    args = parser.parse_args()
    expected = Counter(f"ROW-{i}" for i in range(1, 66))
    passed = True
    with tempfile.TemporaryDirectory(prefix="bluelearn-c111-pdf-") as temp:
        subprocess.run(
            [args.php, str(ROOT / "tests/c1_11_pdf_fixtures.php"), temp],
            cwd=ROOT, check=True,
        )
        for report, fields in REPORTS.items():
            full = extract(args.pdftotext, Path(temp) / f"{report}-full.pdf")
            empty = extract(args.pdftotext, Path(temp) / f"{report}-empty.pdf")
            checks = {
                "title and blank report": all(
                    report.title() + " Report" in text for text in (full, empty)
                ) and not re.search(r"\bROW-\d+\b", empty),
                "all 65 rows exactly once": Counter(re.findall(r"\bROW-\d+\b", full)) == expected,
                "accented names preserved": len(re.findall(r"José\s+Peña", full)) == 65,
                "escaped markup preserved as literal text": full.count("<detail>") == fields * 65
                    and full.count("Sample &") == fields * 65,
                "more than one page": len([page for page in full.split("\f") if page.strip()]) > 1,
            }
            for label, ok in checks.items():
                print(f"{'PASS' if ok else 'FAIL'}: {report} - {label}")
                passed &= ok
    return 0 if passed else 1


if __name__ == "__main__":
    raise SystemExit(main())
