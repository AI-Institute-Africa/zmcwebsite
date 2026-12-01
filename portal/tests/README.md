# Portal tests

Feature tests for the change-request work (OTP login, consent, directory/fee APIs, Digital ID and My Accreditation,
organisation staff links and renewal payments, expiry automation, authenticity and risk checks, form server rules,
officer detail payloads) plus a smoke crawl of both applicant portals.

## Running

The tests use `DatabaseTransactions`, so they need a **migrated MySQL database** (they roll back what they create):

```
# phpunit.xml points at DB_DATABASE=laravel_test; create it and migrate once
php artisan migrate --env=testing
php vendor/bin/phpunit --testsuite Feature
```

Requirements: PHP 8.2 with the `gd`, `zip`, `intl` and `sodium` extensions, and a valid `APP_KEY` for the testing environment.
The tests write small files under `storage/app/public/tests/`.
