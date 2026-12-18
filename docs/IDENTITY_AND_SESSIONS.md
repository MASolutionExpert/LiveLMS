# Identity and sessions (2.2)

## Runtime contracts

- The JSON login controller owns response flags and redirects. PasswordRenewalPolicy evaluates temporary password, first login, explicit renewal request and rotation in that order. Rotation retains the legacy strict full-day threshold.
- User::hasExpiredAt treats a missing date as unlimited and the expiry instant as expired. Login, pending MFA, remember-me, CAS, external API key and MCP authentication use this comparison. Each adapter retains its other checks.
- SessionTiming supplies the lifetime used for online presence and the warning payload for GET /session/expiration and POST /session/keep-alive. Both endpoints retain private, no-store responses. With warnings enabled both refresh the legacy activity marker. The displayed deadline is an estimate, not the storage engine's expiration guarantee.
- Legacy online_logout closes the latest login unless impersonating. Course chat heartbeats retain the existing group or session scope. Logout removes the user's connections across their listed courses.
- No migration, provisioning, new login channel or role grant is part of 2.2.

## Approved learner OTP

See [phase 5.5](LEARNER_SMS.md) for the implemented subset, configuration and outstanding acceptance checks. The following criteria describe the target.

1. An authorized operator imports normalized phone numbers scoped to the organization. Deduplicate within each batch and against existing approvals. Track actor, batch and stable learner ID. Require review for conflicting assignments. Keep course enrollment separate.
2. Respond uniformly to requests. Apply limits per identity, source and organization before dispatch. Create a purpose-bound challenge only for approved active identities. Store a keyed verifier, short expiry, attempt budget and consumption state. Invalidate prior challenges on resend.
3. Put vendor-specific delivery behind an OTP provider interface with an idempotency key and bounded retries. Use a fake provider in tests. Never log codes, credentials or raw phone lists.
4. Recheck approval, account state and expiry during verification. Atomically enforce attempts and single consumption, including concurrent submissions. Establish a fresh authenticated session through the existing firewall. Preserve mandatory MFA rules. A verified phone grants no course rights.
5. Before activation, test duplicate imports, conflicts, revocation during login, wrong and expired codes, parallel verification, throttling, provider outages, audit redaction and Persian mobile input.

## Phase 2.3 handoff

Define and test allowed and denied operations for super administrator (configuration and operator management), operator (approved users, courses, exams and enrollment), instructor (assigned classes) and learner (own enrollments). Verify enforcement on legacy pages and APIs separately from navigation visibility. External identity providers and live SMS require separate integration tests.
