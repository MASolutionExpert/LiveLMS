# Phase 5.4 plugNmeet admission

The first increment supports admission to an already active room. It is disabled without server configuration. No live provider has been tested. Keep disabled outside an authorized sandbox until real join, moderation, revocation and attendance have been verified.

Set PLUGNMEET_ORIGIN to an HTTPS origin serving both the client and the /auth API, and set PLUGNMEET_API_KEY and PLUGNMEET_API_SECRET through the server secret store. Use a separate provider instance or namespace per environment. Require short-lived single-use join tokens on that server. Exclude query strings and redirect headers from logs and traces. Unset the credentials to disable new admissions. Existing provider connections must be ended on the provider.

A ConferenceMeeting needs serviceProvider plugnmeet, a unique remoteId equal to the pre-provisioned room identifier, an access URL, course, explicit start and end, open status and visibility. Do not reuse rooms across courses. GET /conference/plugnmeet/join/{id} renders a confirmation form. POST checks the CSRF token and repeats access checks before a server-side signed request and a no-store redirect. Only enrolled students and course teachers or members of the exact session/course pair are eligible. Student view suppresses moderation. Group rooms are denied until a group-specific policy is tested.

The CI suite uses a mock HTTP transport and isolated PostgreSQL. It verifies access, schedule, role selection, request signing, invalid responses and provider outage. It does not create rooms or write attendance. A token request cannot demonstrate participation. Remaining work includes protected operator scheduling and administrator configuration, authenticated join and leave events with replay handling, course UI links, and provider sandbox testing with separate instructor and learner accounts.

Protocol references are the [API introduction](https://www.plugnmeet.org/docs/api/intro) and [join endpoint](https://www.plugnmeet.org/docs/api/room/join).
