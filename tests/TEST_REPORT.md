# CedarActive Test Report

## Test Plan

This plan uses database-free PHPUnit unit tests for domain validation and repository-isolated catalog behavior, plus real-browser acceptance tests and an isolated TiDB test-database NFR-2 check. Acceptance and performance tests are limited to `cedaractive_test` and must not target production or the live Render deployment. Browser, Docker, TiDB, and NFR execution are recorded as `NOT RUN` unless the required runtime and environment are available and actually exercised.

## Acceptance Tests

| Test ID | Requirement | Steps / Input | Expected Result | Actual Result | Pass/Fail |
|---|---|---|---|---|---|
| AT-01 | US-1 / FR-1, FR-6 | Open the seeded map and open a marker popup. | Available future events show as markers with reachable details. | NOT RUN | NOT RUN |
| AT-02 | US-1 / FR-1, FR-2, FR-6 | Select All Sports and each sport filter. | Markers/results correspond to the selected sport. | NOT RUN | NOT RUN |
| AT-03 | US-1 / FR-1, FR-2 | Select date/time filters, then reset. | Matching future events remain and reset restores applicable events. | NOT RUN | NOT RUN |
| AT-04 | US-1 / FR-1 | Filter with no matching events. | `No events found.` is displayed. | NOT RUN | NOT RUN |
| AT-05 | US-2 / FR-3, FR-5 | Join an event with an available spot. | Join succeeds and available spots decrease by one. | NOT RUN | NOT RUN |
| AT-06 | US-2 / FR-3, FR-5 | Leave the event joined in AT-05. | Leave succeeds and available spots increase by one. | NOT RUN | NOT RUN |
| AT-07 | US-2 / FR-3 | Join the same event twice in one session. | Duplicate join is rejected. | NOT RUN | NOT RUN |
| AT-08 | US-2 / FR-3 | With capacity 2, join using three separate sessions. | Two joins succeed and the third is rejected as full. | NOT RUN | NOT RUN |
| AT-09 | US-3 / FR-4 | Create a valid future Iron County event. | POST returns 302 and the event appears on the map. | NOT RUN | NOT RUN |
| AT-10 | US-3 / FR-4 | Submit a past date. | Page returns 200 with a validation error and no event. | NOT RUN | NOT RUN |
| AT-11 | US-3 / FR-4 | Submit Salt Lake City coordinates. | Creation is rejected for being outside Iron County. | NOT RUN | NOT RUN |
| AT-12 | US-2 / US-3 / FR-3, FR-4 | Repeat joins within 10 seconds and creates within 60 seconds. | Cooldown or invalid-request protections reject repeats. | NOT RUN | NOT RUN |

## Automated Unit Tests

- `tests/Unit/DomainUnitTest.php::testSportsEventHasAvailableSpotsAndReportsCount` — verifies open/full spot behavior and exact available count.
- `tests/Unit/DomainUnitTest.php::testEventFilterMatchesSportCaseInsensitively` — verifies case-insensitive match and non-match.
- `tests/Unit/DomainUnitTest.php::testIronCountyBoundaryContainsCedarCityAndExcludesSaltLakeCity` — verifies the Cedar City inside case and Salt Lake City outside case.
- `tests/Unit/DomainUnitTest.php::testCreateSportsEventRejectsInvalidSport` — verifies unsupported sports are rejected.
- `tests/Unit/DomainUnitTest.php::testCreateSportsEventRejectsInvalidCapacity` — data-provided checks for capacities 1 and 101.
- `tests/Unit/DomainUnitTest.php::testCreateSportsEventRejectsPastDate` — verifies past dates fail validation.
- `tests/Unit/DomainUnitTest.php::testCreateSportsEventRejectsMalformedTime` — verifies malformed time fails validation.
- `tests/Unit/DomainUnitTest.php::testCreateSportsEventRejectsLocationOutsideIronCounty` — verifies Salt Lake City is rejected.
- `tests/Unit/DomainUnitTest.php::testFilterEventsBySportReturnsMatchesAndEmptyResult` — verifies matching and empty catalog filters.

Unit-test execution result: **PASS**. All nine test methods completed successfully, including two data-provided capacity cases, for a total of 10 test cases.

| Metric | Result |
|---|---|
| Date | December 13, 2026 |
| Executed by | Carlos Silva |
| Environment | Windows PowerShell (database-free unit tests) |
| PHP | 8.3.37 |
| Composer | 2.11.4 |
| PHPUnit | 11.5.58 |
| Tests passed | 10 / 10 (100%) |
| Failed tests | 0 |
| Assertions | 23 |
| Execution time | 0.062 seconds |
| Memory usage | 8.00 MB |
| Pass/Fail | PASS |

Command executed:

```powershell
php C:\php83\composer.phar test:unit
```

Recorded PHPUnit output:

```text
PHPUnit 11.5.58 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.37
Configuration: C:\xampp\htdocs\CedarActive\tests\phpunit.xml

..........                                                        10 / 10 (100%)

Time: 00:00.062, Memory: 8.00 MB

OK (10 tests, 23 assertions)
```

No changes to the unit test code were required. These results do not establish browser acceptance or NFR-2 performance compliance.

## NFR-2 Performance Check

Requirement: each valid event creation POST completes in under 2 seconds, all 50 requests succeed with 302 responses, and no redirect is followed.

| Metric | Result |
|---|---|
| Success count | NOT RUN |
| Minimum | NOT RUN |
| Average | NOT RUN |
| P95 | NOT RUN |
| Maximum | NOT RUN |
| Date | NOT RUN |
| Environment | NOT RUN — Isolated Docker/TiDB test app has not yet been exercised |
| Pass/Fail | NOT RUN |

The script is `tests/nfr/nfr_creation_check.py`. It refuses to run unless `DB_NAME=cedaractive_test`.

## Bugs or Known Issues

- No failures were observed in the 10 executed unit test cases. Browser acceptance, Docker/TiDB integration, and NFR performance testing remain `NOT RUN`.
- `README.md` contains outdated statements that joining and creation are not implemented. The PHP code in `ui/create_event.php`, `ui/join_event.php`, `ui/leave_event.php`, and `participation_repository/ParticipationRepository.php` implements those flows, so the code and implementation status in the upper README sections were treated as authoritative.
- Browser acceptance testing is required for date/time filtering and past-event hiding because those behaviors execute in `ui/js/events.js`.

## Requirement-to-Test Mapping

| Requirement | Unit Test / Test ID |
|---|---|
| FR-1 | AT-01, AT-02, AT-03, AT-04; `testFilterEventsBySportReturnsMatchesAndEmptyResult` |
| FR-2 | AT-01, AT-02, AT-03; `testEventFilterMatchesSportCaseInsensitively` |
| FR-3 | AT-05, AT-07, AT-08, AT-12; `testSportsEventHasAvailableSpotsAndReportsCount` |
| FR-4 | AT-09, AT-10, AT-11, AT-12; `testCreateSportsEventRejectsInvalidSport`, `testCreateSportsEventRejectsInvalidCapacity`, `testCreateSportsEventRejectsPastDate`, `testCreateSportsEventRejectsMalformedTime`, `testCreateSportsEventRejectsLocationOutsideIronCounty` |
| FR-5 | AT-05, AT-06; `testSportsEventHasAvailableSpotsAndReportsCount` |
| FR-6 | AT-01, AT-02 |
