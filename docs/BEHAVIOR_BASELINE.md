# LiveLMS behavior baseline

Review snapshot 4dbaff205d. Preserve supported user outcomes before changing implementation. Use the existing checkout and an isolated PostgreSQL test database. Keep the primary database out of rehearsal and fixtures.

## Evidence and limits

The earliest application import available here is 74e908c291, already PostgreSQL-native. Its diff to the review snapshot spans 6,978 files, including naming, dependencies and generated content. The history cannot establish behavior before import. Do not infer fault from age or use another repository as upstream.

| Observation | Evidence | Classification |
|---|---|---|
| Baseline lookup missed the quoted user table | MigrationHistoryRecorder at import used tablesExist. The 4dbaff205d rehearsal verified the corrected comparison. | Present at import |
| News used LIKE on JSONB roles | SysAnnouncementRepository at import, corrected in 4dbaff205d | Present at import |
| Locale prefix selection confused regional variants | detectBrowserLanguage at import, changed in feb04a036c | Present at import |
| Unsupported first language produced a PHP 8.5 null-offset deprecation | New fallback in feb04a036c, reproduced with weighted headers by InstallerBehaviorTest | Introduced after import, fixed in this phase |
| Step 2 now blocks a read-only environment or conflicting database overrides | 4dbaff205d changed preflight. The earlier installer already attempted writes. | Intentional behavior change. Preserve diagnostics and verify the private installation path. |

## Contracts before refactoring

CI references below name existing source tests. A candidate needs validation before inclusion. Planned workflows are acceptance criteria only.

| Boundary | Behavior to preserve | Evidence or gate before editing |
|---|---|---|
| Installer and upgrade | Negotiate Persian and regional languages, check paths without mutations, keep unrelated local settings, deny reinstallation, record a single baseline | InstallerBehaviorTest, InstallerGateTest, MigrationHistoryRecorderTest. Rehearse all seven steps, login and blocked second install on an isolated host when changing installation. |
| Identity and administration | Preserve login, session scope, role filters and access to the authorized dashboard | Prior isolated admin login and news smoke test. Add anonymous, learner and operator assertions before changing role queries. |
| Courses and enrollment | Keep subscriptions scoped to the requested user. Preserve unrelated course settings. | CourseManagerSubscriptionAndSettingTest. Candidate CourseUserActionSelfEnrollmentSecurityTest needs fixture review. |
| Assessments | Preserve attempt limits, answer visibility, grading and course boundaries | Candidates ExerciseAttemptLimitApiSecurityTest and ExerciseQuestionGradingApiTest. Run against controlled fixtures before migrating any scoring logic. |
| Gradebook | Keep category scope, weights and existing results | GradebookCategoryCharacterizationTest. Add a before/after grade calculation on a fixed course. |
| Forum and sessions | Preserve reply visibility, post ordering and session boundaries | ForumReplyVisibilityTest, ForumThreadPostsOrderTest, SessionTimeLimitTest |
| Learning paths and imports | Preserve document links and course structure | MoodleImportAssetPathTraversalTest, LpExportResourceResolutionTest. Add a learner resume scenario. |
| Persian and shared UI | Preserve RTL after locale changes, mobile widths, and numeric field readability | Prior Chromium checks at 390 and 1280 pixels. Recheck the affected screen with the actual production bundle. |
| Plugins and online classes | Establish activation, ownership, license, callers and data format per plugin | Unknown until observed. OTP and plugNmeet remain product targets until separate end-to-end verification. |

## Working rules

1. Read the [module inventory](LEGACY_INVENTORY.md). Trace the route, caller, service, storage and template for the selected feature. Record unverified usage explicitly.
2. Run the existing scenario first. Capture inputs, actor, output and database effects. Add a failing test for an observed defect or a passing characterization test for intended behavior.
3. Change one boundary at a time. Compare old and new results on the same fixtures, including failure paths. Preserve public URLs, translations and third-party attribution.
4. Regenerate with python3 tests/scripts/legacy_inventory.py after staging new files. Run it again with --check. Check Git diff and the exact published CI runs.
5. Start phase two with installer language negotiation behind a typed service. Keep the procedural entry point until caller tests pass. Defer grade calculations and enrollment changes until the corresponding gates above are met.

Inventory scope covers public/main, public/plugin, src, assets/vue and assets/js. Directory names are not runtime activation evidence. Direct test selection uses phpunit.ci.xml.dist. Neither tool reports line coverage. This phase establishes a baseline, with the remaining end-to-end scenarios tracked above.
