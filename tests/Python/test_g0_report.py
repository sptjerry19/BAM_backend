"""Exercise the report CLI with evidence owned by an isolated checkout."""

import json
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import unittest


REPORT_SCRIPT = Path(__file__).resolve().parents[2] / "scripts/g0/report.py"


class G0ReportTest(unittest.TestCase):
    def write_evidence(self, directory, label):
        directory.mkdir(parents=True)
        evidence = {
            "browser-smoke.json": {
                "summary": {"passed": 1, "failed": 0},
                "results": [{"label": label, "status": "pass"}],
                "startedAt": "2026-12-06T00:00:00Z",
                "finishedAt": "2026-12-06T00:00:01Z",
                "blockedExternalHosts": [],
            },
            "mysql-smoke.json": {"migrations": 7},
            "toolchain.json": {
                "python": "test-runtime",
                "build": {"bytes": 1234, "gzip_bytes": 456},
            },
            "environment.json": {
                "local_ports": {"fixture": {"port": 18080, "tcp_open": False}},
            },
            "layout-regression.json": {
                "summary": {"passed": 1},
                "results": [{"label": "fixture layout", "status": "pass"}],
            },
        }
        for name, content in evidence.items():
            (directory / name).write_text(json.dumps(content), encoding="utf-8")
        (directory / "phpunit.xml").write_text(
            '<testsuites><testsuite tests="3" assertions="5" /></testsuites>',
            encoding="utf-8",
        )

    def render_checkout(self, include_neighbor_evidence):
        with tempfile.TemporaryDirectory() as temporary:
            workspace = Path(temporary).resolve()
            checkout = workspace / "checkout"
            script = checkout / "scripts/g0/report.py"
            script.parent.mkdir(parents=True)
            shutil.copyfile(REPORT_SCRIPT, script)
            evidence = checkout / "reports/g0"
            self.write_evidence(evidence, "CHECKOUT_EVIDENCE_ONLY")
            neighbor = workspace / "reports/g0"
            if include_neighbor_evidence:
                self.write_evidence(neighbor, "NEIGHBOR_EVIDENCE_MUST_NOT_BE_USED")

            # CWD is deliberately neither the repository nor its parent.
            unrelated = workspace / "unrelated/deep/directory"
            unrelated.mkdir(parents=True)
            result = subprocess.run(
                [sys.executable, str(script)],
                cwd=unrelated,
                capture_output=True,
                text=True,
                encoding="utf-8",
                timeout=15,
                check=False,
            )

            self.assertEqual(result.returncode, 0, result.stdout + result.stderr)
            output = evidence / "index.html"
            self.assertTrue(output.is_file(), "Report must be written inside the checkout")
            html = output.read_text(encoding="utf-8")
            self.assertIn("CHECKOUT_EVIDENCE_ONLY", html)
            self.assertNotIn("NEIGHBOR_EVIDENCE_MUST_NOT_BE_USED", html)
            self.assertNotIn("__ROWS__", html)
            self.assertEqual(Path(result.stdout.strip()).resolve(), output)
            self.assertFalse((neighbor / "index.html").exists())

    def test_renders_evidence_that_exists_only_in_the_checkout(self):
        self.render_checkout(include_neighbor_evidence=False)

    def test_ignores_conflicting_evidence_outside_the_checkout(self):
        self.render_checkout(include_neighbor_evidence=True)


if __name__ == "__main__":
    unittest.main()
