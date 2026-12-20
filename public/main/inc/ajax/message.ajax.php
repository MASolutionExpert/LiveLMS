<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;

$_dont_save_user_course_access = true;

/**
 * Responses to AJAX calls.
 */
require_once __DIR__.'/../global.inc.php';

$action = $_GET['a'];

switch ($action) {
    case 'send_message':
        api_block_anonymous_users(false);

        $subject = isset($_REQUEST['subject']) ? trim($_REQUEST['subject']) : null;
        $messageContent = isset($_REQUEST['content']) ? trim($_REQUEST['content']) : null;

        if (empty($subject) || empty($messageContent)) {
            echo Display::return_message(get_lang('There was an error while trying to send the message.'), 'error');
            exit;
        }

        $courseId = isset($_REQUEST['course_id']) ? (int) $_REQUEST['course_id'] : 0;
        $sessionId = isset($_REQUEST['session_id']) ? (int) $_REQUEST['session_id'] : 0;

        // Add course info
        if (!empty($courseId)) {
            $courseInfo = api_get_course_info_by_id($courseId);
            if (!empty($courseInfo)) {
                if (empty($sessionId)) {
                    $courseNotification = sprintf(get_lang('This e-mail was sent via course %s'), $courseInfo['title']);
                } else {
                    $sessionInfo = api_get_session_info($sessionId);
                    if (!empty($sessionInfo)) {
                        $courseNotification = sprintf(
                            get_lang('This e-mail was sent via course %s in session %s'),
                            $courseInfo['title'],
                            $sessionInfo['name']
                        );
                    }
                }
                $messageContent .= '<br /><br />'.$courseNotification;
            }
        }

        $recipientId = (int) ($_REQUEST['user_id'] ?? 0);
        $allowedRecipients = Container::getUserRepository()->findUsersToSendMessage(api_get_user_id());
        if (!in_array($recipientId, array_map(static fn ($user): int => (int) $user->getId(), $allowedRecipients), true)) {
            http_response_code(403);
            exit;
        }

        $result = MessageManager::send_message($recipientId, $subject, $messageContent);
        if ($result) {
            echo Display::return_message(get_lang('Your message has been sent.'), 'confirmation');
        } else {
            echo Display::return_message(
                get_lang('There was an error while trying to send the message.'),
                'confirmation'
            );
        }
        break;
    case 'find_users':
        if (api_is_anonymous()) {
            echo '';
            break;
        }
        $userId = api_get_user_id();
        // Close the session as we don't need it any further
        session_write_close();

        $users = Container::getUserRepository()->findUsersToSendMessage(
            $userId,
            $_REQUEST['q'],
            $_REQUEST['page_limit']
        );

        $showEmail = 'true' === api_get_setting('show_email_addresses');
        $return = ['items' => []];

        foreach ($users as $user) {
            $userName = UserManager::formatUserFullName($user, true);

            if ($showEmail) {
                $userName .= " ({$user->getEmail()})";
            }

            $return['items'][] = [
                'text' => $userName,
                'id' => $user->getId(),
            ];
        }
        header('Content-type:application/json');
        echo json_encode($return);
        break;
    default:
        echo '';
}
exit;
