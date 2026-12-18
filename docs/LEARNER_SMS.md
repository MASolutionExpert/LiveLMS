# 5.5 Approved learner SMS sign-in

This optional path is off by default. It leaves password, SSO and course authorization policies in place. A forced login method suppresses SMS. Local platform students with only the student and user roles are eligible. Accounts subject to password renewal, enrolled in MFA or requiring MFA continue through the existing login paths. Approval neither creates a learner nor grants course access.

## Setup

Apply the reviewed V320 migration through the normal upgrade process after backup. Fresh schemas include learner_access_record through Doctrine metadata. Use a protected, stable LEARNER_SMS_KEY (32 random bytes, base64 encoded) for this environment. It protects the gateway credential, phone lookup and verification values. Back it up separately. Rotation requires reconfiguring credentials and rebuilding approvals under controlled conditions. Set LEARNER_SMS_ENDPOINTS to comma-separated trusted HTTPS endpoints without credentials, redirects or query parameters. Keep request bodies, authorization headers and session data out of logs. Disable debugging and profiling. Use HTTPS and configure trusted proxies before enabling the feature.

In Administration open Student sign-in by SMS at /learner/approvals. An unrestricted global administrator selects the endpoint, enters the bearer credential and optionally assigns one session manager by user ID for this portal. Zero removes the delegation. The manager must belong to this portal. The delegation covers the portal learner list, not just one course. It does not allow gateway changes. A scoped operator can use the direct address. Disable the checkbox and save to suspend SMS and invalidate outstanding challenges. This does not terminate signed-in sessions.

The default adapter sends JSON fields to (Iranian mobile in international format) and code (six ASCII digits) with a bearer credential and a per-message Idempotency-Key header. A 2xx response indicates acceptance. The gateway must deduplicate identical keys. Transport errors and 5xx responses permit one retry with the same key. Other vendor contracts require an SmsGateway adapter. Live vendor acceptance and delivery have not been tested.

## Operator workflow

Use the existing user import first if accounts do not yet exist. Paste up to 500 CSV rows without a header, each containing the ASCII numeric learner ID, an English comma and the mobile number already on that account. The interface accepts local Iranian and +98 or 0098 numbers, including Persian and Arabic digits. Exact duplicates collapse. A mismatch or conflicting assignment rejects the batch. Revoke a previous approval before replacing it. The list shows IDs only. Audit records contain the actor, action, timestamp and affected IDs. The audit record key identifies the batch.

The sign-in link on the login page leads to /learner/sign-in. Request a code and enter the number and code in the same browser session. The response is generic. Dispatch runs at kernel termination, without a durable queue. Validate HTTP response timing on the target server because buffering can delay delivery of the response. Issuance and verification are serialized per portal with a PostgreSQL transaction advisory lock. No network request runs inside this lock. The code expires after 120 seconds, allows five attempts and is replaced on resend. Ten-minute rolling limits apply to phone, client IP and portal respectively (3/15/200 sends and 12/50/1000 verifications). Tune and load-test before rollout. Revocation removes the current code. Expired short-lived records are cleared during issuance.

## Verification

Run LearnerAccessTest in the isolated PostgreSQL suite. It uses synthetic accounts and a fake gateway. Rehearse simultaneous submission in separate processes on a disposable migrated database. Exactly one process should receive the student. Check the real gateway with approved test recipients before general use. Verify the complete browser session, course visibility, failure handling and audit retention on a staging installation. No live SMS vendor, production migration or primary installation is implied by these tests.
