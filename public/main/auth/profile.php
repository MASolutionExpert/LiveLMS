<?php
/* For licensing terms, see /license.txt */

$cidReset = true;
require_once __DIR__.'/../inc/global.inc.php';

// The native account controller owns profile editing.
header('Location: '.api_get_path(WEB_PATH).'account/edit');
exit;
