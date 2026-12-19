<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;
use LiveLMS\CoreBundle\Helpers\LanguageHelper;
use LiveLMS\CoreBundle\Helpers\ScimHelper;
use LiveLMS\CoreBundle\Installer\InstallerDatabase;
use LiveLMS\CoreBundle\Installer\InstallerEnvironment;
use LiveLMS\CoreBundle\Installer\InstallerDomain;
use LiveLMS\CoreBundle\Installer\MigrationHistoryRecorder;
use LiveLMS\CoreBundle\Installer\InstallerGate;
use LiveLMS\CoreBundle\Installer\InstallerState;
use LiveLMS\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session as HttpSession;
use Symfony\Component\Translation\Loader\PoFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * LiveLMS installation.
 *
 * As seen from the user, the installation proceeds in 6 steps.
 * The user is presented with several pages where he/she has to make choices
 * and/or fill in data.
 *
 * The aim is, as always, to have good default settings and suggestions.
 *
 * @todo reduce high level of duplication in this code
 * @todo (busy) organise code into functions
 */
$originalDisplayErrors = ini_get('display_errors');
$originalMemoryLimit = ini_get('memory_limit');

ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('memory_limit', -1);
ini_set('max_execution_time', 0);
error_reporting(-1);

/*
 * PCRE JIT probe. PHP compiles regular expressions to machine code (pcre.jit=1, the default), which needs memory that
 * is both writable and executable. Some servers forbid it (SELinux, systemd's MemoryDenyWriteExecute, hardened kernels,
 * containers), and PHP then emits "Allocation of JIT memory failed" the first time a regular expression is used.
 * Symfony's error handler turns that warning into an exception and the installer ends in an HTTP 500 error, so it is
 * detected here, before anything else uses a regular expression, to explain how to solve it.
 */
$pcreJitError = null;
set_error_handler(static function (int $errno, string $errstr) use (&$pcreJitError): bool {
    if (false !== stripos($errstr, 'JIT')) {
        $pcreJitError = $errstr;

        return true;
    }

    return false;
});
preg_match('/^(?:ab|cd)+\d{2}$/u', 'abcd12');
restore_error_handler();

if (null !== $pcreJitError) {
    $docUrl = 'https://www.php.net/manual/en/pcre.configuration.php#ini.pcre.jit';
    $steps = [
        'Disable PCRE JIT (simplest, regular expressions are just a bit slower)' => [
            'In php.ini, for both the web server and the command line: pcre.jit = 0',
            'or in an Apache virtual host: php_admin_value pcre.jit 0',
            'or in a PHP-FPM pool file: php_admin_value[pcre.jit] = 0',
            'Then restart the web server (or PHP-FPM).',
        ],
        'Allow PHP to allocate executable memory (keeps PCRE JIT, which is faster)' => [
            'systemd: remove MemoryDenyWriteExecute=yes from the service, or set MemoryDenyWriteExecute=no in a drop-in file '
                .'(systemctl show apache2 -p MemoryDenyWriteExecute tells you), then reload systemd and restart the service.',
            'SELinux: setsebool -P httpd_execmem 1',
            'Containers and other sandboxes: use a security profile that does not forbid executable memory mappings.',
        ],
    ];

    if ('cli' === PHP_SAPI) {
        fwrite(STDERR, "PCRE JIT is not allowed on this server: $pcreJitError\n");
        foreach ($steps as $title => $lines) {
            fwrite(STDERR, "\n$title\n  - ".implode("\n  - ", $lines)."\n");
        }
        fwrite(STDERR, "\nSee $docUrl\n");

        exit(1);
    }

    $e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        .'<title>LiveLMS installation - PCRE JIT is not allowed</title>'
        .'<style>body{font-family:Arial,sans-serif;background:#f4f6f8;color:#222;margin:0;padding:2rem}'
        .'main{max-width:46rem;margin:0 auto;background:#fff;border-radius:8px;padding:1.5rem 2rem;box-shadow:0 1px 4px rgba(0,0,0,.15)}'
        .'h1{font-size:1.4rem;margin-top:0}code,pre{background:#eef1f4;border-radius:4px;padding:.1rem .35rem}'
        .'pre{padding:.6rem;white-space:pre-wrap}li{margin:.3rem 0}.err{border-left:4px solid #c0392b;padding:.4rem .8rem;background:#fdf1f0}</style></head><body><main>'
        .'<h1>The installation cannot start: PCRE JIT is not allowed on this server</h1>'
        .'<p>PHP speeds up regular expressions by compiling them to machine code (PCRE JIT). That needs the permission to '
        .'allocate executable memory, and this server does not give it to PHP. PHP reported:</p>'
        .'<p class="err">'.$e($pcreJitError).'</p>'
        .'<p>LiveLMS cannot work around this by itself. Solve it in one of the two following ways, then reload this page:</p>';
    $n = 1;
    foreach ($steps as $title => $lines) {
        echo '<h2 style="font-size:1.1rem">'.$n++.'. '.$e($title).'</h2><ul>';
        foreach ($lines as $line) {
            echo '<li>'.$e($line).'</li>';
        }
        echo '</ul>';
    }
    echo '<p>See the <a href="'.$e($docUrl).'" target="_blank" rel="noopener">PHP documentation about pcre.jit</a>.</p>'
        .'</main></body></html>';

    exit;
}

require_once __DIR__.'/../../../vendor/autoload.php';

$httpsDomain = InstallerDomain::state('ready', InstallerDomain::configuration());
if ($httpsDomain) {
    if (!InstallerDomain::proxied($_SERVER, $httpsDomain)) {
        // Never forward an HTTP POST containing database or administrator credentials.
        header('Location: https://'.$httpsDomain.'/main/install/index.php', true, 303);
        exit;
    }
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['SERVER_PORT'] = '443';
    ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
}

define('SYSTEM_INSTALLATION', 1);
define('INSTALL_TYPE_UPDATE', 'update');
define('FORM_FIELD_DISPLAY_LENGTH', 40);
define('DATABASE_FORM_FIELD_DISPLAY_LENGTH', 25);
define('MAX_FORM_FIELD_LENGTH', 80);

api_check_php_version();
ob_implicit_flush();
ini_set('display_errors', '0');

// Create .env file
/*$envFile = api_get_path(SYMFONY_SYS_PATH).'.env';
if (file_exists($envFile)) {
    echo "LiveLMS is already installed. File $envFile exists.";
    exit;
}*/

// Defaults settings
putenv('APP_LOCALE=en_US');
putenv('APP_ENCRYPT_METHOD="bcrypt"');
putenv('DATABASE_HOST=');
putenv('DATABASE_PORT=');
putenv('DATABASE_NAME=');
putenv('DATABASE_USER=');
putenv('DATABASE_PASSWORD=');
putenv('APP_ENV=prod');
putenv('APP_DEBUG=0');

session_start();

Container::$session = new HttpSession();

require_once 'install.lib.php';

$envFile = api_get_path(SYMFONY_SYS_PATH).'.env';
$versionInfo = require __DIR__.'/version.php';
$installerVersion = $versionInfo['new_version'] ?? null;

// The wizard has no authentication of its own, so it stays reachable only while it
// still has work to do: a fresh install, a half-installed instance, or an installed
// PostgreSQL platform with pending V320 forward migrations.
if (isInstallerLocked()) {
    $lockedState = resolveInstallerState();
    $needsUpgradeFlag = InstallerState::UpgradeNotAuthorised === $lockedState;
    $needsRecoveryFlag = InstallerState::RecoveryNotAuthorised === $lockedState;
    $unsupportedLegacySchema = InstallerState::UnsupportedLegacySchema === $lockedState;

    header('HTTP/1.1 409 Conflict');
    echo '<!doctype html><meta charset="utf-8">';
    $title = 'LiveLMS already installed';
    if ($needsUpgradeFlag) {
        $title = 'Upgrade not enabled';
    } elseif ($needsRecoveryFlag) {
        $title = 'Installer unavailable';
    } elseif ($unsupportedLegacySchema) {
        $title = 'Unsupported database schema';
    }
    echo '<title>'.$title.'</title>';
    echo '<div style="font-family:system-ui;max-width:760px;margin:64px auto;padding:24px;border:1px solid #e5e7eb;border-radius:12px">';

    if ($needsUpgradeFlag) {
        echo '<h1>No '.InstallerGate::UPGRADE_FLAG_FILE.' found in the project root</h1>';
        echo '<p>This platform has pending migrations, but the upgrade is not enabled yet.</p>';
        echo '<p>Create an empty <code>'.InstallerGate::UPGRADE_FLAG_FILE.'</code> file next to';
        echo ' <code>.env</code>, then reload this page. The installer deletes it once the upgrade';
        echo ' is over.</p>';
    } elseif ($needsRecoveryFlag) {
        echo '<h1>The installer is unavailable</h1>';
        echo '<p>LiveLMS is installed and the installer cannot run right now.</p>';
        echo '<p>Check the server and its database connection, then reload this page.</p>';
    } elseif ($unsupportedLegacySchema) {
        echo '<h1>This database schema is not supported by this PostgreSQL-only build</h1>';
        echo '<p>In-place upgrades from legacy or MySQL-based LiveLMS schemas are not available in this distribution.</p>';
        echo '<p>Configure a new, empty PostgreSQL database to perform a clean installation. Existing data must be migrated separately.</p>';
    } else {
        echo '<h1>LiveLMS is already installed</h1>';
        echo '<p>The install wizard is disabled because the platform is already installed and up-to-date.</p>';
        echo '<p>If an upgrade is pending, run <code>php bin/console doctrine:migrations:status</code> to check it.';
        echo ' An installation that predates the migration metadata seeding needs its migration';
        echo ' history recorded once, from the Health check block of the administration page.</p>';
        echo '<p>If you need a fresh install, set <code>APP_INSTALLED=0</code> or remove <code>.env</code> first.</p>';
    }

    echo '</div>';
    exit;
}

if (InstallerState::FreshInstall === resolveInstallerState() && InstallerDomain::configuration()
    && !$httpsDomain && !isset($_GET['activateDomain'])
    && array_intersect(['step2_install', 'step2', 'step3', 'step4', 'step5', 'step6'], array_keys($_POST))) {
    http_response_code(409);
    exit('Enable HTTPS in step 2 before submitting installation settings.');
}

if (isset($_GET['activateDomain'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    if ('POST' !== $_SERVER['REQUEST_METHOD'] || InstallerState::FreshInstall !== resolveInstallerState()
        || !isset($_SESSION['domain_csrf']) || !hash_equals($_SESSION['domain_csrf'], $_SERVER['HTTP_X_DOMAIN_TOKEN'] ?? '')
        || !is_string($_POST['domain'] ?? null)) {
        http_response_code(403);
        echo '{"status":"forbidden"}';
        exit;
    }
    session_write_close();
    try {
        $result = InstallerDomain::activate($_POST['domain']);
        echo json_encode(['status' => $result, 'domain' => 'ready' === $result ? InstallerDomain::normalize($_POST['domain']) : null]);
    } catch (Throwable) {
        echo '{"status":"unavailable"}';
    }
    exit;
}

$httpRequest = Request::createFromGlobals();
$installationLanguage = 'en_US';

// Request::get() is deprecated since symfony/http-foundation 7.4; check the
// bags directly in the same attributes -> query -> request priority order.
$langParam = $httpRequest->attributes->get('language_list')
    ?? $httpRequest->query->get('language_list')
    ?? $httpRequest->request->get('language_list');
if ($langParam !== null && $langParam !== '') {
    $search = ['../', '\\0'];
    $candidate = str_replace($search, '', urldecode($langParam));
    // Accept only a locale-shaped value. This value reaches the Symfony
    // Translator, which throws Invalid "<value>" locale verbatim into the PHP
    // error log for anything else; reflecting attacker text (e.g. inline PHP)
    // there is the write half of a log-poisoning chain. Fall back to the
    // default rather than pass an unvalidated locale through.
    $installationLanguage = 1 === preg_match('/^[A-Za-z0-9_-]{1,32}$/', $candidate)
        ? $candidate
        : 'en_US';
    LiveLMSSession::write('install_language', $installationLanguage);
} elseif (LiveLMSSession::has('install_language')) {
    $installationLanguage = LiveLMSSession::read('install_language');
} else {
    $installationLanguage = detectBrowserLanguage($httpRequest);
}

// Set translation
$translator = new Translator($installationLanguage);
$translator->addLoader('po', new PoFileLoader());

$translationsPath = api_get_path(SYMFONY_SYS_PATH).'translations/';
$baseInstallationLanguage = explode('_', $installationLanguage, 2)[0];
$langResourceCandidates = array_unique([
    $translationsPath.'messages.'.$installationLanguage.'.po',
    $translationsPath.'messages.'.$baseInstallationLanguage.'.po',
]);

foreach ($langResourceCandidates as $langResourceFile) {
    if (file_exists($langResourceFile)) {
        $translator->addResource('po', $langResourceFile, $installationLanguage);
        break;
    }
}

Container::$translator = $translator;

// The function api_get_setting() might be called within the installation scripts.
// We need to provide some limited support for it through initialization of the
// global array-type variable $_setting.
$_setting = [
    'platform_charset' => 'UTF-8',
    'server_type' => 'production', // 'production' | 'test'
    'permissions_for_new_directories' => '0770',
    'permissions_for_new_files' => '0660',
    'stylesheets' => 'livelms',
];

$encryptPassForm = 'bcrypt';
$urlAppendPath = '';
$urlForm = '';
$pathForm = '';
$emailForm = '';
$dbHostForm = '/var/run/postgresql';
$dbUsernameForm = 'livelms_app';
$dbPassForm = '';
$dbNameForm = 'livelms';
$dbPortForm = InstallerDatabase::DEFAULT_POSTGRESQL_PORT;
$dbDriverForm = InstallerDatabase::POSTGRESQL;
$allowSelfReg = 'approval';
$allowSelfRegProf = 1;
$adminLastName = get_lang('Doe');
$adminFirstName = get_lang('John');
$loginForm = 'admin';
$passForm = '';
$institutionUrlForm = 'https://github.com/MASolutionExpert/LiveLMS';
$languageForm = $installationLanguage;
$campusForm = 'My campus';
$educationForm = 'Albert Einstein';
$adminPhoneForm = '(000) 001 02 03';
$institutionForm = 'My Organisation';
$timezoneForm = getInstallerDefaultTimezone();
$session_lifetime = 360000;
$installationGuideLink = '../../documentation/installation_guide.html';
$mailerFromEmail = $_POST['mailerFromEmail'] ?? '';
$mailerFromName = $_POST['mailerFromName'] ?? '';
$mailerDsn = $_POST['mailerDsn'] ?? ($_POST['mailer_dsn'] ?? '');

// Setting the error reporting levels.
error_reporting(E_ALL);

// Fresh-install defaults; legacy configuration upgrades are not supported here.
$upgradeFromVersion = [
    '1.11.0',
    '1.11.1',
    '1.11.2',
    '1.11.4',
    '1.11.6',
    '1.11.8',
    '1.11.10',
    '1.11.11',
    '1.11.12',
    '1.11.14',
    '1.11.16',
    '1.11.18',
    '1.11.20',
    '1.11.22',
    '1.11.24',
    '1.11.26',
    '1.11.28',
    '1.11.30',
    '1.11.32',
    '1.11.34',
    '1.11.36',
    '1.11.38',
    '1.11.40',
    // Not released yet: security fixes planned for the 1.11 branch.
    '1.11.42',
];

$my_old_version = '';
if (empty($tmp_version)) {
    $tmp_version = get_config_param('system_version');
}

if (!empty($_POST['old_version'])) {
    $my_old_version = $_POST['old_version'];
} elseif (!empty($tmp_version)) {
    $my_old_version = $tmp_version;
}

$versionData = require __DIR__.'/version.php';
$new_version = $versionData['new_version'];

// A protection measure for already installed systems.
/*if (isAlreadyInstalledSystem()) {
    echo 'Portal already installed';
    exit;
}*/

/* STEP 1 : INITIALIZES FORM VARIABLES IF IT IS THE FIRST VISIT */
$badUpdatePath = false;
$upgradeNotAuthorised = false;
$emptyUpdatePath = true;
$proposedUpdatePath = '';

if (!empty($_POST['updatePath'])) {
    $proposedUpdatePath = $_POST['updatePath'];
}

$checkMigrationStatus = [];
$isUpdateAvailable = isUpdateAvailable();

// A modern upgrade is recognised from the schema. isInstallerLocked() above already
// refused an installed platform with no pending migration, so reaching this point with
// a 2.x schema means an upgrade is due.
$isModernUpdate = false;

if ($isUpdateAvailable) {
    try {
        $isModernUpdate = InstallerGate::isModernSchema(Database::getManager()->getConnection());
    } catch (\Throwable $e) {
        error_log('Installer: Could not inspect the source database schema: '.$e->getMessage());
    }
}

if ($isModernUpdate && empty($proposedUpdatePath)) {
    // LiveLMS 2.x already stores DB configuration in .env and its 2.x schema no
    // longer needs the 1.11 source-tree path. Keep the active update tree as the
    // path so the wizard can continue without asking for a legacy directory.
    $proposedUpdatePath = api_add_trailing_slash(api_get_path(SYMFONY_SYS_PATH));
    $emptyUpdatePath = false;
}

if ($isModernUpdate) {
    $existingEncryptMethod = get_config_param('password_encryption', $proposedUpdatePath);
    if (is_string($existingEncryptMethod) && '' !== trim($existingEncryptMethod)) {
        $encryptPassForm = trim($existingEncryptMethod);
    }
}

// Step2.vue intentionally navigates to this GET URL for the upgrade action.
// Normalize it into the same internal state as the historical POST flow.
if ('step2_update_8' === ($_GET['step'] ?? '')) {
    $_POST['step2_update_8'] = '1';
    $_POST['updatePath'] = $proposedUpdatePath;
    $_POST['old_version'] = $my_old_version;
}

if (isset($_POST['step2_install']) || isset($_POST['step2_update_8']) || isset($_POST['step2_update_6'])) {
    if (isset($_POST['step2_install'])) {
        $installType = 'new';
        $_POST['step2'] = 1;
    } else {
        $installType = 'update';

        // An upgrade needs a deliberate act on the server, because these endpoints carry
        // no authentication. Ask for it here, before the database form: step 4 writes
        // .env, and from that request on the gate treats this platform as installed and
        // refuses the wizard without the flag file.
        $upgradeNotAuthorised = !InstallerGate::isUpgradeAuthorised(api_get_path(SYMFONY_SYS_PATH));

        if (!$upgradeNotAuthorised && isset($_POST['step2_update_8'])) {
            $emptyUpdatePath = false;
            $proposedUpdatePath = api_add_trailing_slash(empty($_POST['updatePath']) ? api_get_path(SYMFONY_SYS_PATH) : $_POST['updatePath']);

            if (file_exists($proposedUpdatePath)) {
                // Recompute from the path just submitted rather than trusting $my_old_version:
                // that value was derived earlier from the stale 'old_version' hidden field (echoed
                // back from the previous, path-less render), which otherwise silently overrides the
                // correct detection for this submission.
                $detectedOldVersion = get_config_param('system_version', $proposedUpdatePath);
                $isLegacy111Update = 1 === preg_match('/^1\.11\.\d+$/', (string) $detectedOldVersion);
                if ($isLegacy111Update || $isModernUpdate) {
                    $_POST['step2'] = 1;
                    $my_old_version = $detectedOldVersion;
                } else {
                    $badUpdatePath = true;
                }
            } else {
                $badUpdatePath = true;
            }
        }
    }
} elseif (isset($_POST['step1'])) {
    $_POST['updatePath'] = '';
    $installType = $_GET['installType'] ?? '';
    $updateFromConfigFile = '';
    unset($_GET['running']);
} else {
    $installType = $_GET['installType'] ?? '';
    $updateFromConfigFile = $_GET['updateFromConfigFile'] ?? false;
}

$showEmailNotCheckedToStudent = 1;
$userMailCanBeEmpty = null;
$checkEmailByHashSent = null;

if (!isset($_GET['running'])) {
    // Extract the path to append to the url if LiveLMS is not installed on the web root directory.
    $urlAppendPath = api_remove_trailing_slash(api_get_path(REL_PATH));
    $urlForm = api_get_path(WEB_PATH);
    $pathForm = api_get_path(SYS_PATH);
    $emailForm = 'webmaster@localhost';
    if (!empty($_SERVER['SERVER_ADMIN'])) {
        $emailForm = $_SERVER['SERVER_ADMIN'];
    }
    $email_parts = explode('@', $emailForm);
    if (isset($email_parts[1]) && 'localhost' === $email_parts[1]) {
        $emailForm .= '.localdomain';
    }

    $loginForm = 'admin';
    // LIVELMS_INSTALLER_DEFAULT_ADMIN_PASSWORD is a server-side-only escape
    // hatch for automated test installs (set via Apache's SetEnv in the
    // CI-only .github/gh-apache vhost, never reachable via any request
    // parameter) so a deterministic admin password can be asserted
    // afterward instead of an unpredictable generated one. Checks $_SERVER
    // as well as getenv(): under mod_php specifically, getenv() doesn't
    // reliably see values Apache sets via SetEnv, while $_SERVER does.
    // Falls back to the normal random generation whenever neither is set,
    // i.e. for every real install.
    $defaultAdminPassword = getenv('LIVELMS_INSTALLER_DEFAULT_ADMIN_PASSWORD');
    if (false === $defaultAdminPassword || '' === $defaultAdminPassword) {
        $defaultAdminPassword = $_SERVER['LIVELMS_INSTALLER_DEFAULT_ADMIN_PASSWORD'] ?? '';
    }
    $passForm = '' !== $defaultAdminPassword ? $defaultAdminPassword : api_generate_password(12, false);
    $institutionUrlForm = 'https://github.com/MASolutionExpert/LiveLMS';
    $checkEmailByHashSent = 0;
    $userMailCanBeEmpty = 1;
    $allowSelfReg = 'approval';
    $allowSelfRegProf = 1; //by default, a user can register as teacher (but moderation might be in place)
    if (!empty($_GET['profile'])) {
        $installationProfile = htmlentities($_GET['profile']);
    }
} else {
    // Walk the leaves only: trim() throws a TypeError on the intermediate arrays
    // that a nested input such as a[b][c] produces.
    array_walk_recursive($_POST, static function (&$val): void {
        if (is_string($val)) {
            $val = trim($val);
        }
    });

    foreach ($_POST as $key => $val) {
        $GLOBALS[$key] = $val;
    }
}

$canonical = InstallerDomain::state('ready', InstallerDomain::configuration());
if ($canonical && 'update' !== $installType) {
    $urlForm = 'https://'.$canonical.'/';
}

// Only a PHP timezone identifier may reach the settings table.
if (!is_string($timezoneForm) || !isValidInstallerTimezone($timezoneForm)) {
    $timezoneForm = getInstallerDefaultTimezone();
}

/* NEXT STEPS IMPLEMENTATION */
$total_steps = 7;
$current_step = 1;
if (!$_POST) {
    $current_step = 1;
} elseif ($httpRequest->request->get('language_list') || !empty($_POST['step1']) || ((isset($_POST['step2_update_8']) || isset($_POST['step2_update_6'])) && ($emptyUpdatePath || $badUpdatePath || $upgradeNotAuthorised))) {
    $current_step = 2;
} elseif (!empty($_POST['step2']) || (isset($_POST['step2_update_8']) || isset($_POST['step2_update_6']))) {
    $current_step = 3;
} elseif (isset($_POST['step3'])) {
    $current_step = 4;
} elseif (isset($_POST['step4'])) {
    $current_step = 5;
} elseif (isset($_POST['step5'])) {
    $current_step = 6;
} elseif (isset($_POST['step6'])) {
    $current_step = 7;
}

error_log("Step: $current_step");

if (empty($installationProfile)) {
    $installationProfile = '';
    if (!empty($_POST['installationProfile'])) {
        $installationProfile = htmlentities($_POST['installationProfile']);
    }
}

$institutionUrlFormResult = '';
$institutionUrlFormResult = $institutionUrlForm;

$stepData = [];

// PostgreSQL is the only supported database platform.
$dbDriverForm = InstallerDatabase::POSTGRESQL;
if (InstallerDatabase::POSTGRESQL === $dbDriverForm && (int) $dbPortForm <= 0) {
    $dbPortForm = InstallerDatabase::DEFAULT_POSTGRESQL_PORT;
}

if (isset($_POST['step2'])) {
    // STEP 3 : LICENSE
    $current_step = 3;
    $stepData = display_license_agreement();
} elseif (isset($_POST['step3'])) {
    $current_step = 4;
    // STEP 4: PostgreSQL connection settings
    $stepData = display_database_settings_form(
        $installType,
        $dbHostForm,
        $dbUsernameForm,
        $dbPassForm,
        $dbNameForm,
        (int) $dbPortForm
    );
} elseif (isset($_POST['step4'])) {
    $current_step = 5;
    // STEP 5 : CONFIGURATION SETTINGS
    if ('update' === $installType) {
        // Create .env file
        $envFile = api_get_path(SYMFONY_SYS_PATH) . '.env';
        $distFile = api_get_path(SYMFONY_SYS_PATH) . '.env.dist';
        $params = [
            '{{DATABASE_HOST}}' => $dbHostForm,
            '{{DATABASE_PORT}}' => $dbPortForm,
            '{{DATABASE_NAME}}' => $dbNameForm,
            '{{DATABASE_USER}}' => $dbUsernameForm,
            '{{DATABASE_PASSWORD}}' => $dbPassForm,
            '{{APP_INSTALLED}}' => 1,
            '{{APP_ENCRYPT_METHOD}}' => $encryptPassForm,
            '{{APP_SECRET}}' => generateRandomToken(),
            '{{DB_MANAGER_ENABLED}}' => '0',
            '{{SOFTWARE_NAME}}' => 'LiveLMS',
            '{{SOFTWARE_URL}}' => $institutionUrlForm,
            '{{DENY_DELETE_USERS}}' => '0',
            '{{HOSTING_TOTAL_SIZE_LIMIT}}' => '0',
            '{{THEME_FALLBACK}}' => 'livelms',
            '{{PACKAGER}}' => 'livelms',
            '{{DEFAULT_TEMPLATE}}' => 'default',
            '{{ADMIN_LIVELMS_ANNOUNCEMENTS_DISABLE}}' => '0',
            '{{SCIM_TOKEN}}' => ScimHelper::createToken(),
        ];
        error_log('Update env file');
        updateEnvFile($distFile, $envFile, $params);
        clearInstallerDatabaseOverrides($envFile);
        (new Dotenv())->load($envFile);

        $db_name = $dbNameForm;
        connectToDatabase(
            $dbHostForm,
            $dbUsernameForm,
            $dbPassForm,
            $dbNameForm,
            $dbPortForm
        );
        $manager = Database::getManager();

        try {
            $detectedDbServerVersion = getInstallerDatabaseServerVersion($manager->getConnection());
            if (is_string($detectedDbServerVersion) && '' !== trim($detectedDbServerVersion)) {
                setEnvDatabaseServerVersion($envFile, trim($detectedDbServerVersion));
            }
        } catch (\Throwable $e) {
            error_log('Could not detect DB server version: ' . $e->getMessage());
        }

        $tmp = get_config_param_from_db('platformLanguage');
        if (!empty($tmp)) {
            $languageForm = $tmp;
        }

        $tmp = get_config_param_from_db('emailAdministrator');
        if (!empty($tmp)) {
            $emailForm = $tmp;
        }

        $tmp = get_config_param_from_db('administratorName');
        if (!empty($tmp)) {
            $adminFirstName = $tmp;
        }

        $tmp = get_config_param_from_db('administratorSurname');
        if (!empty($tmp)) {
            $adminLastName = $tmp;
        }

        $tmp = get_config_param_from_db('administratorTelephone');
        if (!empty($tmp)) {
            $adminPhoneForm = $tmp;
        }

        $tmp = get_config_param_from_db('siteName');
        if (!empty($tmp)) {
            $campusForm = $tmp;
        }

        $tmp = get_config_param_from_db('Institution');
        if (!empty($tmp)) {
            $institutionForm = $tmp;
        }

        $tmp = get_config_param_from_db('InstitutionUrl');
        if (!empty($tmp)) {
            $institutionUrlForm = $tmp;
        }

        // For version 1.9
        $encryptPassForm = get_config_param('password_encryption');
        // Managing the $encryptPassForm
        if ('1' == $encryptPassForm) {
            $encryptPassForm = 'sha1';
        } elseif ('0' == $encryptPassForm) {
            $encryptPassForm = 'none';
        }

        $allowSelfReg = 'approval';
        $tmp = get_config_param_from_db('allow_registration');
        if (!empty($tmp)) {
            $allowSelfReg = $tmp;
        }

        $allowSelfRegProf = false;
        $tmp = get_config_param_from_db('allow_registration_as_teacher');
        if (!empty($tmp)) {
            $allowSelfRegProf = $tmp;
        }
    }

    $stepData = display_configuration_settings_form(
        $installType,
        $urlForm,
        $languageForm,
        $emailForm,
        $adminFirstName,
        $adminLastName,
        $adminPhoneForm,
        $campusForm,
        $institutionForm,
        $institutionUrlForm,
        $encryptPassForm,
        $allowSelfReg,
        $allowSelfRegProf,
        $loginForm,
        $passForm,
        $timezoneForm
    );
} elseif (isset($_POST['step5'])) {
    $current_step = 6;
    //STEP 6 : LAST CHECK BEFORE INSTALL

    if ('new' === $installType) {
        $stepData['loginForm'] = $loginForm;
        $stepData['passForm'] = $passForm;
    }

    $stepData['adminFirstName'] = $adminFirstName;
    $stepData['adminLastName'] = $adminLastName;
    $stepData['emailForm'] = $emailForm;
    $stepData['adminPhoneForm'] = $adminPhoneForm;
    $stepData['mailerFromEmail'] = $mailerFromEmail;
    $stepData['mailerFromName'] = $mailerFromName;
    $stepData['mailerDsn'] = $mailerDsn;

    $allowSelfRegistrationLiteral = match ($allowSelfReg) {
        'true' => get_lang('Yes'),
        'approval' => get_lang('Approval'),
        default => get_lang('No'),
    };

    if ('update' === $installType) {
        $urlForm = get_config_param('root_web');
    }

    $stepData['campusForm'] = $campusForm;
    $stepData['languageForm'] = $languageForm;
    $stepData['timezoneForm'] = $timezoneForm;
    $stepData['allowSelfRegistrationLiteral'] = $allowSelfRegistrationLiteral;
    $stepData['institutionForm'] = $institutionForm;
    $stepData['institutionUrlForm'] = $institutionUrlForm;
    $stepData['encryptPassForm'] = $encryptPassForm;

    if ($isUpdateAvailable) {
        $envFile = api_get_path(SYMFONY_SYS_PATH) . '.env';
        $dotenv = new Dotenv();
        $envFile = api_get_path(SYMFONY_SYS_PATH) . '.env';
        $dotenv->loadEnv($envFile);
        $stepData['dbHostForm'] = $_ENV['DATABASE_HOST'];
        $stepData['dbPortForm'] = $_ENV['DATABASE_PORT'];
        $stepData['dbUsernameForm'] = $_ENV['DATABASE_USER'];
        $stepData['dbPassForm'] = str_repeat('*', api_strlen($_ENV['DATABASE_PASSWORD']));
        $stepData['dbNameForm'] = $_ENV['DATABASE_NAME'];
    } else {
        $stepData['dbHostForm'] = $dbHostForm;
        $stepData['dbPortForm'] = $dbPortForm;
        $stepData['dbUsernameForm'] = $dbUsernameForm;
        $stepData['dbPassForm'] = str_repeat('*', api_strlen($dbPassForm));
        $stepData['dbNameForm'] = $dbNameForm;
        $stepData['dbDriverForm'] = InstallerDatabase::POSTGRESQL;
    }
} elseif (isset($_POST['step6'])) {
    if ('update' !== $installType && in_array(false, array_column(installerPathChecks(api_get_path(SYMFONY_SYS_PATH)), 'status'), true)) {
        http_response_code(503);
        exit('Installation prerequisites changed. Review the filesystem checks in step 2.');
    }
    // STEP 6: PostgreSQL installation
    $current_step = 7;

    if ('update' === $installType) {
        // PostgreSQL upgrades are handled by migrate.php.
        error_log('PostgreSQL migration process moved to migrate.php');
    } else {
        error_log('------------------------------');
        error_log('LiveLMS PostgreSQL installation starts: ('.date('Y-m-d H:i:s').')');

        $installLock = fopen(\dirname(__DIR__, 3).'/var/cache/.fresh-install.lock', 'c');
        if (!$installLock || !flock($installLock, LOCK_EX | LOCK_NB)) {
            http_response_code(409);
            exit('Another installation is running or the installer lock is unavailable.');
        }

        set_file_folder_permissions();
        $dbNameForm = preg_replace('/[^a-zA-Z0-9_]/', '', $dbNameForm);
        $detectedDbServerVersion = null;

        try {
            // Connect to the maintenance database to verify the server and locate/create the target database.
            connectToDatabase($dbHostForm, $dbUsernameForm, $dbPassForm, null, (int) $dbPortForm);
            $maintenanceConnection = Database::getManager()->getConnection();
            $databases = $maintenanceConnection->createSchemaManager()->listDatabases();

            if (!in_array($dbNameForm, $databases, true)) {
                try {
                    $maintenanceConnection->createSchemaManager()->createDatabase($dbNameForm);
                    error_log('PostgreSQL database created: '.$dbNameForm);
                } catch (\Throwable $e) {
                    error_log('Database creation was not permitted; attempting to use the existing database: '.$e->getMessage());
                }
            }

            // Connect to the target database and detect its actual major version.
            connectToDatabase($dbHostForm, $dbUsernameForm, $dbPassForm, $dbNameForm, (int) $dbPortForm);
            $conn = Database::getManager()->getConnection();
            $detectedDbServerVersion = getInstallerDatabaseServerVersion($conn);

            // Never destroy an existing PostgreSQL schema during installation.
            // A fresh install must target an empty database; populated databases are
            // rejected so a mistaken installer run cannot erase production data.
            $tables = $conn->createSchemaManager()->listTableNames();
            if ([] !== $tables) {
                error_log('Fresh installation refused: target contains '.count($tables).' tables.');
                http_response_code(409);
                exit('The database already contains tables. No data was removed. Check for an interrupted installation before retrying.');
            }

            $citextError = InstallerDatabase::createCitextExtension($conn);
            if (null !== $citextError) {
                throw new \RuntimeException($citextError);
            }
        } catch (\Throwable $e) {
            error_log('ERROR during PostgreSQL database preparation: '.$e->getMessage());
            http_response_code(500);
            exit('PostgreSQL preparation failed. Check the server log and the target database.');
        }

        if (empty($result)) {
            $envFile = api_get_path(SYMFONY_SYS_PATH).'.env';
            $distFile = api_get_path(SYMFONY_SYS_PATH).'.env.dist';

            $params = [
                '{{DATABASE_HOST}}' => $dbHostForm,
                '{{DATABASE_PORT}}' => $dbPortForm,
                '{{DATABASE_NAME}}' => $dbNameForm,
                '{{DATABASE_USER}}' => $dbUsernameForm,
                '{{DATABASE_PASSWORD}}' => $dbPassForm,
                '{{APP_INSTALLED}}' => 1,
                '{{APP_ENCRYPT_METHOD}}' => $encryptPassForm,
                '{{APP_SECRET}}' => generateRandomToken(),
                '{{DB_MANAGER_ENABLED}}' => '0',
                '{{SOFTWARE_NAME}}' => 'LiveLMS',
                '{{SOFTWARE_URL}}' => $institutionUrlForm,
                '{{DENY_DELETE_USERS}}' => '0',
                '{{HOSTING_TOTAL_SIZE_LIMIT}}' => '0',
                '{{THEME_FALLBACK}}' => 'livelms',
                '{{PACKAGER}}' => 'livelms',
                '{{DEFAULT_TEMPLATE}}' => 'default',
                '{{ADMIN_LIVELMS_ANNOUNCEMENTS_DISABLE}}' => '0',
                '{{SCIM_TOKEN}}' => ScimHelper::createToken(),
            ];

            updateEnvFile($distFile, $envFile, $params);
            clearInstallerDatabaseOverrides($envFile);
            if (is_string($detectedDbServerVersion) && '' !== $detectedDbServerVersion) {
                setEnvDatabaseServerVersion($envFile, $detectedDbServerVersion);
            }

            // Load generated defaults before booting the kernel on a blank installation.
            (new Dotenv())->load($envFile);

            // Keep the current request environment aligned with the configuration just written.
            foreach ([
                'DATABASE_HOST' => $dbHostForm,
                'DATABASE_PORT' => $dbPortForm,
                'DATABASE_NAME' => $dbNameForm,
                'DATABASE_USER' => $dbUsernameForm,
                'DATABASE_PASSWORD' => $dbPassForm,
                'DATABASE_SERVER_VERSION' => $detectedDbServerVersion ?? '18',
                'APP_INSTALLED' => '1',
            ] as $key => $value) {
                $_ENV[$key] = $_SERVER[$key] = (string) $value;
            }

            error_log('Load kernel with PostgreSQL-only configuration');
            $installerAppEnv = (string) ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'prod');
            try {
                if ('prod' === $installerAppEnv) {
                    (new InstallerEnvironment())->retireProductionCache(\dirname(__DIR__, 3));
                }
                $kernel = new Kernel($installerAppEnv, false);
                $application = new Application($kernel);
                // Compile the container before schema creation. Fixture services need the tables.
                $command = $application->find('doctrine:schema:create');
            } catch (\Throwable $error) {
                error_log('Installer service initialization failed: '.get_class($error).' at '.$error->getFile().':'.$error->getLine());
                http_response_code(500);
                exit('Installation services could not start. Check the production cache and server log. No application tables were created.');
            }

            error_log('Create PostgreSQL schema from Doctrine mappings');
            $input = new ArrayInput([]);
            $result = $command->run($input, new ConsoleOutput());

            if (0 === $result) {
                error_log('Validate the PostgreSQL schema against current Doctrine mappings');
                $input = new ArrayInput([]);
                $input->setInteractive(false);
                $result = $application->find('doctrine:schema:validate')->run($input, new ConsoleOutput());
            }

            if (0 === $result) {
                error_log('Initialize PostgreSQL migration metadata');
                $input = new ArrayInput([]);
                $input->setInteractive(false);
                $result = $application->find('doctrine:migrations:sync-metadata-storage')->run($input, new ConsoleOutput());

                if (0 === $result) {
                    // Record the single current PostgreSQL ORM baseline. V320 forward migrations remain pending.
                    $recorded = $kernel->getContainer()->get(MigrationHistoryRecorder::class)->record();
                    error_log('Recorded '.$recorded.' PostgreSQL baseline migration(s); future migrations remain pending.');
                }
            }

            if (0 === $result) {
                $input = new ArrayInput(['--no-interaction' => true]);
                $input->setInteractive(false);
                $command = $application->find('doctrine:fixtures:load');
                $kernel->getContainer()->get('translator')->setLocale($languageForm);
                $result = $command->run($input, new ConsoleOutput());
            }

            if (0 === $result) {
                error_log('Apply PostgreSQL-native forward migrations after initial fixtures');
                $input = new ArrayInput(['--no-interaction' => true]);
                $input->setInteractive(false);
                $result = $application->find('doctrine:migrations:migrate')->run($input, new ConsoleOutput());
            }

            if (0 === $result) {
                error_log('Delete PHP Session');
                session_unset();
                $_SESSION = [];
                session_destroy();

                $kernel->boot();
                $containerDatabase = $kernel->getContainer();
                finishInstallationWithContainer(
                    $containerDatabase,
                    api_get_path(SYMFONY_SYS_PATH),
                    $encryptPassForm,
                    $passForm,
                    $adminLastName,
                    $adminFirstName,
                    $loginForm,
                    $emailForm,
                    $adminPhoneForm,
                    $languageForm,
                    $institutionForm,
                    $institutionUrlForm,
                    $campusForm,
                    $allowSelfReg,
                    $allowSelfRegProf,
                    $installationProfile,
                    $mailerDsn,
                    $mailerFromEmail,
                    $mailerFromName,
                    $kernel,
                    (string) $urlForm,
                    $timezoneForm
                );

                try {
                    $input = new ArrayInput([]);
                    $input->setInteractive(false);
                    $application->find('livelms:remote-storage:upload-themes')->run($input, new ConsoleOutput());
                } catch (\Throwable $e) {
                    error_log('Could not upload the themes: '.$e->getMessage());
                }

                error_log('PostgreSQL installation finished');
            } else {
                error_log('ERROR during PostgreSQL installation.');
                http_response_code(500);
                exit('Installation failed. Review the server log before attempting recovery.');
            }
        }
    }

} elseif (isset($_POST['step1']) || $badUpdatePath || $upgradeNotAuthorised) {
    //STEP 1 : REQUIREMENTS
    //make sure that proposed path is set, shouldn't be necessary but...
    if (empty($proposedUpdatePath)) {
        $proposedUpdatePath = $_POST['updatePath'];
    }

    $stepData = display_requirements(
        $installType,
        $badUpdatePath,
        $proposedUpdatePath,
        $upgradeFromVersion
    );
} else {
    // This is the start screen.
    if (!empty($_GET['profile'])) {
        $installationProfile = $_GET['profile'];
    }

    $stepData['installationProfile'] = $installationProfile;
}

if ($isUpdateAvailable) {
    $installType = 'update';
}
$installerData = [
    'domainSetup' => 2 === $current_step && InstallerState::FreshInstall === resolveInstallerState() && InstallerDomain::configuration() ? [
        'token' => $_SESSION['domain_csrf'] ??= bin2hex(random_bytes(32)),
        'ready' => InstallerDomain::state('ready', InstallerDomain::configuration()),
        'ip' => InstallerDomain::configuration()['ip'],
    ] : null,
    'poweredBy' => 'Powered by <a href="https://github.com/MASolutionExpert/LiveLMS" target="_blank" rel="noopener noreferrer">LiveLMS</a> &copy; '.date('Y'),

    'phpRequiredVersion' => REQUIRED_PHP_VERSION,

    'installType' => $installType,

    'badUpdatePath' => $badUpdatePath,

    'upgradeNotAuthorised' => $upgradeNotAuthorised,

    'upgradeFlagFile' => InstallerGate::UPGRADE_FLAG_FILE,

    'upgradeFromVersion' => $upgradeFromVersion,

    'langIso' => $installationLanguage,

    'formAction' => api_get_self().'?'.http_build_query([
            'running' => 1,
            'installType' => $installType,
            'updateFromConfigFile' => $updateFromConfigFile,
        ]),

    'updatePath' => $proposedUpdatePath,
    'urlAppendPath' => $urlAppendPath,
    'pathForm' => $pathForm,
    'urlForm' => $urlForm,
    'dbHostForm' => $dbHostForm,
    'dbPortForm' => $dbPortForm,
    'dbUsernameForm' => $dbUsernameForm,
    'dbPassForm' => $dbPassForm,
    'dbNameForm' => $dbNameForm,
    'allowSelfReg' => $allowSelfReg,
    'allowSelfRegProf' => $allowSelfRegProf,
    'emailForm' => $emailForm,
    'adminLastName' => $adminLastName,
    'adminFirstName' => $adminFirstName,
    'adminPhoneForm' => $adminPhoneForm,
    'loginForm' => $loginForm,
    'passForm' => $passForm,
    'languageForm' => $languageForm,
    'campusForm' => $campusForm,
    'timezoneForm' => $timezoneForm,
    'educationForm' => $educationForm,
    'institutionForm' => $institutionForm,
    'institutionUrlForm' => $institutionUrlFormResult,
    'checkEmailByHashSent' => $checkEmailByHashSent,
    'showEmailNotCheckedToStudent' => $showEmailNotCheckedToStudent,
    'userMailCanBeEmpty' => $userMailCanBeEmpty,
    'encryptPassForm' => $encryptPassForm,
    'session_lifetime' => $session_lifetime,
    'old_version' => $my_old_version,
    'new_version' => $new_version,
    'installationProfile' => $installationProfile,
    'currentStep' => $current_step,
    'isUpdateAvailable' => $isUpdateAvailable,
    'checkMigrationStatus' => $checkMigrationStatus,
    'logUrl' => '/main/install/get_migration_status.php',
    'stepData' => $stepData,
];

function getEncoreAssetFromManifest(string $assetName): ?string
{
    $manifestFilePath = __DIR__.'/../../../public/build/manifest.json';

    if (!file_exists($manifestFilePath)) {
        return null;
    }


    $manifestPlain = file_get_contents($manifestFilePath);
    $manifestJson = json_decode($manifestPlain, true);

    if (isset($manifestJson[$assetName])) {
        return $manifestJson[$assetName];
    }

    return null;
}
?>
<!DOCTYPE html>
<?php
$escapedInstallationLanguage = htmlspecialchars($installationLanguage, ENT_QUOTES, 'UTF-8');
$installationTextDirection = in_array($installationLanguage, LanguageHelper::getRtlIsocodes(), true) ? 'rtl' : 'ltr';
?>
<html lang="<?php echo $escapedInstallationLanguage ?>" dir="<?php echo $installationTextDirection ?>" data-lang="<?php echo $escapedInstallationLanguage ?>" class="no-js h-100">
<head>
    <title>
        &mdash; <?php echo $translator->trans('LiveLMS installation').' &mdash; '.$translator->trans('Version').' '.$new_version; ?>
    </title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <style>
        :root {
            --color-primary-base: 46 117 163;
            --color-primary-gradient: 36 77 103;
            --color-primary-button-text: 46 117 163;
            --color-primary-button-alternative-text: 255 255 255;

            --color-secondary-base: 243 126 47;
            --color-secondary-gradient: 224 100 16;
            --color-secondary-button-text: 255 255 255;

            --color-tertiary-base: 51 51 51;
            --color-tertiary-gradient: 0 0 0;
            --color-tertiary-button-text: 255 255 255;

            --color-success-base: 119 170 12;
            --color-success-gradient: 83 127 0;
            --color-success-button-text: 255 255 255;

            --color-info-base: 13 123 253;
            --color-info-gradient: 0 84 211;
            --color-info-button-text: 255 255 255;

            --color-warning-base: 245 206 1;
            --color-warning-gradient: 186 152 0;
            --color-warning-button-text: 0 0 0;

            --color-danger-base: 223 59 59;
            --color-danger-gradient: 180 0 21;
            --color-danger-button-text: 255 255 255;

            --color-form-base: 46 117 163;
        }
    </style>
    <link rel="stylesheet" href="<?php echo getEncoreAssetFromManifest('public/build/app.css'); ?>">
    <link rel="stylesheet" href="<?php echo getEncoreAssetFromManifest('public/build/vue.css'); ?>">
</head>
<body class="flex min-h-screen p-2 md:px-16 md:py-8 xl:px-32 xl:py-16 bg-gradient-to-br from-primary to-primary-gradient">
<div id="app" class="m-auto"></div>
<script>
  // The shared Vue locale switcher reads direction from the language registry.
  window.languages = <?php echo json_encode(LanguageHelper::getRtlIsocodes(), JSON_HEX_TAG) ?>.map(
    isocode => ({ isocode, direction: 'rtl' })
  );
  var installerData = <?php echo json_encode($installerData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script type="text/javascript" src="<?php echo getEncoreAssetFromManifest('public/build/runtime.js'); ?>"></script>
<script type="text/javascript" src="<?php echo getEncoreAssetFromManifest('public/build/vue_installer.js'); ?>"></script>
</body>
</html>
