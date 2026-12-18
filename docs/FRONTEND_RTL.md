# Phase 3 frontend consolidation and RTL

The Vue reporting and activity views share BaseTableRegion. Supply a translated label and place a native table inside the slot. The region owns horizontal overflow, keyboard focus and the focus outline. Keep durations isolated in LTR and inherit the page direction for surrounding labels. The existing i18n module owns the document direction.

## Regression checks

From the repository root run `node tests/scripts/rtlReview.mjs`, then `node tests/scripts/rtlReporting.mjs` with Playwright Chromium installed or CHROMIUM_PATH set to a local Chromium executable.

The raw `node tests/scripts/check-rtl-classes.cjs assets/vue` inventory intentionally exits 1 on any physical match. The review test compares each path and matched source line, including multiplicity, against rtlReviewed.json. Inspect each change before editing that list. Never refresh it blindly.

- LpRuntime and BaseTinyEditor use physical viewport coordinates for menus or editor offsets.
- LpRuntime (two overlays), LpImpressRuntime, LpCardItem and AttendanceSheetList pair the physical midpoint with a negative horizontal translation.
- ExerciseQuestionEditorView anchors the hotspot overlay to image coordinates.
- AdminBlockExtraContent uses PrimeVue Divider's right option, which maps to flex-end and already follows writing direction.

Chromium mounts the learner table and timer templates with sample data, the shared region template, and class probes for sidebar indentation and reporting group borders. Check both directions at 320, 360, 768 and 1280 pixels. Mobile checks force a wide table and use keyboard scrolling. This fixture does not exercise login, API traffic or whole-page navigation. Keep authenticated Persian mobile journeys and external embeds in the pre-release checks. The Vue scanner does not cover every legacy Twig or plugin stylesheet.

## Phase 4 starting inventory

At the phase 3 handoff, 57 tracked public/plugin directories have a plugin.php entry point. This counts source files only. Determine enablement separately on an isolated installation. Recount with `git ls-files 'public/plugin/*/plugin.php'`. The manifests declare 92 runtime and 41 development JavaScript entries, and 144 Composer requirements plus 17 development requirements, including platform constraints.

1. Record each plugin's required services, external credentials, migrations, asset hooks and whether the product uses it. Start with Bbb, Zoom, Teams and Onlyoffice for class entry and document workflows.
2. Exercise course data exchange through H5pImport, ImsLti, LtiProvider and XApi with synthetic records. Check permission boundaries, grade return and RTL embedding before retaining or upgrading integrations.
3. Review locked Composer and Yarn advisories and compatibility against the platform baseline in AGENTS.md. Record keep, upgrade or defer decisions with evidence in TESTING.md. Verify immutable builds, rollback and the full backend suite before publication. Source presence alone does not establish operational readiness.
