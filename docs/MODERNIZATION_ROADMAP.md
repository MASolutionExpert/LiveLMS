# LiveLMS modernization roadmap

Agreed sequence. Phase 1 baseline published at 4e10f02e2a. Phase 2.1 extracts locale negotiation and environment management behind the existing wizard entry points. Phase 2.2 covers [identity and sessions](IDENTITY_AND_SESSIONS.md). Phase 2.3 covers [roles and permissions](ROLES_AND_PERMISSIONS.md). Phase 2.4 covers [courses and enrollment](COURSES_AND_ENROLLMENT.md). Phase 2.5 covers [assessments and grading](ASSESSMENTS_AND_GRADING.md). Phase 2.6 covers [learning paths](LEARNING_PATHS.md). Phase 2.7 covers [reporting and administration](REPORTING_AND_ADMINISTRATION.md). Phase 2.8 completed the [shared dependency extraction for the state layer](SHARED_LEGACY_SERVICES.md). Compatibility adapters remain for inherited code and plugins.

1. Architecture inventory and behavioral baseline. Completed for the initial scope. See [inventory](LEGACY_INVENTORY.md) and [contracts](BEHAVIOR_BASELINE.md). Unverified scenarios remain explicit.
2. Backend modernization
   - 2.1 Installer and configuration management
   - 2.2 Authentication, users and sessions
   - 2.3 Roles and permissions
   - 2.4 Courses and enrollment
   - 2.5 Assessments and grading
   - 2.6 Learning paths
   - 2.7 Reporting and administration
   - 2.8 Extraction of shared legacy dependencies
3. Frontend consolidation and RTL
   - [Vue RTL review, shared table regions, keyboard regression tests and phase 4 inventory](FRONTEND_RTL.md). Nine reviewed physical matches remain. Authenticated mobile journeys are a release gate.
4. Plugins and dependencies
   - [Plugin compatibility and inventory](PLUGIN_COMPATIBILITY.md) and [PostgreSQL regression suite](TESTING.md).
5. Production readiness
   - 5.1 Isolated PostgreSQL and synthetic file recovery rehearsal. See [testing](TESTING.md#phase-5-isolated-recovery-rehearsal).
   - 5.2 [Fresh installation, login and enrollment](TESTING.md#phase-52-fresh-installation-and-enrollment).
   - 5.3 [Portal and role boundaries](TESTING.md#phase-53-portal-and-role-boundaries).
   - 5.4 In progress. [Scoped scheduling, admin settings, plugNmeet admission and signed attendance](PLUGNMEET.md) with mocked provider tests. Live verification pending.
   - 5.5 [Approved student SMS access](LEARNER_SMS.md). Implemented with a simulated gateway. Live delivery and staging acceptance pending.

For each phase or subphase, confirm existing behavior, add characterization tests where needed, implement the smallest coherent change, test in isolation, report evidence and gaps, then announce readiness and wait for approval. Publish only with authorization. Leave the primary database untouched until first installation is authorized. Backup and restore rehearsal is deferred until functional testing is complete.

## Product gates to keep visible

Trace each change to [product requirements](PRODUCT_REQUIREMENTS.md). Validate the complete operator-to-learner workflow with synthetic data. For the initial single-organization release prioritize super administrator, operator, instructor and enrolled learner roles. Defer provincial and discipline hierarchies. Include approved phone import, OTP, enrollment, class admission and attendance, grading, audit history and Persian mobile UX. Measure simultaneous room and assessment loads separately. Do not equate feature presence with acceptance.
