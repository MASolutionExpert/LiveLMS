# Phase 2.8 — Shared course settings and multilingual content

The first extraction covers all direct calls to api_get_course_setting and api_get_filtered_multilingual_HTML_string in CoreBundle/State. Keep both PHP entry points for inherited pages. The new providers use injected services and the explicit Course for the current operation.

## Course settings

CourseSettingReader reads the Doctrine course settings in one query per populated course. Only raw rows are cached. CourseSettingPolicyManager applies platform overrides on every lookup, including category-qualified overrides. The old force flag and the Symfony reset hook invalidate cached course rows. Unknown settings return -1. A quiz manager recipient list retains its comma-separated list semantics.

Exercise generation, daily question limits, course user management, homework notifications and portfolio settings now use this reader. The homework notification uses the course of the submitted publication. The AI question generator reads the ISO code from Course directly. Callers must still enforce authorization before reading a course.

## Multilingual HTML

MultilingualHtml selects editor fragments in document order. Base language takes precedence over regional variants. Hyphens and underscores compare equally. When no language matches, the first translated fragment wins. Unmarked content passes through unchanged. This is a selector. Existing escaping and survey plain-text cleanup remain the responsibility of callers.

The exercise list and survey reports use the current authenticated locale. The legacy function retains its explicit language argument and its existing user lookup. DOM is already required by composer.json.

## Verification and boundary

Use the disposable database procedure in TESTING.md. Run PHPUnit with phpunit.ci.xml.dist and the filter 'CourseSettingReader|MultilingualHtml|GetCourseSettingReads|SurveyScoreAverageReporting', then the complete CI suite. Regenerate the module inventory with python3 tests/scripts/legacy_inventory.py after adding new files to the index.

This change requires no migration. Rebuild the Symfony container when activating updated code. Remaining integrations include plugin discovery, legacy course-copy data, user display helpers and paths for generated documents. Preserve those compatibility boundaries until each consumer has characterization tests.

## Completion of the state-layer extraction

The second pass removes the remaining direct api_* calls from CoreBundle/State. Run php tests/scripts/check-state-legacy.php to scan the PHP tokens in this layer. The check does not claim that every legacy class or transitive dependency has disappeared.

- RuntimeAccess keeps the remembered-authentication requirement and the separate platform and session manager checks. It preserves the legacy session identifiers and portal-specific configuration.
- UserPresentation preserves localized name order, sort order and time formatting. A missing profile ID yields no profile instead of resolving the signed-in user.
- RuntimePaths centralizes path resolution and the OnlyOffice check used by three question handlers. A missing or failing plugin stays unavailable. Existing optional integrations remain supported.
- CourseSnapshot captures a partial copy from the selected course before creating a target. Restore retains collision renaming, reports failed tools and checks for disabled SCORM import. Authorization, destination validation and error reporting stay in the processor.
- Announcement and question handlers read SettingsManager directly. No schema change is needed.

The focused suite exercises role checks, name formatting, path resolution and source capture. A full third-party plugin installation and a complete course restore with external media remain integration checks for later phases.
