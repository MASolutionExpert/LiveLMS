<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

use LiveLMS\CoreBundle\Framework\Container;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Responses to AJAX calls for installation.
 */
require_once __DIR__.'/../../../../vendor/autoload.php';

// Block access on installed instances — this file is only for the installation wizard.
$_envFile = __DIR__.'/../../../../.env';
if (file_exists($_envFile)) {
    try {
        (new Dotenv())->loadEnv($_envFile);
    } catch (\Throwable $e) {
        // If the .env cannot be parsed, fail safe and block.
        http_response_code(403);
        exit;
    }
}
$_appInstalled = (string) ($_SERVER['APP_INSTALLED'] ?? $_ENV['APP_INSTALLED'] ?? getenv('APP_INSTALLED') ?? '') === '1';
if ($_appInstalled) {
    http_response_code(403);
    exit;
}
unset($_envFile, $_appInstalled);

/**
 * Send a JSON response and stop execution.
 *
 * @param array<string,mixed> $payload
 */
function json_response(array $payload, int $statusCode = 200): never
{
    // Always return JSON for AJAX consumers.
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    http_response_code($statusCode);

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Safe access to request data (works even if the Container request is not available).
 */
function get_query_param(string $name, string $default = ''): string
{
    if (isset($_GET[$name])) {
        return (string) $_GET[$name];
    }

    return $default;
}

function get_post_param(string $name, string $default = ''): string
{
    if (isset($_POST[$name])) {
        return (string) $_POST[$name];
    }

    return $default;
}

try {
    $request = null;

    try {
        $request = Container::getRequest();
    } catch (\Throwable $e) {
        // Container request might not be available in some install contexts.
        $request = null;
    }

    $action = '';
    if ($request) {
        $action = (string) $request->query->get('a', '');
    } else {
        $action = get_query_param('a', '');
    }

    switch ($action) {
        case 'send_contact_information':
            http_response_code(410);
            echo 'This installer endpoint is no longer available.';
            break;

        case 'test_mailer':
            // Always return JSON for this action.
            $mailerDsn = $request ? (string) $request->request->get('mailerDsn') : get_post_param('mailerDsn');
            $mailerTestDestination = $request ? (string) $request->request->get('mailerTestDestination') : get_post_param('mailerTestDestination');
            $mailerFromEmail = $request ? (string) $request->request->get('mailerFromEmail') : get_post_param('mailerFromEmail');
            $mailerFromName = $request ? (string) $request->request->get('mailerFromName') : get_post_param('mailerFromName');

            $mailerDsn = trim($mailerDsn);
            $mailerTestDestination = trim($mailerTestDestination);
            $mailerFromEmail = trim($mailerFromEmail);
            $mailerFromName = trim($mailerFromName);

            if ($mailerDsn === '') {
                json_response([
                    'success' => false,
                    'message' => 'Missing mailer DSN.',
                ], 400);
            }

            if ($mailerFromEmail === '' || !filter_var($mailerFromEmail, FILTER_VALIDATE_EMAIL)) {
                json_response([
                    'success' => false,
                    'message' => 'Invalid "From" email address. Please provide a valid email (e.g. you@gmail.com).',
                ], 400);
            }

            if ($mailerFromName === '') {
                $mailerFromName = 'LiveLMS';
            }

            if ($mailerTestDestination === '') {
                $mailerTestDestination = $mailerFromEmail;
            }

            if (!filter_var($mailerTestDestination, FILTER_VALIDATE_EMAIL)) {
                json_response([
                    'success' => false,
                    'message' => 'Invalid test destination email address.',
                ], 400);
            }

            try {
                $transport = Transport::fromDsn($mailerDsn);
                $mailer = new Mailer($transport);

                $email = (new Email())
                    ->from(new Address($mailerFromEmail, $mailerFromName))
                    ->to($mailerTestDestination)
                    ->subject('LiveLMS Mail Test')
                    ->text('This is a test e-mail sent from the LiveLMS installation wizard.');

                $mailer->send($email);

                json_response(['success' => true]);
            } catch (\Throwable $e) {
                json_response([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

        default:
            echo '';
    }
} catch (\Throwable $e) {
    // Last-resort safety net.
    // If the frontend expects JSON for test_mailer, try to return JSON.
    $actionFallback = get_query_param('a', '');
    if ($actionFallback === 'test_mailer') {
        json_response([
            'success' => false,
            'message' => 'Unexpected server error: ' . $e->getMessage(),
        ], 500);
    }

    echo '';
}
exit;
