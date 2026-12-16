# Security policy

Security is a core engineering requirement for LiveLMS.

## Reporting a vulnerability

Please do not publish exploitable vulnerabilities, credentials, personal data, or proof-of-concept attacks in public issues. Use GitHub's private vulnerability reporting feature for this repository. If private reporting is unavailable, contact the repository maintainers privately through the contact information on the repository owner's GitHub profile.

Include the affected version or commit, impact, prerequisites, and a minimal reproduction where safe. Do not include real user data or production secrets.

## Security expectations

- Enforce authorization on the server for every protected resource and action.
- Protect state-changing requests against CSRF and validate untrusted input.
- Use secure password hashing, session settings, and rate limits for authentication flows.
- Store secrets outside the repository and rotate exposed credentials immediately.
- Apply least privilege to database, filesystem, and service accounts.
- Validate file uploads and prevent path traversal and unsafe content execution.
- Keep dependencies patched and review security advisories.
- Test security boundaries as part of CI.

## Supported versions

During active development, security fixes target the current `main` branch. Supported release branches will be listed here when formal releases begin.
