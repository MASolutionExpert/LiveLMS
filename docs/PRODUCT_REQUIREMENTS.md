# LiveLMS product requirements

**Status:** Product direction and acceptance requirements. This document does not claim that every listed capability is implemented. Current implementation status must be verified against code and tests before release.

## 1. Product purpose

LiveLMS is an independent learning-management platform for delivering and administering online training, courses, webinars, and assessments. It is intended for a single organization with multiple administrative scopes and operational roles, rather than a multi-tenant SaaS product.

The platform must prioritize a secure and maintainable foundation: reliable identity and access control, data integrity, predictable installation and upgrades, auditable operations, and a usable Persian/RTL experience. Feature breadth must not be used to justify weak authentication, authorization, database design, or deployment safety.

## 2. Deployment and organizational profile

The initial organizational deployment profile may include a central organization, 31 provincial/branch boards, and approximately 120 styles, disciplines, or departments. These figures are planning assumptions for scope design and load testing, not hard-coded limits. The platform must allow the organization to configure its actual hierarchy and naming without schema changes for each branch or discipline.

Administrative scopes should be hierarchical and composable: organization-wide, provincial/branch, style/department, course, and explicitly assigned records. A central super administrator must be able to inspect and administer all scopes and, through a deliberate, audited override, resolve exceptional eligibility/prerequisite blocks. That override must not disable authentication, erase audit history, or become an implicit bypass for ordinary operators.

## 3. Primary actors

- **Super administrator:** owns the installation; configures system-wide settings, identity/authentication, roles, permissions, integrations, database/maintenance status, backups, logs, and operational controls. Must retain a secure override/recovery path for exceptional administration.
- **Operator / course administrator:** creates and manages courses, imports or approves learners, enrolls learners, schedules online sessions, manages assessments, and reviews attendance/results within assigned scope.
- **Instructor:** accesses assigned courses/sessions, conducts teaching, and performs only the course actions explicitly granted to them.
- **Learner:** authenticates, sees only their own profile and authorized/enrolled courses, joins permitted online sessions, completes assessments, and sees permitted results/certificates.
- **Auditor / read-only staff:** where configured, can inspect explicitly scoped records without modifying them.

Roles and scopes must be configurable. Authorization must be enforced server-side and checked at object/record level, not solely by menu visibility.

## 4. Core learner and course workflow

1. An authorized operator creates a course and configures its schedule, access rules, instructors, learning content, and optional online sessions.
2. The operator imports an approved learner list (initially phone numbers; the data model should allow a stable external learner identifier without assuming a national identifier is always available).
3. The system validates and reports duplicates/invalid rows before applying enrollment changes. Import must be auditable and must not silently overwrite unrelated learner records.
4. Only approved/registered learners can complete the configured login flow. OTP codes must be short-lived, rate-limited, one-time, and protected against replay and enumeration.
5. After authentication, a learner sees only courses for which an active enrollment or explicit authorization exists.
6. A learner opens the course page and joins an active online classroom only when the course/session access policy permits it.
7. An operator can create an assessment in the course after or during the teaching period, define questions and an answer key, publish it for a defined availability window, and review outcomes.
8. Objective question types should support automatic grading. Subjective/manual-review question types must be clearly distinguished and must not receive fabricated automatic grades.
9. Results, attempts, timestamps, grading decisions, and attendance events must be traceable and exportable by authorized staff.

## 5. Online classroom and webinar integration

- Keep the core LMS independent of any one video-conferencing vendor.
- plugNmeet is the preferred initial provider to evaluate/integrate.
- The super administrator must be able to configure provider endpoint, API credentials, room defaults, and integration status through a protected settings interface.
- Operators must be able to create/schedule a session within a course and manage participant access without seeing provider secrets.
- Learner access should use server-generated, time-bounded, course/session-scoped credentials or signed join links. Never expose API secrets or broad room-management tokens to the browser.
- The intended feature set includes multiple concurrent rooms, instructor/operator roles, participant admission, attendance/join-leave records, screen sharing/slides, recording where supported, whiteboard where supported, and scalable sessions. The initial sizing target discussed for a large room is approximately 500–600 concurrent attendees with 1–2 instructors; multiple rooms may operate concurrently. This is a load-test target, not a claim that the current host or integration already sustains it. These are acceptance targets, not verified claims about the current code.
- Provider failure must not corrupt course enrollment or assessment records. Store provider identifiers and normalized attendance/session events in the LMS.
- The initial deployment preference is low operational cost and a single-server installation where practical. Do not make Kubernetes or a multi-node cluster a prerequisite by default; introduce additional nodes/services only when repeatable load tests show that the single-server target is insufficient.

## 6. Assessment and grading

- Assessments belong to a course and are visible only to authorized learners.
- Support availability windows, attempt limits, randomized ordering where configured, question-level scoring, and explicit pass/result rules.
- Support answer-key-based automatic grading for objective formats (for example single/multiple choice, true/false, matching, and numeric answers when configured).
- Preserve learner answers, attempt state, grading version, score calculation, and timestamps for auditability.
- Regrading after answer-key changes must be an explicit, auditable operation; do not silently rewrite historical results.
- Prevent duplicate submissions and race conditions using transactions and idempotent submission handling.

## 7. Identity, access, and account lifecycle

- Initial supported access policy: operator-approved phone-number list plus OTP verification.
- Keep identity, authentication factor, course enrollment, and external identifiers as separate concepts.
- OTP generation/delivery must be abstracted behind a provider interface so SMS vendors can be changed without rewriting the auth domain.
- Include throttling by account and source, expiry, attempt limits, replay prevention, safe error messages, and security/audit events.
- Learners cannot enumerate other accounts, phone numbers, courses, or enrollment lists.
- Provide secure account recovery and operator correction flows without bypassing audit or authorization.

## 8. Administration and operational UX

- Provide a dedicated super-admin experience for system configuration and privileged operations.
- Provide operator-facing screens for routine course/learner/session/exam workflows; routine work must not require direct access to Symfony internals or unrestricted database administration.
- Permission scopes should support organization-wide, provincial/branch, style/department, course, and assigned-record boundaries as needed by deployment policy. The final scope model must be explicit and testable.
- Privileged operations require audit records containing actor, action, target, time, and safe before/after metadata.
- Operational status should expose health checks and actionable errors without leaking credentials, personal data, or internal secrets.

## 9. Localization and usability

- Persian and RTL are first-class acceptance requirements, not optional themes.
- Preserve correct shaping, numeral/date/locale handling, keyboard navigation, accessibility, mobile responsiveness, and readable forms/tables.
- English and additional locales may coexist; do not hardcode Persian-only assumptions into domain identifiers or API contracts.
- Migrate physical CSS directions to logical properties incrementally. Do not use blind global replacement where media controls, numbers, or embedded content require physical direction.

## 10. Architecture, data, and deployment requirements

- Single-organization deployment; no multi-tenancy requirement in the current product scope.
- PostgreSQL is the only supported database. PostgreSQL-native schema, SQL, types, indexes, constraints, and migrations are required.
- Application DB role must be least-privileged and not a superuser.
- Schema evolution must use versioned migrations with backup/restore and rollback/recovery notes.
- Installation must be repeatable and safe, with a first-run setup flow for the initial super administrator. The first-run form must request a username, password, and password confirmation; the operator explicitly chooses the credentials and the system stores only a secure password hash. The installer must refuse unsafe reinstallation over a populated schema and must never drop production data automatically.
- Updates must be reproducible from the canonical GitHub repository with preflight checks, backup, migration, asset build/release, health checks, and recovery guidance.
- Secrets and environment-specific configuration must remain outside source control.
- Automated tests must use isolated test databases and synthetic data.

## 11. Non-functional requirements

- Security and data integrity take precedence over feature velocity.
- All authorization is server-side and tested, including horizontal/vertical access boundaries.
- Common workflows must remain responsive under expected organizational loads; performance must be measured rather than asserted from a development machine. Live-class capacity must be validated with repeatable load tests against the 500–600-attendee large-room target and expected concurrent-room profile, including CPU, RAM, network bandwidth, recording, and database effects.
- Background jobs and external integrations must have retry, timeout, idempotency, and observable failure behavior.
- Backups must be restorable and periodically restore-tested.
- Logs must be useful for operators but must not contain OTPs, passwords, bearer tokens, API secrets, or unnecessary personal data.

## 11. Licensing and third-party notices

- Prefer a permissive license for new LiveLMS-owned components and integrations where the project has the legal right to choose the license.
- The inherited codebase and bundled third-party components may carry existing license obligations. Preserve all copyright headers, license files, attribution, and third-party notices. Do not claim or apply a permissive license to the entire repository until ownership and relicensing rights have been reviewed.

## 12. Acceptance gates before production

A production release is not ready until the relevant gates are verified:

- clean install and first-super-admin setup on a fresh PostgreSQL database;
- safe upgrade from the previous supported release with a tested backup/restore path;
- role/scope and learner data isolation tests;
- OTP security and rate-limit tests;
- course enrollment and learner visibility tests;
- online classroom provider end-to-end tests, if enabled;
- assessment submission, automatic grading, regrading, and audit tests;
- Persian/RTL and mobile smoke tests;
- CI and production asset build passing on the exact release commit;
- documented operational monitoring, backup schedule, and recovery procedure.
