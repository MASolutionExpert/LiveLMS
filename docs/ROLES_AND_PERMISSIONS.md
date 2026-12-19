# Roles and permissions (2.3)

## Initial organization

| Product actor | Existing assignment | Boundaries enforced or retained |
| --- | --- | --- |
| Super administrator | ROLE_GLOBAL_ADMIN | Retains the existing platform hierarchy. Ordinary ROLE_ADMIN accounts retain course administration but cannot promote themselves to global administrator. |
| Operator | ROLE_SESSION_MANAGER | Session and course assignments in the current portal. Creating a course requires an explicit course:create grant and the creation setting. Delegated creation may not assign another owner. |
| Instructor | ROLE_TEACHER or a course/session teaching assignment | Teaching within a session requires the course to belong to that session and either general coaching or course-specific coaching. The existing platform teacher creation setting remains effective. |
| Learner | ROLE_STUDENT | The platform role alone grants no session membership. Registered course access follows subscription, suspension and prerequisites. Public/open visibility is still supported. |

An operator is a product mapping to the existing session manager. No new database role, grant, account, permission seed or hierarchy change is installed. Other existing profiles remain supported. For a restricted deployment keep manage-all off, use registered visibility and review the course creation and session editing settings before onboarding operators.

## Decisions shared by the backend and legacy entry points

- User::assignedPlatformRoles reads explicit platform assignments. Temporary context, baseline and anonymous roles do not supply permission-matrix grants. Symfony continues to receive contextual roles via getRoles.
- PermissionHelper::courseCreationAccess separates administrators, teachers, delegated roles and denied roles. The capability endpoint and write checks retain limits and approval requirements. Legacy creation checks no longer authorize from a session flag.
- SessionManagerApiScope::includesCourse checks portal membership and the actual session/course pair in one scope. With no session specified, at least one managed session must include the course. Manage-all only expands assignments inside the current portal. The session content editing setting is still required. Read-only course locks and student view take priority over the operator grant. Independent teaching rights are evaluated separately.
- SessionCourseRole resolves the session-specific role for course voting, contextual roles, registration password decisions, student suspension exceptions and coach editing. Direct enrollment, public visibility and base-course teaching rights remain independent.

## Verification and limits

The CI suite includes scoped session API access, global role management, legacy account editing, grant/revocation, creation requests, teacher and learner membership, course voting, legacy session administration, coach tracking, exercise lists and attendance records. Use isolated fixtures only. The existing subtree administrator test is skipped by PHPUnit because CLI does not resolve a real child host. Test that case in a browser before enabling multi-portal operation.

The remaining workflows have separate acceptance criteria. Verify enrollment and course visibility in 2.4, grading and attempt ownership in 2.5, and operator reporting and audit history in 2.7. This change does not install a dedicated operator dashboard, enable OTP, or replace every legacy permission check.

## Persian training panel

The management dashboard opens at /academy. The original /admin/user-add, /admin/course-list and /admin/course-add URLs now serve the new forms. /admin/session-list and /admin/session-add manage independent conferences. An unrestricted global administrator keeps the full interface. Only this administrator can create operators or another global administrator in the panel. Operators create instructors and learners and manage additions to their own courses and independent meetings. Instructors can read their assigned courses and rosters, enter as moderator and end a current class for everyone. Learners can view their enrolled content and enter as participants. New accounts carry a restricted platform profile alongside the existing student baseline. Course teacher status is granted only for the selected course. Existing accounts keep their previous permissions.

Create the instructor first and enter their username when scheduling. Every instructor assigned to a course moderates all its sessions. An independent meeting uses a private registered-only course for its roster and can therefore appear in the full administrator's reports and count toward quotas. All meeting times use Asia/Tehran. Configure plugNmeet or enable the BigBlueButton plugin with an HTTPS host, salt and webhooks before live use. The attendance panel merges completed intervals delivered by provider callbacks for enrolled users. A signed invitation permits viewer access without enrollment only for a running independent conference. Anyone with the link may join until the conference closes. Guests do not have a student attendance record. Room operations are serialized on a single application host.

The CSV format is UTF-8, comma-separated, up to 256 KiB and 100 participants per submission. Use just the username header for a list of existing students. For mixed lists leave all other columns empty on existing rows.

    username,first,last,email,phone
    existing_student,,,,
    new_student,مینا,نمونه,student@example.org,

Distribute the initial passwords privately. Generated passwords are shown once and must be replaced on first sign-in. Credentials expire according to the configured temporary password lifetime, with a 24-hour fallback. The portal must include the fa_IR language. Back up var/upload/academy_prod with the database. Keep it outside the document root and writable by the app. Video storage supports MP4 and WebM, subject to the PHP request and course quota limits.
