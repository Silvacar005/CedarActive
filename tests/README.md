# CedarActive Tests

Run all commands from the repository root.

## Unit tests

1. Install Composer dependencies:

   ```bash
   composer install
   ```

2. Run PHPUnit:

   ```bash
   composer test:unit
   ```

3. Direct PHPUnit alternative:

   ```bash
   vendor/bin/phpunit --configuration tests/phpunit.xml
   ```

The unit suite requires PHP 8.3, has no database access, and has no network access.

## Test database setup

`.env.test` must exist, must set `DB_NAME=cedaractive_test`, and must not contain placeholders. The setup script stops unless that exact database name is selected.

Load the temporary test database copies:

```bash
bash tests/database/prepare_test_database.sh
```

The script creates temporary copies of `database/schema.sql` and `database/seed.sql`, changes `cedaractive` to `cedaractive_test`, and loads them through a TLS-enabled MySQL client.

## Run the application with the test database

Build and start the project Docker image:

```bash
docker build -t cedaractive:test .
docker rm -f cedaractive-test 2>/dev/null || true
docker run --rm --env-file .env.test -p 8080:80 --name cedaractive-test cedaractive:test
```

Keep this terminal running and open `http://localhost:8080/index.php` in a browser.

For Docker on the host, you may need to replace `127.0.0.1` in `.env.test` with the correct TiDB host supplied for the test database. Do not use production credentials or `cedaractive` as `DB_NAME`.

## Browser acceptance tests

Follow `tests/acceptance/ACCEPTANCE_TESTS.md` and record actual results, Pass/Fail, date, browser, and tester in `tests/TEST_REPORT.md`. Use a real browser because date/time filtering and past-event hiding occur in `ui/js/events.js`.

For join and leave tests, begin a separate private-browser/session per participant because the application stores player identity and CSRF state in cookies/session storage.

## NFR-2 check

With the test app running and `.env.test` set to `cedaractive_test`, run:

```bash
python3 tests/nfr/nfr_creation_check.py http://localhost:8080
```

The script sends 50 valid POST requests, each with a fresh session and CSRF token, and stops before results if `DB_NAME` is not `cedaractive_test`. It does not follow successful 302 redirects. Copy the JSON and environment details into `tests/TEST_REPORT.md`.

## Safety

- Never set `.env.test` to `DB_NAME=cedaractive` or to a production database name.
- Never run these tests against the live Render site.
- Never commit `.env.test`, credentials, or `vendor/`.
