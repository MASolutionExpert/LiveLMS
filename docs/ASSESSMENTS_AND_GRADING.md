# Assessments and grading (2.5)

## Runtime writes

The Symfony runtime answer, upload and finish processors use AttemptWriter. Each transaction selects the incomplete attempt for the authenticated learner, quiz, course and exact session context under a PostgreSQL write lock. A draft can complete before a finish. Once the finish commits, a waiting draft or repeated finish no longer matches the incomplete row and receives the existing not-found response. A repeated finish does not issue another notification or certificate. The client should reload the result if it loses the original response.

Lock scope is one attempt. Filesystem writes and remote mail delivery are outside PostgreSQL rollback guarantees. Certificates and notifications run after the finish transaction. This mechanism does not claim exactly-once delivery or protect unrelated legacy writers.

## Scoring and review

- AttemptQuestionIds reads comma and semicolon lists, preserves first occurrence order and removes duplicates. Display paths ignore invalid tokens. Scoring rejects malformed identifiers and missing quiz relations before modifying marks.
- Finish normalizes reached questions for adaptive and direct feedback modes. Finish and explicit regrading use the same scoreAttempt logic. It reads question relations, answer rows, keys and options in batches. Loading these four sets no longer issues three queries per question. Question-specific helpers may still perform additional reads.
- Preserve the quiz negative-mark setting, per-format weights and maximum fallback. Manual questions retain their marks and comments. Finish queues them for correction. Regrading retains only outstanding reviews. Automatic marking leaves the stored answer time intact. The legacy fill-blank representation still carries per-blank feedback.
- Regrading an active attempt is refused. Explicit individual and bulk regrade operations persist an exercise_regraded event in track_e_default with actor, timestamp, course, session, quiz, attempt, scorer version, previous and new totals and pending count. Score and audit entry are flushed together. No answer text or key is copied into this event. This is a score history, not a complete archive of historical question versions.
- Calculated questions retain the existing formula interpreter and retry limit. Invalid combinations cannot print diagnostics into an API response. An invalid definition must fail before replacing saved variations.

## Acceptance checks

Use the isolated PostgreSQL procedure in TESTING.md. CI includes scoring formats, calculated question editing and submission, repeated finish and late answer, attempt limits, pending correction scope, manual grading, regrading, question bank operations, answer visibility, file access and gradebook weighting.

For a concurrency check, use a synthetic incomplete attempt and two independent connections in a disposable database. Hold the first AttemptWriter callback while the second starts, complete and flush the first, then verify the second cannot enter its callback and exactly one score persists. This small check does not measure throughput. Before production, test representative simultaneous submissions, file storage failures, actual delivery and certificates, and end-to-end RTL workflows. No schema migration or production installation is required for 2.5.

## Concurrent launch

The runtime start processor acquires a transaction-scoped PostgreSQL advisory lock keyed by course and learner before the resume lookup and attempt limits. This also serializes the daily question budget across quizzes in that course. The first request inserts and commits before sending the start notification. The next request resumes the matching attempt. Independent learners have different lock keys. The existing AttemptWriter row lock still handles finish and answer writes.

See the two-browser procedure in LEARNING_PATHS.md. To widen the race in a disposable cluster, a temporary BEFORE INSERT trigger on track_e_exercises delayed insertion by two seconds. Before the fix both sessions created separate IDs. After the fix both received one ID, one finish succeeded and the duplicate received 404. The delay is a test fixture only.
