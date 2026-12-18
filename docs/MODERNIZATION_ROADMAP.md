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
   - 3.1 In progress. Sidebar indentation, reporting column separators and learner durations follow the page direction. Support tree, toolbox and welfare views use logical utilities. Run `node tests/scripts/rtlReporting.mjs` with Playwright Chromium or set `CHROMIUM_PATH`. The check mounts the learner table with sample records and probes sidebar and separator classes at 360 and 1280 pixels in both directions. Full authenticated navigation remains unverified. Review the remaining 22 matches in 18 files from `node tests/scripts/check-rtl-classes.cjs assets/vue` individually for intentional positions.
4. Plugins and dependencies
5. Production readiness

For each phase or subphase, confirm existing behavior, add characterization tests where needed, implement the smallest coherent change, test in isolation, report evidence and gaps, then announce readiness and wait for approval. Publish only with authorization. Leave the primary database untouched until first installation is authorized. Backup and restore rehearsal is deferred until functional testing is complete.

## Product gates to keep visible

Trace each change to [product requirements](PRODUCT_REQUIREMENTS.md). Validate the complete operator-to-learner workflow with synthetic data. For the initial single-organization release prioritize super administrator, operator, instructor and enrolled learner roles. Defer provincial and discipline hierarchies. Include approved phone import, OTP, enrollment, class admission and attendance, grading, audit history and Persian mobile UX. Measure simultaneous room and assessment loads separately. Do not equate feature presence with acceptance.
