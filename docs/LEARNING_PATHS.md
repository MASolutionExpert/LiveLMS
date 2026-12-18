# Phase 2.6 — Learning paths

Exercise submission and manual correction both call ExercisePathProgress with an existing learner item view. The callers resolve course, session, user and path before calculating progress. One aggregate query counts distinct content items in the path, excluding root and dir. It matches completed item views only within the selected attempt and substitutes the pending status for the stored status of that row. The caller retains control of flushing the unit of work.

Completed, passed, succeeded, browsed and failed still count as finished. Passing and certificate eligibility have separate rules. An empty path yields zero. A partially completed path rounds to at most 99 percent. Existing records are recalculated on the next relevant submission or correction. No migration or backfill runs.

The builder delete and SCORM update POST operations now bind numeric itemId and lpId route parameters. The regression suite checks routing for deletion and exercises foreign-course denial and authorized SCORM replacement. It also covers prerequisites, video resume, certificate and notification conditions, access checks, reporting scores, SCORM manifest parsing and runtime behavior.

Run the LearningPath tests and LpAccessControlTest listed in phpunit.ci.xml.dist against a disposable PostgreSQL test database with the CI fixtures. Verify the persisted percentage after a completed attempt and check that another view cannot contribute to it.

## Runtime follow-up

The legacy entry point now uses Doctrine Collections Order. It opens the Vue runtime for the native document course. Legacy display, Vue progress and exercise submission share PathProgress for standard counts. Partial SCORM progress cannot round to 100. Separate score-based and Rise policies remain in place.

Submission and final correction hold a PostgreSQL write lock on the path view until flush and commit. To reproduce the contention test on disposable fixtures, start two processes in separate transactions, each updating a different quiz in one view. Hold the first transaction after record and flush for three seconds. Confirm the second blocks and includes both results after commit. In the 16-item fixture with two completed documents the workers reported 3/16 and 4/16. The stored percentage was 25.

Chromium smoke test on isolated CI fixtures used the admin account, opened the AIACT path through lp_controller.php, verified first and second document content, returned to the first and reloaded. The same flow with a newly enrolled student persisted two completed documents out of 16, 13 percent progress and the first document as the last visited item. Concurrent retries of one quiz, deletion and the remaining legacy entry points require separate testing.

## Compact lesson player

The standard Vue runtime uses a single lesson bar. Menu, outline, current lesson, progress and navigation share the same row. The menu follows the configured side in logical reading order. The old floating middle position is consolidated into this bar. The outline starts closed on narrow screens. Impress presentations and unsupported legacy formats retain their existing renderers.

LpVideoPlayer uses browser video controls for playback, captions where available, volume and fullscreen. The additional controls seek ten seconds within a finite recording and select playback speed. Native media events still reach LpRuntime for resume, completion and navigation. This change adds no package dependency. SCORM continues to use the existing iframe and runtime API.

Run node tests/scripts/lpMedia.mjs from the repository root with FFmpeg (libvpx) and Playwright Chromium installed. CHROMIUM_PATH can select a local Chromium executable. The test generates a synthetic recording, checks playback and error handling, exercises both SCORM API versions with an in-memory commit callback and renders the real layout template with stubbed application services. It does not certify third-party course packages or end-to-end enrollment.

In an isolated PostgreSQL 18 cluster two PHP processes called AttemptWriter on the same incomplete attempt. The first flushed completed with score 7 and held its transaction for three seconds. The second tried to write 9, waited for release and received NotFoundHttpException. The saved row stayed completed with score 7. This checks duplicate completion of a single attempt. Independent attempt creation and scoring through two browser sessions still need end-to-end coverage.
