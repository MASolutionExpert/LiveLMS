# Phase 5.4 plugNmeet admission

Course home supports scheduling and admission for managed and pre-provisioned rooms. It is disabled without server configuration. No live provider has been tested. Keep disabled outside an authorized sandbox until real join, moderation, revocation and attendance have been verified.

Set PLUGNMEET_ORIGIN to an HTTPS origin serving both the client and the /auth API, and set PLUGNMEET_API_KEY and PLUGNMEET_API_SECRET through the server secret store. Use a separate provider instance or namespace per environment. Require short-lived single-use join tokens on that server. Exclude query strings and redirect headers from logs and traces. Unset the credentials to disable new admissions. Existing provider connections must be ended on the provider.

A ConferenceMeeting needs serviceProvider plugnmeet, a unique remoteId equal to the pre-provisioned room identifier, an access URL, course, explicit start and end, open status and visibility. Do not reuse rooms across courses. GET /conference/plugnmeet/join/{id} renders a confirmation form. POST checks the CSRF token and repeats access checks before a server-side signed request and a no-store redirect. Only enrolled students and course teachers or members of the exact session/course pair are eligible. Student view suppresses moderation. Group rooms are denied until a group-specific policy is tested.

The CI suite uses a mock HTTP transport and isolated PostgreSQL. It verifies access, schedule, role selection, request signing, invalid responses and provider outage. The local suite simulates room status and creation without contacting the provider. Admission alone never counts as attendance.

## Administration and attendance

An unrestricted global administrator can use /conference/plugnmeet/settings outside impersonation. Provide PLUGNMEET_CONFIG_KEY (32 random bytes encoded in base64) and PLUGNMEET_ALLOWED_ORIGINS (comma-separated approved HTTPS origins). Persist var/private/{environment}/plugnmeet.enc securely across releases and share it across nodes. Saved settings override environment credentials. Disable in the form when using saved settings. Without a saved file, environment credentials apply. Exclude request bodies and authentication headers from logging. Keep debug and profiling off. Use a provider secret of at least 32 bytes.

An assigned session manager can schedule and review attendance only within the assigned session and its courses. This assignment alone does not grant moderator access. Reports cover the previous 30 days and merge overlapping completed intervals per participant and meeting.

After saving and enabling the integration, use Test saved connection on the plugNmeet card in Administration. This checks isRoomActive with a random probe ID without creating a room. It does not test the media path or callback delivery.

For rooms created by LiveLMS, the server sends metadata.webhook_url using the stored HTTPS portal URL and /conference/plugnmeet/events. Ensure the provider can reach that URL and accepts room-level webhooks. For pre-provisioned rooms configure the HTTPS POST destination on the provider. A non-HTTPS portal does not supply an automatic callback. Validate the following contract against the deployed provider version before enabling. The receiver expects a signed HS256 JWT in Hash-Token or Authorization with issuer matching the API key, expiration and base64 SHA-256 of the raw body. Events participant_joined, participant_left and session_ended need a nonempty string id, createdAt in Unix seconds, room.room_id and room.sid. Participant events also need participant.identity (lms- followed by the user ID) and participant.sid. Replayed connections are deduplicated. End events close open intervals.

Before rollout, use separate instructor and learner accounts in an authorized sandbox. Verify concurrent starts, browser audio/video, moderation, revocation on re-entry, reconnection, signed event delivery and report totals against the provider timeline. Keep the integration disabled until this passes.

Protocol references are the [API introduction](https://www.plugnmeet.org/docs/api/intro) and [join endpoint](https://www.plugnmeet.org/docs/api/room/join).

## Scheduled rooms

A course teacher or instructor for the matching session can schedule from course home outside student view. The form uses the browser time zone and sends a Unix timestamp and duration (1 to 1440 minutes). Only the server assigns room IDs. Scheduling does not contact the provider. The course and session list requires membership and excludes group rooms and past or closed meetings.

The lms-scheduled- prefix is reserved for LMS-generated identifiers. For these rooms the admission POST checks [activity](https://www.plugnmeet.org/docs/api/room/is-active) and allows only the instructor to [start](https://www.plugnmeet.org/docs/api/room/create) an inactive room. Learners can retry from the waiting page. Recording and file uploads are disabled by default. Room duration rounds up to whole minutes. The LMS checks the exact end time for new admissions. It does not disconnect existing users. Concurrent starts, provider clock behavior, live media and reconnection still require sandbox tests.

Run node tests/scripts/rtlMeetings.mjs with CHROMIUM_PATH set to the Playwright Chromium executable. It mounts the compiled component with simulated HTTP responses in English and Persian. The backend tests exercise real course membership and a simulated provider transport.


## LTI alternative

The IMS/LTI client plugin can register an [external plugNmeet tool](https://www.plugnmeet.org/docs/user-guide/lti) at /lti/v1. LtiProvider exposes LiveLMS content to another platform. Neither plugin is needed for the native API flow documented here. Do not mix separate LTI launches into attendance totals without a verified mapping of meeting and participant IDs.
