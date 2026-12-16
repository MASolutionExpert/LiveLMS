<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

final class Events
{
    public const string USER_CREATED = 'livelms.event.user_created';
    public const string USER_UPDATED = 'livelms.event.user_updated';
    public const string USER_DELETED = 'livelms.event.user_deleted';

    public const string COURSE_CREATED = 'livelms.event.course_created';
    public const string COURSE_DELETED = 'livelms.event.course_deleted';
    public const string COURSE_USER_SUBSCRIPTION_CHECK = 'livelms.event.course_user_subscription_check';

    public const string LOGIN_CREDENTIALS_CHECKED = 'livelms.event.login_credentials_checked';

    public const string SESSION_DELETED = 'livelms.event.session_deleted';
    public const string SESSION_RESUBSCRIPTION = 'livelms.event.session_resubscription';
    public const string LOGIN_CONDITION_CHECKED = 'livelms.event.login_condition_checked';

    public const string MY_STUDENTS_EXERCISE_TRACKING = 'livelms.event.my_students_exercise_tracking';
    public const string MY_STUDENTS_LP_TRACKING = 'livelms.event.my_students_lp_tracking';

    public const string DOCUMENT_ITEM_ACTION = 'livelms.event.document_item_action';
    public const string DOCUMENT_ACTION = 'livelms.event.document_action';
    public const string DOCUMENT_ITEM_VIEW = 'livelms.event.document_item_view';

    public const string LP_CREATED = 'livelms.event.learning_path_created';
    public const string LP_ITEM_VIEWED = 'livelms.event.learning_path_item_viewed';
    public const string LP_ENDED = 'livelms.event.learning_path_ended';

    public const string EXERCISE_QUESTION_ANSWERED = 'livelms.event.question_answered';
    public const string EXERCISE_ENDED = 'livelms.event.exercise_ended';
    public const string EXERCISE_REPORT_ACTION = 'livelms.event.exercise_report_action';

    public const string PORTFOLIO_ITEM_ADDED = 'livelms.event.portfolio_item_added';
    public const string PORTFOLIO_ITEM_EDITED = 'livelms.event.portfolio_item_edited';
    public const string PORTFOLIO_ITEM_VIEWED = 'livelms.event.portfolio_item_viewed';
    public const string PORTFOLIO_ITEM_DELETED = 'livelms.event.portfolio_item_deleted';
    public const string PORTFOLIO_ITEM_VISIBILITY_CHANGED = 'livelms.event.portfolio_item_visibility_changed';
    public const string PORTFOLIO_ITEM_COMMENTED = 'livelms.event.portfolio_item_commented';
    public const string PORTFOLIO_ITEM_HIGHLIGHTED = 'livelms.event.portfolio_item_highlighted';
    public const string PORTFOLIO_DOWNLOADED = 'livelms.event.portfolio_downloaded';
    public const string PORTFOLIO_ITEM_SCORED = 'livelms.event.portfolio_item_scored';
    public const string PORTFOLIO_COMMENT_SCORED = 'livelms.event.portfolio_comment_scored';
    public const string PORTFOLIO_COMMENT_EDITED = 'livelms.event.portfolio_comment_edited';

    public const string NOTIFICATION_CONTENT_FORMATTED = 'livelms_hook_event.notification_content';
    public const string NOTIFICATION_TITLE_FORMATTED = 'livelms_hook_event.notification_title_formatted';

    public const string ADMIN_BLOCK_DISPLAYED = 'livelms.event.admin_block_displayed';
    public const string COURSE_ACCESS_CHECK = 'livelms.course_access_check';

    public const string SIDEBAR_MENU_BUILD = 'livelms.event.sidebar_menu_build';

    public const string ANNOUNCEMENT_CREATED = 'livelms.event.announcement_created';
    public const string ASSIGNMENT_CREATED = 'livelms.event.assignment_created';
    public const string FORUM_POST_PUBLISHED = 'livelms.event.forum_post_published';
    public const string GRADEBOOK_RESULTS_SAVED = 'livelms.event.gradebook_results_saved';
}
