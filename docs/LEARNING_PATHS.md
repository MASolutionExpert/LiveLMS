# Phase 2.6 — Learning paths

Exercise submission and manual correction both call ExercisePathProgress with an existing learner item view. The callers resolve course, session, user and path before calculating progress. One aggregate query counts distinct content items in the path, excluding root and dir. It matches completed item views only within the selected attempt and substitutes the pending status for the stored status of that row. The caller retains control of flushing the unit of work.

Completed, passed, succeeded, browsed and failed still count as finished. Passing and certificate eligibility have separate rules. An empty path yields zero. A partially completed path rounds to at most 99 percent. Existing records are recalculated on the next relevant submission or correction. No migration or backfill runs.

The builder delete and SCORM update POST operations now bind numeric itemId and lpId route parameters. The regression suite checks routing for deletion and exercises foreign-course denial and authorized SCORM replacement. It also covers prerequisites, video resume, certificate and notification conditions, access checks, reporting scores, SCORM manifest parsing and runtime behavior.

Run the LearningPath tests and LpAccessControlTest listed in phpunit.ci.xml.dist against a disposable PostgreSQL test database with the CI fixtures. Verify the persisted percentage after a completed attempt and check that another view cannot contribute to it.

Scope limits include concurrent submissions, full browser playback, end-to-end deletion and migration of the remaining legacy player. These require separate verification before production rollout.
