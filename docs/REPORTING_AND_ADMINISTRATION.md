# Phase 2.7 — Reporting and administration

The PostgreSQL queries now use an explicit alias for the user table, preserve mixed-case result keys and sort learner counts by the same quoted aliases they select. This covers names, access times, question marks, exercise scores, skill acquisition dates and session identifiers. Thematic progress uses boolean completion flags and decimal division. The two career diagrams are detail routes under My progress and retain their existing career selection and authorization.

The regression set includes course and global reporting, access URL scope, report IP visibility, learner detail, session enrollment, career diagrams, administrator statistics and account-edit permissions. Fixtures keep foreign keys enabled, use PostgreSQL booleans and obtain generated organization field IDs from RETURNING. The activity test compares three known tools including two tied on count, independently of other traffic.

Run vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage in the disposable PostgreSQL environment described in the CI workflow. The focused run covered 246 tests and 1,276 assertions. Never run fixture loading against an installed platform.

These checks cover report queries and selected administration permissions. They do not certify every admin screen, exports at production scale or a full multi-portal browser session. Keep those checks in the release plan.
