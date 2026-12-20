<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;

$cidReset = true;
require_once __DIR__.'/../inc/global.inc.php';

api_block_anonymous_users(true);

$plugin = PauseTraining::create();

$allow = $plugin->isEnabled();
$allowPauseFormation = 'true' === $plugin->get('allow_users_to_edit_pause_formation');

if (!$allow || false === $allowPauseFormation) {
    api_not_allowed(true);
}

$userId = api_get_user_id();

$userInfo = api_get_user_info($userId);

$justification = '';

$form = new FormValidator('pausetraining');
$form->addHeader($plugin->get_lang('Pause training'));

$extraField = new ExtraField('user');

$return = $extraField->addElements(
    $form,
    $userId,
    [],
    false,
    false,
    ['pause_formation', 'start_pause_date', 'end_pause_date'],
    [],
    [],
    false,
    true
);

$form->addRule(
    ['extra_start_pause_date', 'extra_end_pause_date'],
    get_lang('The first date should be before the end date'),
    'date_compare',
    'lte'
);

$form->addButtonSend(get_lang('Update'));
if ($form->validate()) {
    $values = $form->getSubmitValues(1);
    $values['item_id'] = $userId;

    if (!isset($values['extra_pause_formation'])) {
        $values['extra_pause_formation'] = 0;
    }
    $extraField = new ExtraFieldValue('user');
    $extraField->saveFieldValues($values, true, false, [], [], true);

    Display::addFlash(Display::return_message(get_lang('Update')));
    header('Location: '.api_get_self());
    exit;
}

$content = $form->returnForm();

$tpl = new Template(get_lang('Profile'));

$tpl->assign('content', $content);
$tpl->display_one_col_template();
