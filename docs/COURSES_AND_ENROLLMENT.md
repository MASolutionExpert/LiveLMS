# Courses and enrollment (2.4)

## Contracts

- Direct course membership and session membership are independent. CourseManager retains its subscription events, capacity checks and notification lifecycle. A session-specific subscription requires that the session contains the course, rejects a course coach as a learner and checks the result before reporting success.
- EnrollmentIds validates the complete selection before any write. JSON endpoints require positive integers. The account creation form also accepts integer strings. The session wizard and copy operation keep their existing 200-entry limit before deduplication. An empty wizard selection remains a no-op. Copy requires both sides.
- The admin wizard, CSV, class assignment, learner copy and new-account paths use SessionRoster to check persisted membership. A complete learner has a student row for the session and a student row for each attached course. A session with no courses still requires the session row. This rule applies to full-session enrollment, not enrollment in one selected course.
- Existing non-student course assignments block conflicting full-session additions. Checks run before writes. The ordinary wizard skips existing session members. Explicit restore and copy retain their repair behavior. New-account enrollment skips complete memberships. Import confirmation rechecks course ownership, protected relationships and capacity.
- A failed notification or a missing relation can follow a committed legacy write. Preserve partial-result responses. Inspect the roster before retrying. These operations are not a single transaction across plugins and mail providers.
- The upcoming list uses the learner-specific start date when present, then the session start date, with session ID as the tie-breaker after any configured manual position. The hidden sort expression keeps the API payload unchanged.
- Existing administrator, operator and portal checks remain in force. Account creation with enrollment remains an administrator operation. The operator uses the assigned-session workflow. No new access grants, portal configuration, database migration or production data are required.

## Verification

Run the regression suite in docs/TESTING.md with fresh isolated PostgreSQL fixtures. The enrollment cases cover direct and session subscriptions, repeat requests, coach conflicts, missing course rows, class assignment, copying, session and course removal, CSV preview and confirmation, portal boundaries, self-registration settings and user-scoped course lists. Real mail delivery, approved phone onboarding, concurrent loads and the complete operator-to-learner browser workflow remain separate acceptance checks.
