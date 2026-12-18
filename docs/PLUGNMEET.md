# Phase 5.4 plugNmeet admission

Course home supports scheduling and admission for managed and pre-provisioned rooms. It is disabled without server configuration. No live provider has been tested. Keep disabled outside an authorized sandbox until real join, moderation, revocation and attendance have been verified.

Set PLUGNMEET_ORIGIN to an HTTPS origin serving both the client and the /auth API, and set PLUGNMEET_API_KEY and PLUGNMEET_API_SECRET through the server secret store. Use a separate provider instance or namespace per environment. Require short-lived single-use join tokens on that server. Exclude query strings and redirect headers from logs and traces. Unset the credentials to disable new admissions. Existing provider connections must be ended on the provider.

A ConferenceMeeting needs serviceProvider plugnmeet, a unique remoteId equal to the pre-provisioned room identifier, an access URL, course, explicit start and end, open status and visibility. Do not reuse rooms across courses. GET /conference/plugnmeet/join/{id} renders a confirmation form. POST checks the CSRF token and repeats access checks before a server-side signed request and a no-store redirect. Only enrolled students and course teachers or members of the exact session/course pair are eligible. Student view suppresses moderation. Group rooms are denied until a group-specific policy is tested.

The CI suite uses a mock HTTP transport and isolated PostgreSQL. It verifies access, schedule, role selection, request signing, invalid responses and provider outage. The local suite simulates room status and creation without contacting the provider. It does not write attendance. A token request cannot demonstrate participation. Remaining work includes delegated operator permissions and administrator configuration, authenticated join and leave events with replay handling, and provider sandbox testing with separate instructor and learner accounts.

Protocol references are the [API introduction](https://www.plugnmeet.org/docs/api/intro) and [join endpoint](https://www.plugnmeet.org/docs/api/room/join).

## Scheduled rooms

A course teacher or instructor for the matching session can schedule from course home outside student view. The form uses the browser time zone and sends a Unix timestamp and duration (1 to 1440 minutes). Only the server assigns room IDs. Scheduling does not contact the provider. The course and session list requires membership and excludes group rooms and past or closed meetings.

The lms-scheduled- prefix is reserved for LMS-generated identifiers. For these rooms the admission POST checks [activity](https://www.plugnmeet.org/docs/api/room/is-active) and allows only the instructor to [start](https://www.plugnmeet.org/docs/api/room/create) an inactive room. Learners can retry from the waiting page. Recording and file uploads are disabled by default. Room duration rounds up to whole minutes. The LMS checks the exact end time for new admissions. It does not disconnect existing users. Concurrent starts, provider clock behavior, live media and reconnection still require sandbox tests.

Run node tests/scripts/rtlMeetings.mjs with CHROMIUM_PATH set to the Playwright Chromium executable. It mounts the compiled component with simulated HTTP responses in English and Persian. The backend tests exercise real course membership and a simulated provider transport.
