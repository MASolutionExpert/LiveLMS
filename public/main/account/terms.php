<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Enums\ActionIcon;

$cidReset = true;

require_once __DIR__.'/../inc/global.inc.php';

if ('true' !== api_get_setting('allow_terms_conditions')) {
    api_not_allowed(true);
}

api_block_anonymous_users();

$language = api_get_language_isocode();
$language = api_get_language_id($language);
$term = LegalManager::get_last_condition($language);

if (!$term) {
    // look for the default language
    $language = api_get_setting('platformLanguage');
    $language = api_get_language_id($language);
    $term = LegalManager::get_last_condition($language);
}

$termExtraFields = new ExtraFieldValue('terms_and_condition');
$values = $termExtraFields->getAllValuesByItem($term['id']);
foreach ($values as $value) {
    if (!empty($value['value'])) {
        $term['content'] .= '<h3>'.get_lang($value['display_text']).'</h3><br />'.$value['value'].'<br />';
    }
}

$term['date_text'] = get_lang('Publication date').': '.
    api_get_local_time(
        $term['date'],
        null,
        null,
        false,
        true,
        true
    );

$tpl = new Template(null);

$actions = Display::url(
    Display::getMdiIcon(ActionIcon::BACK, 'ch-tool-icon', null, ICON_SIZE_MEDIUM, get_lang('Back')),
    api_get_path(WEB_CODE_PATH).'account/personal_data.php'
);

$tpl->assign('actions', Display::toolbarAction('toolbar', [$actions]));

$tpl->assign('content', $term['content'] ?? '');
$tpl->display_one_col_template();
