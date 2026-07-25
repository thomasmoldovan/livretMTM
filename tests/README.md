# Test suite

PHPUnit, run against a **dedicated test database** that is rebuilt from
`database/migrations/` on every run. Nothing here ever touches the development
schema: the bootstrap forces the database name to `<DB_NAME>_test` (or
`DB_TEST_NAME`) and refuses to start otherwise.

## Running

```bash
composer test                 # whole suite
composer test:coverage        # + HTML report in build/coverage/index.html

vendor/bin/phpunit --testsuite security
vendor/bin/phpunit --filter AuthorizerTest
```

Connection settings come from the environment or your `.env`
(`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`); only the schema name is
overridden. The MySQL user needs `CREATE`/`DROP` on `*_test` schemas — the
migration-runner tests create and drop throwaway schemas of their own.

Coverage needs a driver: install **pcov** (fast, line coverage only) or
**Xdebug** with `xdebug.mode=coverage`.

## Layout

| Directory         | What it covers                                                             |
|-------------------|----------------------------------------------------------------------------|
| `tests/Unit`      | Core framework, helpers, the authorisation policy, repositories             |
| `tests/Feature`   | Controllers driven through the real route table and middleware              |
| `tests/Security`  | Access control, CSRF, injection, XSS, session, passwords, escalation        |
| `tests/Database`  | Schema constraints, seeders, and the CLI migration runner                   |
| `tests/Support`   | Base test cases, fixtures, the HTTP harness                                 |

## Harness

`Tests\Support\TestCase`
: Truncates every non-reference table, starts a clean session, and resets the
  request-scoped static caches (`Auth`, `CatalogRepository`) before each test.
  `actingAs($userId)` logs in exactly the way `Auth::establish()` does.

`Tests\Support\HttpTestCase`
: Builds a `Request`, dispatches it through the router loaded from
  `config/routes.php`, and returns the `Response`. Because the real route table
  is used, every controller is always exercised behind the middleware it is
  actually registered with. `post()` attaches a valid CSRF token; `call()` does
  not, which is how the CSRF tests reach the rejection path. `runKernel()` boots
  the full `App::run()` so error pages and status codes can be asserted.

`Tests\Support\Factory`
: `user()`, `promotion()`, `livret()`. `livret()` also creates the three linked
  accounts and returns their ids, which is what the privacy tests key off.

Fixture passwords are hashed with a deliberately cheap bcrypt cost; the real
cost path is asserted separately in `Security/PasswordSecurityTest`.

## Notes on coverage

- `dd()` terminates the process, so it is marked `@codeCoverageIgnore` and
  verified in a subprocess by `Unit/Support/HelpersTest`.
- `LivretController::saveSection()` re-checks `Auth::user()` after
  `loadLivret()` has already rejected guests. That line is unreachable by
  construction and stays uncovered on purpose — see
  `Feature/LivretSectionsTest::testAGuestNeverReachesTheSectionSaveLogic`.
