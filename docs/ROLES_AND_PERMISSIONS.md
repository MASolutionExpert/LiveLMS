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
