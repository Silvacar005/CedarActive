#!/usr/bin/env python3

import json
import os
import statistics
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from http.cookiejar import CookieJar
from pathlib import Path


def load_env_test(path: Path) -> dict:
    values = {}
    if not path.is_file():
        raise RuntimeError("Missing .env.test")
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        values[key.strip()] = value.strip()
    return values


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def main() -> int:
    if len(sys.argv) != 2:
        print("Usage: python3 tests/nfr/nfr_creation_check.py http://localhost:8080")
        return 2

    env = load_env_test(Path(".env.test"))
    if env.get("DB_NAME") != "cedaractive_test":
        print("SAFETY STOP: DB_NAME must be cedaractive_test")
        return 3

    base = sys.argv[1].rstrip("/")
    future = time.strftime("%Y-%m-%d", time.gmtime(time.time() + 7 * 86400))
    durations = []
    successes = 0

    for index in range(50):
        opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(CookieJar()),
            NoRedirect()
        )

        try:
            get_response = opener.open(base + "/get_events.php", timeout=10)
            payload = json.loads(get_response.read().decode("utf-8"))
            csrf = payload["csrfToken"]

            form = urllib.parse.urlencode({
                "csrf_token": csrf,
                "sport": "Basketball",
                "date": future,
                "time": "18:00",
                "max_players": "10",
                "location_name": "NFR Test Venue",
                "latitude": "37.6775000",
                "longitude": "-113.0619000",
            }).encode("ascii")

            request = urllib.request.Request(
                base + "/create_event.php",
                data=form,
                method="POST",
                headers={"Content-Type": "application/x-www-form-urlencoded"}
            )

            started = time.perf_counter()
            try:
                response = opener.open(request, timeout=10)
                status = response.status
            except urllib.error.HTTPError as error:
                status = error.code
            elapsed = time.perf_counter() - started

            durations.append(elapsed)
            if status == 302:
                successes += 1

        except Exception as error:
            print("Request failed: " + str(error), file=sys.stderr)

    if durations:
        ordered = sorted(durations)
        p95_index = max(0, int(0.95 * len(ordered)) - 1)
        result = {
            "date": time.strftime("%Y-%m-%d", time.gmtime()),
            "success_count": successes,
            "minimum_seconds": round(min(ordered), 4),
            "average_seconds": round(statistics.fmean(ordered), 4),
            "p95_seconds": round(ordered[p95_index], 4),
            "maximum_seconds": round(max(ordered), 4),
            "under_two_seconds": sum(value < 2 for value in ordered),
            "pass": successes == 50 and all(value < 2 for value in ordered),
        }
    else:
        result = {
            "date": time.strftime("%Y-%m-%d", time.gmtime()),
            "success_count": 0,
            "minimum_seconds": None,
            "average_seconds": None,
            "p95_seconds": None,
            "maximum_seconds": None,
            "under_two_seconds": 0,
            "pass": False,
        }

    print(json.dumps(result, indent=2))
    return 0 if result["pass"] else 1


if __name__ == "__main__":
    raise SystemExit(main())
